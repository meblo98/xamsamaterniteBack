<?php

namespace App\Providers;

use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\Enfant;
use App\Models\Vaccination;
use App\Models\Accouchement;
use App\Models\Consultaton;
use App\Models\Visite;
use App\Models\RendezVous;
use App\Models\Conseil;
use App\Models\Campagne;
use App\Models\BadienGox;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Policies\GrossessePolicy;
use App\Policies\PatientePolicy;
use App\Policies\EnfantPolicy;
use App\Policies\VaccinationPolicy;
use App\Policies\AccouchementPolicy;
use App\Policies\ConsultatonPolicy;
use App\Policies\VisitePolicy;
use App\Policies\RendezVousPolicy;
use App\Policies\ConseilPolicy;
use App\Policies\CampagnePolicy;
use App\Policies\BadienGoxPolicy;
use App\Policies\SageFemmePolicy;
use App\Policies\StructureSantePolicy;
use App\Console\Commands\RappelSms;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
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
        Gate::policy(Enfant::class, EnfantPolicy::class);
        Gate::policy(Vaccination::class, VaccinationPolicy::class);
        Gate::policy(Accouchement::class, AccouchementPolicy::class);
        Gate::policy(Consultaton::class, ConsultatonPolicy::class);
        Gate::policy(Visite::class, VisitePolicy::class);
        Gate::policy(RendezVous::class, RendezVousPolicy::class);
        Gate::policy(Conseil::class, ConseilPolicy::class);
        Gate::policy(Campagne::class, CampagnePolicy::class);
        Gate::policy(BadienGox::class, BadienGoxPolicy::class);
        Gate::policy(SageFemme::class, SageFemmePolicy::class);
        Gate::policy(StructureSante::class, StructureSantePolicy::class);

        ResetPassword::createUrlUsing(function ($user, string $token): string {
            return rtrim(config('app.frontend_url'), '/') . '/reset-password?' . http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        $schedule->command(RappelSms::class)->daily();
    }
}
