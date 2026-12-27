<?php

namespace App\Http\Controllers;

use App\Models\Response as FormResponse;
use App\Models\Template;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Privacy');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $templates = Template::query()->where('owner_id', (string) $user->id)->get();
        $ids = $templates->pluck('id');
        $responses = FormResponse::query()->whereIn('template_id', $ids)->get();

        $payload = [
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'templates' => $templates,
            'responses' => $responses,
        ];

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }, 'export-compte.json', ['Content-Type' => 'application/json']);
    }
}
