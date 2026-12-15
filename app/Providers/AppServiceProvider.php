<?php

namespace App\Providers;

use App\Listeners\RecordLastLogin;
use App\Services\LeadScoring\LeadScoringService;
use App\Services\LeadScoring\RuleBasedLeadScorer;
use App\View\Composers\CrmLayoutComposer;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            LeadScoringService::class,
            fn () => new LeadScoringService(new RuleBasedLeadScorer),
        );
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Deteksi N+1: di luar produksi, lazy loading dicatat ke log sebagai peringatan.
        Model::preventLazyLoading(! $this->app->isProduction());
        // Atribut yang tidak ada di $fillable tidak boleh terbuang diam-diam (di luar produksi).
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            Log::warning('Lazy loading terdeteksi (potensi N+1).', ['model' => $model::class, 'relation' => $relation]);
        });

        // Halaman memakai Bootstrap 5, bukan Tailwind (tampilan paginasi bawaan Laravel).
        Paginator::useBootstrapFive();

        // Aksi sensitif (konversi, skor lead, ubah status/tahap, catat follow-up): 60 permintaan per menit per pengguna.
        RateLimiter::for('crm-actions', fn (Request $request) => Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip())));

        // Didaftarkan secara eksplisit agar tidak bergantung pada event discovery.
        Event::listen(Login::class, RecordLastLogin::class);

        // Data menu navigasi & lonceng reminder di layout CRM.
        View::composer('layouts.crm', CrmLayoutComposer::class);
    }
}
