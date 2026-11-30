<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/*
|--------------------------------------------------------------------------
| USER REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\UserRepository;
use App\Repositories\Interfaces\UserRepositoryInterface;

/*
|--------------------------------------------------------------------------
| RBAC REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Interfaces\RoleRepositoryInterface;

use App\Repositories\Eloquent\PermissionRepository;
use App\Repositories\Interfaces\PermissionRepositoryInterface;

/*
|--------------------------------------------------------------------------
| ROLE REQUEST REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\RoleRequestRepository;
use App\Repositories\Interfaces\RoleRequestRepositoryInterface;

/*
|--------------------------------------------------------------------------
| ACTIVITY LOG REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\ActivityLogRepository;
use App\Repositories\Interfaces\ActivityLogRepositoryInterface;

/*
|--------------------------------------------------------------------------
| PROPERTY REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\PropertyRepository;
use App\Repositories\Interfaces\PropertyRepositoryInterface;

use App\Repositories\Eloquent\PropertyCategoryRepository;
use App\Repositories\Interfaces\PropertyCategoryInterface;

use App\Repositories\Eloquent\PropertyTypeRepository;
use App\Repositories\Interfaces\PropertyTypeRepositoryInterface;

use App\Repositories\Eloquent\PropertyFeatureRepository;
use App\Repositories\Interfaces\PropertyFeatureRepositoryInterface;

use App\Repositories\Eloquent\PropertyAmenityRepository;
use App\Repositories\Interfaces\PropertyAmenityRepositoryInterface;

use App\Repositories\Eloquent\EloquentPropertyReviewRepository;
use App\Repositories\Interfaces\PropertyReviewRepositoryInterface;

use App\Repositories\Eloquent\PropertyFavoriteRepository;
use App\Repositories\Interfaces\PropertyFavoriteRepositoryInterface;

use App\Repositories\Eloquent\PropertyVisitRepository;
use App\Repositories\Interfaces\PropertyVisitRepositoryInterface;

use App\Repositories\Eloquent\PropertyAnalyticsRepository;
use App\Repositories\Interfaces\PropertyAnalyticsRepositoryInterface;

/*
|--------------------------------------------------------------------------
| APARTMENT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\ApartmentRepository;
use App\Repositories\Interfaces\ApartmentRepositoryInterface;

/*
|--------------------------------------------------------------------------
| UNIT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\UnitRepository;
use App\Repositories\Interfaces\UnitRepositoryInterface;

/*
|--------------------------------------------------------------------------
| LOCATION REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\CountryRepository;
use App\Repositories\Interfaces\CountryRepositoryInterface;

use App\Repositories\Eloquent\RegionRepository;
use App\Repositories\Interfaces\RegionRepositoryInterface;

use App\Repositories\Eloquent\CountyRepository;
use App\Repositories\Interfaces\CountyRepositoryInterface;

use App\Repositories\Eloquent\CityRepository;
use App\Repositories\Interfaces\CityRepositoryInterface;

use App\Repositories\Eloquent\AreaRepository;
use App\Repositories\Interfaces\AreaRepositoryInterface;

/*
|--------------------------------------------------------------------------
| AMENITY REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\AmenityRepository;
use App\Repositories\Interfaces\AmenityRepositoryInterface;

/*
|--------------------------------------------------------------------------
| DASHBOARD REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\DashboardRepository;
use App\Repositories\Interfaces\DashboardRepositoryInterface;

/*
|--------------------------------------------------------------------------
| TENANT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\TenantRepository;
use App\Repositories\Interfaces\TenantRepositoryInterface;

/*
|--------------------------------------------------------------------------
| TENANCY REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\TenancyRepository;
use App\Repositories\Interfaces\TenancyRepositoryInterface;

/*
|--------------------------------------------------------------------------
| LEASE REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\LeaseRepository;
use App\Repositories\Interfaces\LeaseRepositoryInterface;

/*
|--------------------------------------------------------------------------
| BOOKING REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\BookingRepository;
use App\Repositories\Interfaces\BookingRepositoryInterface;

/*
|--------------------------------------------------------------------------
| PLOT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\PlotRepository;
use App\Repositories\Interfaces\PlotRepositoryInterface;

/*
|--------------------------------------------------------------------------
| PLOT SALE REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\PlotSaleRepository;
use App\Repositories\Interfaces\PlotSaleRepositoryInterface;

/*
|--------------------------------------------------------------------------
| PLOT PAYMENT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\PlotPaymentRepository;
use App\Repositories\Interfaces\PlotPaymentRepositoryInterface;

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUEST REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\MaintenanceRequestRepository;
use App\Repositories\Interfaces\MaintenanceRequestRepositoryInterface;

/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORY REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\MaintenanceCategoryRepository;
use App\Repositories\Interfaces\MaintenanceCategoryRepositoryInterface;

/*
|--------------------------------------------------------------------------
| ONGOING MAINTENANCE REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\OngoingMaintenanceRepository;
use App\Repositories\Interfaces\OngoingMaintenanceRepositoryInterface;

/*
|--------------------------------------------------------------------------
| COMPLETED MAINTENANCE REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\CompletedMaintenanceRepository;
use App\Repositories\Interfaces\CompletedMaintenanceRepositoryInterface;

/*
|--------------------------------------------------------------------------
| MAINTENANCE ASSIGNMENT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\MaintenanceAssignmentRepository;
use App\Repositories\Interfaces\MaintenanceAssignmentRepositoryInterface;

/*
|--------------------------------------------------------------------------
| MAINTENANCE REPORT REPOSITORIES
|--------------------------------------------------------------------------
*/

