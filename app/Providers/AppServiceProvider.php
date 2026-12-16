<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Monitoring\Simulator\Simulator;
use App\Monitoring\Simulator\SimulatorScenarios;
use App\Support\Database\PostgresConnection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('pgsql', fn ($pdo, string $database, string $prefix, array $config): PostgresConnection => new PostgresConnection($pdo, $database, $prefix, $config));

        $this->app->scoped(Simulator::class, fn ($app): Simulator => new Simulator(
            $app->make(SimulatorScenarios::class),
            (string) config('monitoring.simulator.access_token'),
            (float) config('monitoring.simulator.scale'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAbilities();
    }

    /**
     * The roles table of spec #15 as named abilities. Every Role sees every Store (ADR 0007):
     * a Role decides only which features someone can use. A disabled user can do nothing.
     */
    protected function configureAbilities(): void
    {
        Gate::before(fn (User $user): ?bool => $user->isDisabled() ? false : null);

        Gate::define('manage-users', fn (User $user): bool => $user->hasRole(Role::Admin));
        Gate::define('manage-locations', fn (User $user): bool => $user->hasRole(Role::Admin));
        Gate::define('use-control-page', fn (User $user): bool => $user->hasRole(Role::Admin));
        Gate::define('view-admin-home', fn (User $user): bool => $user->can('manage-users') || $user->can('manage-locations'));

        Gate::define('manage-scheduled-reports', fn (User $user): bool => $user->hasRole(Role::BiLead));
        Gate::define('view-report-deliveries', fn (User $user): bool => $user->hasRole(Role::BiLead));

        Gate::define('view-monitoring', fn (User $user): bool => true);
        Gate::define('export', fn (User $user): bool => true);
        Gate::define('download-reports', fn (User $user): bool => true);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
