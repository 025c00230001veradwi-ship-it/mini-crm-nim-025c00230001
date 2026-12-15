<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadScoreController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Parameter rute: hanya angka. /leads/abc langsung 404 tanpa menyentuh controller atau database.
foreach (['contact', 'lead', 'follow_up', 'user'] as $parameter) {
    Route::pattern($parameter, '[0-9]+');
}

Route::middleware(['auth', EnsureAccountIsActive::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Route ekspor didefinisikan sebelum resource agar tidak tertangkap {contact}.
    Route::get('contacts/export', [ContactController::class, 'export'])->name('contacts.export')->middleware('throttle:crm-actions');
    Route::resource('contacts', ContactController::class);

    // 'pipeline' didefinisikan sebelum resource agar tidak tertangkap {lead}.
    Route::get('leads/pipeline', [LeadController::class, 'pipeline'])->name('leads.pipeline');
    Route::middleware('throttle:crm-actions')->group(function () {
        Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
        Route::post('leads/{lead}/score', LeadScoreController::class)->name('leads.score');
    });
    Route::resource('leads', LeadController::class);

    Route::post('leads/{lead}/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
    Route::resource('follow-ups', FollowUpController::class)->only(['index', 'edit', 'update', 'destroy']);

    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export')->middleware('throttle:crm-actions');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    Route::resource('users', UserController::class)->except(['show']);

    // Area Admin: prefix URL /admin dan prefix nama rute admin.* ; otorisasi di AuditLogPolicy.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});

require __DIR__.'/auth.php';