use App\Repositories\Eloquent\MaintenanceReportRepository;
use App\Repositories\Interfaces\MaintenanceReportRepositoryInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services and repository bindings.
     */
    public function register(): void
    {
        /*
        |--------------------------------------------------------------------------
        | USER
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | ACTIVITY LOG
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            ActivityLogRepositoryInterface::class,
            ActivityLogRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | RBAC
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            RoleRepositoryInterface::class,
            RoleRepository::class
        );

        $this->app->bind(
            PermissionRepositoryInterface::class,
            PermissionRepository::class
        );

        $this->app->bind(
            RoleRequestRepositoryInterface::class,
            RoleRequestRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | PROPERTY
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            PropertyRepositoryInterface::class,
            PropertyRepository::class
        );

        $this->app->bind(
            PropertyCategoryInterface::class,
            PropertyCategoryRepository::class
        );

        $this->app->bind(
            PropertyTypeRepositoryInterface::class,
            PropertyTypeRepository::class
        );

        $this->app->bind(
            PropertyFeatureRepositoryInterface::class,
            PropertyFeatureRepository::class
        );

        $this->app->bind(
            PropertyAmenityRepositoryInterface::class,
            PropertyAmenityRepository::class
        );

        $this->app->bind(
            PropertyReviewRepositoryInterface::class,
            EloquentPropertyReviewRepository::class
        );

        $this->app->bind(
            PropertyFavoriteRepositoryInterface::class,
            PropertyFavoriteRepository::class
        );

        $this->app->bind(
            PropertyVisitRepositoryInterface::class,
            PropertyVisitRepository::class
        );

        $this->app->bind(
            PropertyAnalyticsRepositoryInterface::class,
            PropertyAnalyticsRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | APARTMENT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            ApartmentRepositoryInterface::class,
            ApartmentRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | UNIT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            UnitRepositoryInterface::class,
            UnitRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | LOCATION
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            CountryRepositoryInterface::class,
            CountryRepository::class
        );

        $this->app->bind(
            RegionRepositoryInterface::class,
            RegionRepository::class
        );

        $this->app->bind(
            CountyRepositoryInterface::class,
            CountyRepository::class
        );

        $this->app->bind(
            CityRepositoryInterface::class,
            CityRepository::class
        );

        $this->app->bind(
            AreaRepositoryInterface::class,
            AreaRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | AMENITY
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            AmenityRepositoryInterface::class,
            AmenityRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            DashboardRepositoryInterface::class,
            DashboardRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | TENANT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            TenantRepositoryInterface::class,
            TenantRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | TENANCY
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            TenancyRepositoryInterface::class,
            TenancyRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | LEASE
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            LeaseRepositoryInterface::class,
            LeaseRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | BOOKING
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            BookingRepositoryInterface::class,
            BookingRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | PLOT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            PlotRepositoryInterface::class,
            PlotRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | PLOT SALE
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            PlotSaleRepositoryInterface::class,
            PlotSaleRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | PLOT PAYMENT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            PlotPaymentRepositoryInterface::class,
            PlotPaymentRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE REQUEST
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            MaintenanceRequestRepositoryInterface::class,
            MaintenanceRequestRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE CATEGORY
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            MaintenanceCategoryRepositoryInterface::class,
            MaintenanceCategoryRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | ONGOING MAINTENANCE
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            OngoingMaintenanceRepositoryInterface::class,
            OngoingMaintenanceRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | COMPLETED MAINTENANCE
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            CompletedMaintenanceRepositoryInterface::class,
            CompletedMaintenanceRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            MaintenanceAssignmentRepositoryInterface::class,
            MaintenanceAssignmentRepository::class
        );

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE REPORT
        |--------------------------------------------------------------------------
        */

        $this->app->bind(
            MaintenanceReportRepositoryInterface::class,
            MaintenanceReportRepository::class
        );
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SUPER ADMIN GLOBAL PERMISSION BYPASS
        |--------------------------------------------------------------------------
        */

        Gate::before(function ($user, $ability) {
            if (
                method_exists($user, 'hasRole') &&
                $user->hasRole('super-admin')
            ) {
                return true;
            }

            return null;
        });
    }
}
