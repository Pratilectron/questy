<?php

use App\Models\Response as FormResponse;
use App\Models\Template;
use App\Support\Webhooks;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('templanta:purge-expired', function () {
    $deleted = 0;
    foreach (Template::query()->where('owner_id', '!=', 'system')->get() as $template) {
        $months = $template->retention_months ?: 12;
        $cutoff = now()->subMonths($months);
        $rows = FormResponse::query()
            ->where('template_id', $template->id)
            ->where(function ($q) use ($cutoff) {
                $q->where('submitted_at', '<', $cutoff)
                    ->orWhere(function ($inner) use ($cutoff) {
                        $inner->whereNull('submitted_at')->where('started_at', '<', $cutoff);
                    });
            })
            ->get();
        foreach ($rows as $row) {
            $row->synthesis()?->delete();
            $row->delete();
            $deleted++;
        }
    }
    $this->info("Réponses purgées : {$deleted}");
})->purpose('Purge les réponses au-delà de la durée de conservation');

Artisan::command('templanta:webhooks-retry', function () {
    $count = Webhooks::retryDue();
    $this->info("Webhooks retentés : {$count}");
})->purpose('Retente les webhooks non livrés');

Schedule::command('templanta:purge-expired')->daily();
Schedule::command('templanta:webhooks-retry')->everyFiveMinutes();
