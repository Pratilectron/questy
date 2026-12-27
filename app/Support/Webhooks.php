<?php

namespace App\Support;

use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Http;

final class Webhooks
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function enqueue(string $templateId, string $responseId, string $event, array $payload): void
    {
        $endpoint = WebhookEndpoint::query()
            ->where('template_id', $templateId)
            ->where('enabled', true)
            ->first();
        if (! $endpoint) {
            return;
        }

        $row = WebhookEvent::query()->create([
            'id' => Ids::make('wh'),
            'template_id' => $templateId,
            'endpoint_id' => $endpoint->id,
            'response_id' => $responseId,
            'event' => $event,
            'payload_json' => $payload,
            'attempts' => 0,
            'next_retry_at' => now(),
            'created_at' => now(),
        ]);

        self::deliver($row, $endpoint);
    }

    public static function deliver(WebhookEvent $event, ?WebhookEndpoint $endpoint = null): void
    {
        $endpoint ??= WebhookEndpoint::query()->find($event->endpoint_id);
        if (! $endpoint || ! $endpoint->enabled) {
            $event->last_error = 'Point de terminaison indisponible.';
            $event->save();

            return;
        }

        $payload = [
            'id' => $event->id,
            'event' => $event->event,
            'createdAt' => optional($event->created_at)->toIso8601String(),
            'data' => $event->payload_json,
        ];

        if (self::isDiscordWebhook($endpoint->url)) {
            // Discord n'accepte que ses propres champs (content, embeds…) et
            // refuse un corps sans contenu : « Cannot send an empty message ».
            $payload = [
                'username' => 'Templanta',
                'allowed_mentions' => ['parse' => []],
                'content' => self::discordContent($event),
            ];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new \RuntimeException('Impossible d’encoder le webhook.');
        }

        $signature = hash_hmac('sha256', $body, $endpoint->secret);
        $event->attempts = $event->attempts + 1;

        try {
            $request = Http::timeout(10);
            $bundle = self::caBundle();
            if ($bundle !== null) {
                // Vérification TLS conservée : on fournit simplement un bundle CA
                // fiable quand PHP n'a pas de curl.cainfo configuré.
                $request = $request->withOptions(['verify' => $bundle]);
            }

            $response = $request
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Questy-Signature' => 'sha256='.$signature,
                    'X-Templanta-Signature' => 'sha256='.$signature,
                    'X-Templanta-Event' => $event->event,
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
            $event->last_status = $response->status();
            if ($response->successful()) {
                $event->delivered_at = now();
                $event->next_retry_at = null;
                $event->last_error = null;
            } else {
                $event->last_error = 'HTTP '.$response->status();
                $event->next_retry_at = now()->addMinutes(self::retryDelayMinutes($event->attempts));
            }
        } catch (\Throwable $e) {
            $event->last_status = null;
            $event->last_error = $e->getMessage();
            $event->next_retry_at = now()->addMinutes(self::retryDelayMinutes($event->attempts));
        }

        $event->save();
    }

    public static function retryDue(): int
    {
        $count = 0;
        $due = WebhookEvent::query()
            ->whereNull('delivered_at')
            ->where('attempts', '<', 6)
            ->where(function ($q) {
                $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now());
            })
            ->limit(50)
            ->get();

        foreach ($due as $event) {
            self::deliver($event);
            $count++;
        }

        return $count;
    }

    /**
     * Bundle d'autorités de certification utilisé pour vérifier les certificats TLS.
     * Retourne null si aucun fichier valide n'est disponible (cURL utilisera alors
     * la configuration par défaut de PHP).
     */
    public static function caBundle(): ?string
    {
        $configured = config('services.webhooks.ca_bundle');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $bundled = storage_path('certs/cacert.pem');

        return is_file($bundled) ? $bundled : null;
    }

    /**
     * Une URL de webhook Discord (discord.com/api/webhooks/…) attend un message
     * au format Discord, différent du format générique de Templanta.
     */
    public static function isDiscordWebhook(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if (! in_array($host, ['discord.com', 'discordapp.com', 'ptb.discord.com', 'canary.discord.com'], true)) {
            return false;
        }

        return (bool) preg_match('#^/api/(v\d+/)?webhooks/#', $path);
    }

    /**
     * Message lisible envoyé dans le salon Discord (limité à 2000 caractères).
     */
    private static function discordContent(WebhookEvent $event): string
    {
        $data = is_array($event->payload_json) ? $event->payload_json : [];
        $slug = trim((string) ($data['slug'] ?? ''));
        $lines = [];

        if ($event->event === 'response.submitted') {
            $lines[] = '**Nouvelle réponse**'.($slug !== '' ? ' — '.$slug : '');
            $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
            if ($answers !== []) {
                $count = count($answers);
                $lines[] = $count.' réponse'.($count > 1 ? 's' : '').' enregistrée'.($count > 1 ? 's' : '').'.';
                foreach (array_slice($answers, 0, 3) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $label = trim((string) ($item['label'] ?? ''));
                    $answer = $item['answer'] ?? null;
                    if (is_array($answer)) {
                        $answer = implode(', ', array_map(
                            fn ($value) => is_scalar($value) ? (string) $value : '',
                            $answer,
                        ));
                    }
                    $answer = is_scalar($answer) ? trim((string) $answer) : '';
                    if ($label === '' || $answer === '') {
                        continue;
                    }
                    $lines[] = '• '.self::shorten($label, 80).' : '.self::shorten($answer, 120);
                }
            }
        } else {
            $lines[] = '**Événement Templanta** : '.$event->event;
        }

        return self::shorten(implode("\n", $lines), 1900);
    }

    private static function shorten(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);

        return mb_strlen($value) > $limit ? rtrim(mb_substr($value, 0, $limit - 1)).'…' : $value;
    }

    private static function retryDelayMinutes(int $attempts): int
    {
        return match (true) {
            $attempts <= 1 => 5,
            $attempts === 2 => 30,
            $attempts === 3 => 60,
            $attempts === 4 => 360,
            default => 1440,
        };
    }
}
