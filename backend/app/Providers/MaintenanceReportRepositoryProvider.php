<?php

namespace App\Providers;

use App\Repositories\Eloquent\MaintenanceReportRepository;
use App\Repositories\Interfaces\MaintenanceReportRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class MaintenanceReportRepositoryProvider extends ServiceProvider
{
    /*
    |--------------------------------------------------------------------------
    | REGISTER REPOSITORIES
    |--------------------------------------------------------------------------
    |
    | Register maintenance report repository interfaces and their
    | implementations in Laravel's service container.
    |
    */

    public function register(): void
    {
        $this->registerRepositories();
    }

    /*
    |--------------------------------------------------------------------------
    | REPOSITORY BINDINGS
    |--------------------------------------------------------------------------
    */

    protected function registerRepositories(): void
    {
        $repositories = [
            MaintenanceReportRepositoryInterface::class,
            MaintenanceReportRepository::class,
        ];

        foreach ($repositories as $interface => $implementation) {
            $this->app->bind($interface, $implementation);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | BOOTSTRAP REPOSITORIES
    |--------------------------------------------------------------------------
    */

    public function boot(): void
    {
        //
    }
}
