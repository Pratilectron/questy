<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Response as FormResponse;
use App\Models\Template;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $templates = Template::query()
            ->where('owner_id', (string) $user->id)
            ->get(['id', 'status']);
        $ids = $templates->pluck('id')->all();

        $responses = $ids === [] ? 0 : FormResponse::query()
            ->whereIn('template_id', $ids)
            ->where('is_preview', false)
            ->where('status', 'soumise')
            ->count();

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'account' => [
                'memberSince' => optional($user->created_at)->toDateTimeString(),
                'emailVerified' => $user->email_verified_at !== null,
                'templates' => $templates->count(),
                'published' => $templates->where('status', 'publie')->count(),
                'responses' => $responses,
            ],
            'sessions' => $this->activeSessions($request),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('success', 'Profil mis à jour.');
    }

    /**
     * Log the user out of all other browser sessions.
     */
    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        Auth::logoutOtherDevices($validated['password']);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('success', 'Les autres sessions ont été déconnectées.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $templates = Template::query()->where('owner_id', (string) $user->id)->get();
        foreach ($templates as $template) {
            foreach ($template->responses as $response) {
                $response->synthesis()?->delete();
                $response->delete();
            }
            $template->delete();
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activeSessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        $currentId = (string) $request->session()->getId();
        $table = (string) config('session.table', 'sessions');

        return DB::table($table)
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(function ($row) use ($currentId) {
                [$browser, $platform, $device] = $this->parseAgent((string) $row->user_agent);
                $last = Carbon::createFromTimestamp((int) $row->last_activity, config('app.timezone'));

                return [
                    'id' => (string) $row->id,
                    'current' => hash_equals($currentId, (string) $row->id),
                    'ip' => $row->ip_address,
                    'browser' => $browser,
                    'platform' => $platform,
                    'device' => $device,
                    'lastActivity' => $last->toDateTimeString(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseAgent(string $ua): array
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            str_contains($ua, 'curl/') => 'Ligne de commande',
            $ua === '' => 'Navigateur inconnu',
            default => 'Navigateur',
        };

        $platform = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad'), str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X'), str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux'), str_contains($ua, 'X11') => 'Linux',
            default => 'Système inconnu',
        };

        $device = match (true) {
            str_contains($ua, 'Mobile'), str_contains($ua, 'Android'), str_contains($ua, 'iPhone') => 'mobile',
            str_contains($ua, 'iPad'), str_contains($ua, 'Tablet') => 'tablette',
            $ua === '' => 'inconnu',
            default => 'bureau',
        };

        return [$browser, $platform, $device];
    }
}
