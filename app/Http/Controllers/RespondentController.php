<?php

namespace App\Http\Controllers;

use App\Models\FormSession;
use App\Models\Response as FormResponse;
use App\Models\ShareToken;
use App\Models\SynthesisRecord;
use App\Models\Template;
use App\Models\User;
use App\Support\Analytics;
use App\Support\Ids;
use App\Support\Logic;
use App\Support\QuestionnaireDesign;
use App\Support\Synthesis;
use App\Support\Webhooks;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RespondentController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $template = $this->published($slug);
        if (! $template) {
            return Inertia::render('Runtime/Closed', [
                'title' => 'Questionnaire fermé',
            ]);
        }

        $session = $this->ensureSession($request, $template, false);
        Analytics::record($session->id, $template->id, 'view');

        $existing = $this->resume($request, $template);

        return Inertia::render('Runtime/Show', [
            'mode' => $request->boolean('embed') ? 'embed' : 'public',
            'template' => [
                'id' => $template->id,
                'title' => $template->title,
                'description' => $template->description,
                'slug' => $template->slug,
                'schema' => QuestionnaireDesign::normalizeSchema($template->liveSchema() ?? []),
            ],
            'response' => $existing,
            'sessionId' => $session->id,
            'lastQuestionId' => $session->last_question_id,
            'account' => $this->accountPayload($request),
        ]);
    }

    public function accountLogin(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);

        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'token' => ['nullable', 'string'],
        ]);

        $credentials = [
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'],
        ];

        if (! Auth::attempt($credentials, (bool) ($data['remember'] ?? false))) {
            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte.',
            ]);
        }

        $request->session()->regenerate();
        $this->claimResponse($request, $template, $data['token'] ?? null);

        return response()->json([
            'ok' => true,
            'account' => $this->accountPayload($request),
        ]);
    }

    public function accountRegister(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);

        $request->merge([
            'email' => Str::lower(trim($request->string('email')->toString())),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'token' => ['nullable', 'string'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        $this->claimResponse($request, $template, $data['token'] ?? null);

        return response()->json([
            'ok' => true,
            'account' => $this->accountPayload($request),
        ]);
    }

    public function accountLogout(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'account' => $this->accountPayload($request),
        ]);
    }

    public function embed(Request $request, string $slug): Response
    {
        $request->merge(['embed' => true]);

        return $this->show($request, $slug);
    }

    public function start(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);

        $session = $this->ensureSession($request, $template, false);
        if (! $session->started_at) {
            $session->started_at = now();
            $session->save();
            Analytics::record($session->id, $template->id, 'start');
        }

        $response = $this->resumeModel($request, $template);
        if ($response && $response->status !== 'brouillon') {
            // Une réponse déjà soumise n'est jamais réouverte comme brouillon.
            $response = null;
        }
        if (! $response) {
            $response = FormResponse::query()->create([
                'id' => Ids::make('rsp'),
                'template_id' => $template->id,
                'template_version' => $template->version,
                'token' => Ids::token(),
                'status' => 'brouillon',
                'answers_json' => [],
                'started_at' => now(),
                'locale' => 'fr',
                'device_class' => Analytics::deviceClass($request),
                'country_code' => Analytics::country($request),
                'session_id' => $session->id,
                'user_id' => $request->user()?->id,
                'is_preview' => false,
            ]);
            $session->response_id = $response->id;
            $session->save();
        } elseif ($request->user() && ! $response->user_id) {
            $response->user_id = $request->user()->id;
            $response->save();
        }

        return response()->json([
            'token' => $response->token,
            'answers' => $response->answers_json ?? [],
            'status' => $response->status,
        ])->cookie($this->cookieName($template), $response->token, 60 * 24 * 30);
    }

    public function save(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);
        $response = $this->requireDraft($request, $template);

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'questionId' => ['nullable', 'string'],
        ]);

        $response->answers_json = $data['answers'];
        $response->save();

        if ($response->session_id) {
            $session = FormSession::query()->find($response->session_id);
            if ($session && ! empty($data['questionId'])) {
                $session->last_question_id = $data['questionId'];
                $session->save();
                Analytics::record($session->id, $template->id, 'question_answered', $data['questionId']);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function shown(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);
        $data = $request->validate(['questionId' => ['required', 'string']]);
        $session = $this->ensureSession($request, $template, false);
        Analytics::record($session->id, $template->id, 'question_shown', $data['questionId']);

        return response()->json(['ok' => true]);
    }

    public function submit(Request $request, string $slug): JsonResponse
    {
        $template = $this->published($slug);
        abort_unless($template, 404);
        $response = $this->requireDraft($request, $template);
        $schema = $template->liveSchema();

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'consent' => ['accepted'],
        ]);

        $errors = $this->validateAnswers($schema, $data['answers']);
        if ($errors !== []) {
            return response()->json(['errors' => $errors], 422);
        }

        $response->answers_json = $data['answers'];
        $response->status = 'soumise';
        $response->submitted_at = now();
        $response->consent_text = $schema['settings']['consentText'] ?? '';
        $response->consent_at = now();
        if ($request->user()) {
            $response->user_id = $request->user()->id;
        }
        $response->save();

        $labelled = [];
        foreach ($schema['questions'] ?? [] as $question) {
            $labelled[] = [
                'id' => $question['id'],
                'label' => $question['label'] ?? $question['id'],
                'answer' => $data['answers'][$question['id']] ?? null,
            ];
        }

        $payload = Synthesis::build($schema, $data['answers']);
        SynthesisRecord::query()->updateOrCreate(
            ['response_id' => $response->id],
            [
                'id' => Ids::make('syn'),
                'template_id' => $template->id,
                'payload_json' => $payload,
                'created_at' => now(),
            ],
        );

        if ($response->session_id) {
            $session = FormSession::query()->find($response->session_id);
            if ($session) {
                $session->submitted_at = now();
                $session->save();
                Analytics::record($session->id, $template->id, 'submit');
            }
        }

        Webhooks::enqueue($template->id, $response->id, 'response.submitted', [
            'questionnaireId' => $template->id,
            'slug' => $template->slug,
            'version' => $template->version,
            'responseId' => $response->id,
            'submittedAt' => $response->submitted_at?->toIso8601String(),
            'locale' => $response->locale,
            'answers' => $labelled,
            'themeScores' => $payload['themeScores'] ?? [],
        ]);

        return response()->json([
            'ok' => true,
            'closingText' => $schema['settings']['closingText'] ?? 'Merci.',
        ]);
    }

    private function published(string $slug): ?Template
    {
        $template = Template::query()
            ->where('slug', $slug)
            ->where('status', 'publie')
            ->first();
        if ($template) {
            return $template;
        }

        $token = request()->query('token') ?: request()->input('share');
        if (! is_string($token) || $token === '') {
            return null;
        }

        $share = ShareToken::query()
            ->where('token', $token)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();
        if (! $share) {
            return null;
        }

        return Template::query()
            ->where('id', $share->template_id)
            ->where('slug', $slug)
            ->first();
    }

    private function ensureSession(Request $request, Template $template, bool $preview): FormSession
    {
        $key = 'form_session_'.$template->id;
        $id = $request->session()->get($key);
        $session = $id ? FormSession::query()->find($id) : null;
        if (! $session) {
            $visitor = Analytics::visitorKey($request);
            $session = FormSession::query()->create([
                'id' => Ids::make('ses'),
                'template_id' => $template->id,
                'visitor_key' => $visitor,
                'device_class' => Analytics::deviceClass($request),
                'country_code' => Analytics::country($request),
                'is_preview' => $preview,
                'viewed_at' => now(),
            ]);
            cookie()->queue('questy_visitor', $visitor, 60 * 24 * 365);
            $request->session()->put($key, $session->id);
        }

        return $session;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resume(Request $request, Template $template): ?array
    {
        $model = $this->resumeModel($request, $template);
        if (! $model) {
            return null;
        }

        return [
            'token' => $model->token,
            'status' => $model->status,
            'answers' => $model->answers_json ?? [],
            'lastQuestionId' => optional(FormSession::query()->find($model->session_id))->last_question_id,
        ];
    }

    private function resumeModel(Request $request, Template $template): ?FormResponse
    {
        $token = $request->cookie($this->cookieName($template)) ?: $request->query('token');
        if (is_string($token) && $token !== '') {
            $model = FormResponse::query()
                ->where('template_id', $template->id)
                ->where('token', $token)
                ->where('is_preview', false)
                ->first();
            if ($model) {
                // Une réponse rattachée à un compte n'est jamais reprise par un autre
                // visiteur (ni anonyme, ni connecté avec un autre compte).
                if ($model->user_id !== null) {
                    if (! $request->user() || (int) $model->user_id !== (int) $request->user()->id) {
                        return null;
                    }
                } elseif ($request->user() && $model->status === 'brouillon') {
                    $model->user_id = $request->user()->id;
                    $model->save();
                }

                return $model;
            }
        }

        if ($request->user()) {
            return FormResponse::query()
                ->where('template_id', $template->id)
                ->where('user_id', $request->user()->id)
                ->where('is_preview', false)
                ->where('status', 'brouillon')
                ->orderByDesc('started_at')
                ->first();
        }

        return null;
    }

    /**
     * Rattache la réponse en cours (brouillon ou réponse soumise via son jeton secret)
     * au compte qui vient de se connecter ou de se créer.
     */
    private function claimResponse(Request $request, Template $template, ?string $token = null): void
    {
        $user = $request->user();
        if (! $user) {
            return;
        }

        $candidate = is_string($token) && $token !== '' ? $token : $request->cookie($this->cookieName($template));
        if (! is_string($candidate) || $candidate === '') {
            return;
        }

        $response = FormResponse::query()
            ->where('template_id', $template->id)
            ->where('token', $candidate)
            ->where('is_preview', false)
            ->first();

        if ($response && ($response->user_id === null || (int) $response->user_id === (int) $user->id)) {
            $response->user_id = $user->id;
            $response->save();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function accountPayload(Request $request): array
    {
        $user = $request->user();

        return [
            'authenticated' => $user !== null,
            'user' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
            'myResponsesUrl' => $user ? route('my-responses.index', absolute: false) : null,
            'loginUrl' => route('login', absolute: false),
            'registerUrl' => route('register', absolute: false),
            'passwordResetUrl' => route('password.request', absolute: false),
        ];
    }

    private function requireDraft(Request $request, Template $template): FormResponse
    {
        $token = $request->input('token') ?: $request->cookie($this->cookieName($template));
        $response = FormResponse::query()
            ->where('template_id', $template->id)
            ->where('token', $token)
            ->first();
        abort_unless($response && $response->status === 'brouillon', 404);

        return $response;
    }

    private function cookieName(Template $template): string
    {
        return 'questy_'.$template->id;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $answers
     * @return array<string, string>
     */
    private function validateAnswers(array $schema, array $answers): array
    {
        $errors = [];
        foreach (Logic::visibleQuestions($schema, $answers) as $question) {
            $id = $question['id'];
            $value = $answers[$id] ?? null;
            $empty = $value === null || $value === '' || $value === [];
            if (! empty($question['required']) && $empty) {
                $errors[$id] = 'Cette question est obligatoire.';

                continue;
            }
            if ($empty) {
                continue;
            }
            if (($question['type'] ?? '') === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$id] = 'Indiquez une adresse e-mail valide.';
            }
            if (($question['type'] ?? '') === 'nombre' && ! is_numeric($value)) {
                $errors[$id] = 'Indiquez un nombre.';
            }
        }

        return $errors;
    }
}
