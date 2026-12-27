<?php

use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyResponsesController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RespondentController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WebhookController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/confidentialite', [PrivacyController::class, 'show'])->name('privacy');

Route::get('/q/{slug}', [RespondentController::class, 'show'])->name('runtime.show');
Route::get('/e/{slug}', [RespondentController::class, 'embed'])->name('runtime.embed');
Route::post('/q/{slug}/start', [RespondentController::class, 'start'])->name('runtime.start');
Route::post('/q/{slug}/save', [RespondentController::class, 'save'])->name('runtime.save');
Route::post('/q/{slug}/shown', [RespondentController::class, 'shown'])->name('runtime.shown');
Route::post('/q/{slug}/submit', [RespondentController::class, 'submit'])->name('runtime.submit');
Route::post('/q/{slug}/account/login', [RespondentController::class, 'accountLogin'])->name('runtime.account.login');
Route::post('/q/{slug}/account/register', [RespondentController::class, 'accountRegister'])->name('runtime.account.register');
Route::post('/q/{slug}/account/logout', [RespondentController::class, 'accountLogout'])->name('runtime.account.logout');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/templates/{template}/duplicate', [TemplateController::class, 'duplicate'])->name('templates.duplicate');
    Route::get('/templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');
    Route::get('/templates/{template}/export', [TemplateController::class, 'export'])->name('templates.export');
    Route::post('/templates/{template}/import', [TemplateController::class, 'import'])->name('templates.import');
    Route::get('/templates/{template}/preview', [TemplateController::class, 'preview'])->name('templates.preview');
    Route::post('/templates/{template}/publish', [TemplateController::class, 'publish'])->name('templates.publish');
    Route::post('/templates/{template}/unpublish', [TemplateController::class, 'unpublish'])->name('templates.unpublish');
    Route::get('/templates/{template}/share', [TemplateController::class, 'share'])->name('templates.share');
    Route::post('/templates/{template}/share', [TemplateController::class, 'createShareToken'])->name('templates.share.create');
    Route::delete('/templates/{template}/share/{shareToken}', [TemplateController::class, 'revokeShareToken'])->name('templates.share.revoke');

    Route::get('/templates/{template}/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/templates/{template}/inbox/{response}', [InboxController::class, 'show'])->name('inbox.show');
    Route::delete('/templates/{template}/inbox/{response}', [InboxController::class, 'destroy'])->name('inbox.destroy');
    Route::get('/templates/{template}/export.csv', [InboxController::class, 'csv'])->name('inbox.csv');
    Route::get('/templates/{template}/export.json', [InboxController::class, 'json'])->name('inbox.json');

    Route::get('/templates/{template}/stats', [StatsController::class, 'show'])->name('stats.show');
    Route::get('/templates/{template}/webhooks', [WebhookController::class, 'edit'])->name('webhooks.edit');
    Route::put('/templates/{template}/webhooks', [WebhookController::class, 'update'])->name('webhooks.update');
    Route::post('/templates/{template}/webhooks/{event}/retry', [WebhookController::class, 'retry'])->name('webhooks.retry');

    Route::get('/compte/export', [PrivacyController::class, 'export'])->name('account.export');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/sessions', [ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/mes-reponses', [MyResponsesController::class, 'index'])->name('my-responses.index');
    Route::delete('/mes-reponses/{response}', [MyResponsesController::class, 'destroy'])->name('my-responses.destroy');
    Route::patch('/apparence', [AppearanceController::class, 'update'])->name('appearance.update');
});

require __DIR__.'/auth.php';
