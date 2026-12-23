<?php

namespace App\Providers;

use App\Models\Grossesse;
use App\Models\Patiente;
use App\Policies\GrossessePolicy;
use App\Policies\PatientePolicy;
use App\Console\Commands\RappelSms;
use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(Schedule $schedule): void
    {
        Gate::policy(Patiente::class, PatientePolicy::class);
        Gate::policy(Grossesse::class, GrossessePolicy::class);

        $schedule->command(RappelSms::class)->daily();
    }
}
