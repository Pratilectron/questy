<?php

namespace App\Http\Controllers;

use App\Models\Template;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Support\Ids;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebhookController extends Controller
{
    public function edit(Request $request, Template $template): Response
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);
        $endpoint = WebhookEndpoint::query()->where('template_id', $template->id)->first();

        return Inertia::render('Webhooks/Edit', [
            'template' => ['id' => $template->id, 'title' => $template->title],
            'endpoint' => $endpoint ? [
                'url' => $endpoint->url,
                'enabled' => $endpoint->enabled,
                'secret' => $endpoint->secret,
            ] : null,
            'events' => WebhookEvent::query()
                ->where('template_id', $template->id)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get()
                ->map(fn (WebhookEvent $event) => [
                    'id' => $event->id,
                    'event' => $event->event,
                    'attempts' => $event->attempts,
                    'deliveredAt' => optional($event->delivered_at)->toDateTimeString(),
                    'lastStatus' => $event->last_status,
                    'lastError' => $event->last_error,
                    'createdAt' => optional($event->created_at)->toDateTimeString(),
                ]),
        ]);
    }

    public function update(Request $request, Template $template): RedirectResponse
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);
        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'enabled' => ['required', 'boolean'],
        ]);

        $endpoint = WebhookEndpoint::query()->firstOrNew(['template_id' => $template->id]);
        if (! $endpoint->exists) {
            $endpoint->id = Ids::make('whe');
            $endpoint->secret = bin2hex(random_bytes(16));
            $endpoint->created_at = now();
        }
        $endpoint->url = $data['url'];
        $endpoint->enabled = $data['enabled'];
        $endpoint->updated_at = now();
        $endpoint->save();

        return back()->with('success', 'Webhook enregistré.');
    }

    public function retry(Request $request, Template $template, string $event): RedirectResponse
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);
        $row = WebhookEvent::query()
            ->where('template_id', $template->id)
            ->where('id', $event)
            ->firstOrFail();
        \App\Support\Webhooks::deliver($row);

        return back()->with('success', 'Nouvelle tentative envoyée.');
    }
}
