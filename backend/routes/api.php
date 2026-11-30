
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\PasswordController;
use App\Http\Controllers\Api\Auth\VerificationController;

/*
|--------------------------------------------------------------------------
| PROFILE / USERS
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Profile\ProfileController;
use App\Http\Controllers\Api\User\UserController;

/*
|--------------------------------------------------------------------------
| RBAC
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\RBAC\RoleController;
use App\Http\Controllers\Api\RBAC\PermissionController;
use App\Http\Controllers\Api\RoleRequest\RoleRequestController;

/*
|--------------------------------------------------------------------------
| PROPERTY MODULE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Property\PropertyController;
use App\Http\Controllers\Api\Unit\UnitController;
use App\Http\Controllers\Api\PropertyCategory\PropertyCategoryController;
use App\Http\Controllers\Api\PropertyType\PropertyTypeController;
use App\Http\Controllers\Api\PropertyFeature\PropertyFeatureController;
use App\Http\Controllers\Api\PropertyFeature\PropertyFeatureAssignmentController;
use App\Http\Controllers\Api\PropertyAmenity\PropertyAmenityController;
use App\Http\Controllers\Api\Amenity\AmenityController;
use App\Http\Controllers\Api\PropertyReview\PropertyReviewController;
use App\Http\Controllers\Api\PropertyVisit\PropertyVisitController;
use App\Http\Controllers\Api\PropertyFavorite\PropertyFavoriteController;
use App\Http\Controllers\Api\PropertyAnalytics\PropertyAnalyticsController;
use App\Http\Controllers\Api\Apartment\ApartmentController;
use App\Http\Controllers\Api\Dashboard\DashboardController;

/*
|--------------------------------------------------------------------------
| TENANT / TENANCY
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Tenant\TenantController;
use App\Http\Controllers\Api\Tenancy\TenancyController;

/*
|--------------------------------------------------------------------------
| LEASE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Lease\LeaseController;

/*
|--------------------------------------------------------------------------
| BOOKING
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Booking\BookingController;


/*
|--------------------------------------------------------------------------
| MAINTENANCE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Maintenance\MaintenanceRequestController;
use App\Http\Controllers\Api\Maintenance\MaintenanceCategoryController;
use App\Http\Controllers\Api\Maintenance\OngoingMaintenanceController;
use App\Http\Controllers\Api\Maintenance\CompletedMaintenanceController;
use App\Http\Controllers\Api\Maintenance\MaintenanceAssignmentController;
use App\Http\Controllers\Api\Maintenance\MaintenanceReportController;

/*
|--------------------------------------------------------------------------
| PLOT
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Plot\PlotController;

/*
|--------------------------------------------------------------------------
| PLOT SALE
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\PlotSales\PlotSalesController;

/*
|--------------------------------------------------------------------------
| PLOT PAYMENT
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\PlotPayment\PlotPaymentController;

/*
|--------------------------------------------------------------------------
| ACTIVITY LOGS
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\UserActivity\UserActivityController;

/*
|--------------------------------------------------------------------------
| GEOGRAPHICAL-LOCATIONS
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Location\CountryController;
use App\Http\Controllers\Api\Location\CountyController;
use App\Http\Controllers\Api\Location\RegionController;
use App\Http\Controllers\Api\Location\CityController;
use App\Http\Controllers\Api\Location\AreaController;




/*
|--------------------------------------------------------------------------
| PUBLIC AUTH ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('auth')
    ->name('auth.')
    ->group(function () {

        Route::post(
            'register',
            [AuthController::class, 'register']
        )->name('register');

        Route::post(
            'login',
            [AuthController::class, 'login']
        )->name('login');

        Route::post(
            'forgot-password',
            [PasswordController::class, 'forgotPassword']
        )->name('forgot-password');

        Route::post(
            'reset-password',
            [PasswordController::class, 'resetPassword']
        )->name('reset-password');

        Route::post(
            'verify-otp',
            [VerificationController::class, 'verifyOtp']
        )->name('verify-otp');

        Route::post(
            'resend-otp',
            [VerificationController::class, 'resendOtp']
        )->name('resend-otp');
    });


/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED USER
    |--------------------------------------------------------------------------
    */

    Route::get('user', function (Request $request) {
        return $request->user()->load([
            'roles',
            'permissions',
        ]);
    });

    Route::post(
        'logout',
        [AuthController::class, 'logout']
    )->name('auth.logout');

    Route::post(
        'refresh-token',
        [AuthController::class, 'refreshToken']
    )->name('auth.refresh-token');


    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::prefix('dashboard')
        ->name('dashboard.')
        ->group(function () {

            Route::get(
                '/',
                [DashboardController::class, 'index']
            )
                ->middleware('permission:dashboard.view')
                ->name('index');

            Route::get(
                'config',
                [DashboardController::class, 'config']
            )
                ->middleware('permission:dashboard.view')
                ->name('config');
        });


    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */

    Route::prefix('profile')
        ->name('profile.')
        ->group(function () {

            Route::get(
                '/',
                [ProfileController::class, 'show']
            )->name('show');

            Route::put(
                '/',
                [ProfileController::class, 'update']
            )->name('update');

            Route::post(
                'change-password',
                [ProfileController::class, 'changePassword']
            )->name('change-password');

            Route::post(
                'upload-avatar',
                [ProfileController::class, 'uploadAvatar']
            )->name('upload-avatar');
        });


    /*
    |--------------------------------------------------------------------------
    | ROLE REQUESTS
    |--------------------------------------------------------------------------
    */

    Route::prefix('role-requests')
        ->name('role-requests.')
        ->group(function () {

            Route::post(
                '/',
                [RoleRequestController::class, 'store']
            )->name('store');

            Route::get(
                'me',
                [RoleRequestController::class, 'myRequests']
            )->name('my');

            Route::middleware('role:super-admin|admin')
                ->group(function () {

                    Route::get(
                        '/',
                        [RoleRequestController::class, 'index']
                    )->name('index');

                    Route::get(
                        'pending',
                        [RoleRequestController::class, 'pending']
                    )->name('pending');

                    Route::get(
                        '{role_request}',
                        [RoleRequestController::class, 'show']
                    )->name('show');

                    Route::post(
                        '{role_request}/approve',
                        [RoleRequestController::class, 'approve']
                    )->name('approve');

                    Route::post(
                        '{role_request}/reject',
                        [RoleRequestController::class, 'reject']
                    )->name('reject');

                    Route::delete(
                        '{role_request}',
                        [RoleRequestController::class, 'destroy']
                    )->name('destroy');
                });
        });


    /*
    |--------------------------------------------------------------------------
    | USER ACTIVITY LOGS
    |--------------------------------------------------------------------------
    */

    Route::prefix('activity-logs')
        ->name('activity-logs.')
        ->group(function () {

            Route::get(
                'my-activities',
                [UserActivityController::class, 'myActivities']
            )->name('my');

            Route::middleware('role:super-admin|admin')
                ->group(function () {

                    Route::get(
                        '/',
                        [UserActivityController::class, 'index']
                    )->name('index');

                    Route::get(
                        '{activity_log}',
                        [UserActivityController::class, 'show']
                    )->name('show');

                    Route::post(
                        '/',
                        [UserActivityController::class, 'store']
                    )->name('store');

                    Route::delete(
                        '{activity_log}',
                        [UserActivityController::class, 'destroy']
                    )->name('destroy');
                });
        });


    /*
    |--------------------------------------------------------------------------
    | PROPERTIES
    |--------------------------------------------------------------------------
    */

    Route::prefix('properties')
        ->name('properties.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | PROPERTY CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [PropertyController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PropertyController::class, 'store']
            )->name('store');

            Route::get(
                '{property}',
                [PropertyController::class, 'show']
            )
                ->whereNumber('property')
                ->name('show');

            Route::put(
                '{property}',
                [PropertyController::class, 'update']
            )
                ->whereNumber('property')
                ->name('update');

            Route::patch(
                '{property}',
                [PropertyController::class, 'update']
            )
                ->whereNumber('property')
                ->name('patch');

            Route::delete(
                '{property}',
                [PropertyController::class, 'destroy']
            )
                ->whereNumber('property')
                ->name('destroy');


            /*
            |--------------------------------------------------------------------------
            | PROPERTY FEATURES
            |--------------------------------------------------------------------------
            */

            Route::prefix('{property}/features')
                ->name('features.')
                ->whereNumber('property')
                ->group(function () {

                    Route::get(
                        '/',
                        [PropertyFeatureAssignmentController::class, 'index']
                    )->name('index');

                    Route::post(
                        '{feature}',
                        [PropertyFeatureAssignmentController::class, 'attach']
                    )
                        ->whereNumber('feature')
                        ->name('attach');

                    Route::put(
                        '{feature}',
                        [PropertyFeatureAssignmentController::class, 'update']
                    )
                        ->whereNumber('feature')
                        ->name('update');

                    Route::patch(
                        '{feature}',
                        [PropertyFeatureAssignmentController::class, 'update']
                    )
                        ->whereNumber('feature')
                        ->name('patch');

                    Route::delete(
                        '{feature}',
                        [PropertyFeatureAssignmentController::class, 'detach']
                    )
                        ->whereNumber('feature')
                        ->name('detach');
                });


            /*
            |--------------------------------------------------------------------------
            | PROPERTY AMENITIES
            |--------------------------------------------------------------------------
            */

            Route::prefix('{property}/amenities')
                ->name('amenities.')
                ->whereNumber('property')
                ->group(function () {

                    Route::get(
                        '/',
                        [PropertyAmenityController::class, 'index']
                    )->name('index');

                    Route::post(
                        '{amenity}',
                        [PropertyAmenityController::class, 'attach']
                    )
                        ->whereNumber('amenity')
                        ->name('attach');

                    Route::put(
                        '{amenity}',
                        [PropertyAmenityController::class, 'update']
                    )
                        ->whereNumber('amenity')
                        ->name('update');

                    Route::patch(
                        '{amenity}',
                        [PropertyAmenityController::class, 'update']
                    )
                        ->whereNumber('amenity')
                        ->name('patch');

                    Route::delete(
                        '{amenity}',
                        [PropertyAmenityController::class, 'detach']
                    )
                        ->whereNumber('amenity')
                        ->name('detach');
                });
        });


    /*
    |--------------------------------------------------------------------------
    | APARTMENTS
    |--------------------------------------------------------------------------
    */

    Route::prefix('apartments')
        ->name('apartments.')
        ->group(function () {

            Route::get(
                '/',
                [ApartmentController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [ApartmentController::class, 'store']
            )->name('store');

            Route::get(
                '{apartment}',
                [ApartmentController::class, 'show']
            )
                ->whereNumber('apartment')
                ->name('show');

            Route::put(
                '{apartment}',
                [ApartmentController::class, 'update']
            )
                ->whereNumber('apartment')
                ->name('update');

            Route::patch(
                '{apartment}',
                [ApartmentController::class, 'update']
            )
                ->whereNumber('apartment')
                ->name('patch');

            Route::delete(
                '{apartment}',
                [ApartmentController::class, 'destroy']
            )
                ->whereNumber('apartment')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | TENANTS
    |--------------------------------------------------------------------------
    */

    Route::prefix('tenants')
        ->name('tenants.')
        ->group(function () {

            Route::get(
                'users',
                [TenantController::class, 'tenantUsers']
            )->name('users');

            Route::get(
                'all-users',
                [TenantController::class, 'allTenantUsers']
            )->name('all-users');

            Route::get(
                'available-users',
                [TenantController::class, 'availableUsers']
            )->name('available-users');

            Route::get(
                'search',
                [TenantController::class, 'search']
            )->name('search');

            Route::get(
                'statistics',
                [TenantController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [TenantController::class, 'reports']
            )->name('reports');

            Route::get(
                'active',
                [TenantController::class, 'active']
            )->name('active');

            Route::get(
                'pending',
                [TenantController::class, 'pending']
            )->name('pending');

            Route::get(
                'inactive',
                [TenantController::class, 'inactive']
            )->name('inactive');

            Route::get(
                'blacklisted',
                [TenantController::class, 'blacklisted']
            )->name('blacklisted');

            /*
            |--------------------------------------------------------------------------
            | TENANT CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [TenantController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [TenantController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | TENANT STATUS ACTIONS
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{tenant}/activate',
                [TenantController::class, 'activate']
            )
                ->whereNumber('tenant')
                ->name('activate');

            Route::patch(
                '{tenant}/deactivate',
                [TenantController::class, 'deactivate']
            )
                ->whereNumber('tenant')
                ->name('deactivate');

            Route::patch(
                '{tenant}/pending',
                [TenantController::class, 'pendingStatus']
            )
                ->whereNumber('tenant')
                ->name('pending');

            Route::patch(
                '{tenant}/blacklist',
                [TenantController::class, 'blacklist']
            )
                ->whereNumber('tenant')
                ->name('blacklist');

            /*
            |--------------------------------------------------------------------------
            | TENANT VERIFICATION
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{tenant}/verify',
                [TenantController::class, 'verify']
            )
                ->whereNumber('tenant')
                ->name('verify');

            Route::patch(
                '{tenant}/unverify',
                [TenantController::class, 'unverify']
            )
                ->whereNumber('tenant')
                ->name('unverify');

            /*
            |--------------------------------------------------------------------------
            | TENANT DOCUMENTS
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{tenant}/photo',
                [TenantController::class, 'uploadPhoto']
            )
                ->whereNumber('tenant')
                ->name('photo.upload');

            Route::post(
                '{tenant}/id-front',
                [TenantController::class, 'uploadIdFront']
            )
                ->whereNumber('tenant')
                ->name('id-front.upload');

            Route::post(
                '{tenant}/id-back',
                [TenantController::class, 'uploadIdBack']
            )
                ->whereNumber('tenant')
                ->name('id-back.upload');

            /*
            |--------------------------------------------------------------------------
            | TENANT RESTORE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{tenant}/restore',
                [TenantController::class, 'restore']
            )
                ->whereNumber('tenant')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | TENANT FORCE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{tenant}/force',
                [TenantController::class, 'forceDelete']
            )
                ->whereNumber('tenant')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | TENANT SHOW
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{tenant}',
                [TenantController::class, 'show']
            )
                ->whereNumber('tenant')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | TENANT UPDATE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{tenant}',
                [TenantController::class, 'update']
            )
                ->whereNumber('tenant')
                ->name('update');

            Route::patch(
                '{tenant}',
                [TenantController::class, 'update']
            )
                ->whereNumber('tenant')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | TENANT DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{tenant}',
                [TenantController::class, 'destroy']
            )
                ->whereNumber('tenant')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | TENANCIES
    |--------------------------------------------------------------------------
    */

    Route::prefix('tenancies')
        ->name('tenancies.')
        ->group(function () {

            Route::get(
                'search',
                [TenancyController::class, 'index']
            )->name('search');

            Route::get(
                'statistics',
                [TenancyController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'active',
                [TenancyController::class, 'index']
            )
                ->defaults('status', 'active')
                ->name('active');

            Route::get(
                'pending',
                [TenancyController::class, 'index']
            )
                ->defaults('status', 'pending')
                ->name('pending');

            Route::get(
                'expired',
                [TenancyController::class, 'index']
            )
                ->defaults('status', 'expired')
                ->name('expired');

            Route::get(
                'terminated',
                [TenancyController::class, 'index']
            )
                ->defaults('status', 'terminated')
                ->name('terminated');

            Route::get(
                'cancelled',
                [TenancyController::class, 'index']
            )
                ->defaults('status', 'cancelled')
                ->name('cancelled');

            /*
            |--------------------------------------------------------------------------
            | TENANCY CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [TenancyController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [TenancyController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | ASSIGN UNIT
            |--------------------------------------------------------------------------
            */

            Route::post(
                'assign-unit',
                [TenancyController::class, 'assignUnit']
            )->name('assign-unit');

            /*
            |--------------------------------------------------------------------------
            | RESTORE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{tenancy}/restore',
                [TenancyController::class, 'restore']
            )
                ->whereNumber('tenancy')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | FORCE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{tenancy}/force',
                [TenancyController::class, 'forceDelete']
            )
                ->whereNumber('tenancy')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | STATUS MANAGEMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{tenancy}/activate',
                [TenancyController::class, 'activate']
            )
                ->whereNumber('tenancy')
                ->name('activate');

            Route::patch(
                '{tenancy}/deactivate',
                [TenancyController::class, 'deactivate']
            )
                ->whereNumber('tenancy')
                ->name('deactivate');

            Route::patch(
                '{tenancy}/renew',
                [TenancyController::class, 'renew']
            )
                ->whereNumber('tenancy')
                ->name('renew');

            Route::patch(
                '{tenancy}/terminate',
                [TenancyController::class, 'terminate']
            )
                ->whereNumber('tenancy')
                ->name('terminate');

            Route::patch(
                '{tenancy}/cancel',
                [TenancyController::class, 'cancel']
            )
                ->whereNumber('tenancy')
                ->name('cancel');

            /*
            |--------------------------------------------------------------------------
            | TENANCY SHOW
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{tenancy}',
                [TenancyController::class, 'show']
            )
                ->whereNumber('tenancy')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | TENANCY UPDATE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{tenancy}',
                [TenancyController::class, 'update']
            )
                ->whereNumber('tenancy')
                ->name('update');

            Route::patch(
                '{tenancy}',
                [TenancyController::class, 'update']
            )
                ->whereNumber('tenancy')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | TENANCY DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{tenancy}',
                [TenancyController::class, 'destroy']
            )
                ->whereNumber('tenancy')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | LEASES
    |--------------------------------------------------------------------------
    */

    Route::prefix('leases')
        ->name('leases.')
        ->group(function () {

            Route::get(
                'search',
                [LeaseController::class, 'search']
            )->name('search');

            Route::get(
                'statistics',
                [LeaseController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'active',
                [LeaseController::class, 'active']
            )->name('active');

            Route::get(
                'draft',
                [LeaseController::class, 'draft']
            )->name('draft');

            Route::get(
                'pending',
                [LeaseController::class, 'pending']
            )->name('pending');

            Route::get(
                'expired',
                [LeaseController::class, 'expired']
            )->name('expired');

            Route::get(
                'terminated',
                [LeaseController::class, 'terminated']
            )->name('terminated');

            Route::get(
                'cancelled',
                [LeaseController::class, 'cancelled']
            )->name('cancelled');

            /*
            |--------------------------------------------------------------------------
            | LEASE DATE FILTERS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'expiring',
                [LeaseController::class, 'expiring']
            )->name('expiring');

            Route::get(
                'upcoming',
                [LeaseController::class, 'upcoming']
            )->name('upcoming');

            /*
            |--------------------------------------------------------------------------
            | LEASES BY TENANCY
            |--------------------------------------------------------------------------
            */

            Route::get(
                'tenancy/{tenancyId}',
                [LeaseController::class, 'byTenancy']
            )
                ->whereNumber('tenancyId')
                ->name('by-tenancy');

            /*
            |--------------------------------------------------------------------------
            | LEASE BY LEASE NUMBER
            |--------------------------------------------------------------------------
            */

            Route::get(
                'number/{leaseNumber}',
                [LeaseController::class, 'showByLeaseNumber']
            )->name('by-number');

            /*
            |--------------------------------------------------------------------------
            | LEASE CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [LeaseController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [LeaseController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | LEASE STATUS ACTIONS
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/activate',
                [LeaseController::class, 'activate']
            )
                ->whereNumber('id')
                ->name('activate');

            Route::patch(
                '{id}/pending',
                [LeaseController::class, 'setPending']
            )
                ->whereNumber('id')
                ->name('pending');

            Route::patch(
                '{id}/draft',
                [LeaseController::class, 'setDraft']
            )
                ->whereNumber('id')
                ->name('draft');

            Route::patch(
                '{id}/expire',
                [LeaseController::class, 'expire']
            )
                ->whereNumber('id')
                ->name('expire');

            Route::patch(
                '{id}/terminate',
                [LeaseController::class, 'terminate']
            )
                ->whereNumber('id')
                ->name('terminate');

            Route::patch(
                '{id}/cancel',
                [LeaseController::class, 'cancel']
            )
                ->whereNumber('id')
                ->name('cancel');

            /*
            |--------------------------------------------------------------------------
            | EXPIRE ENDED LEASES
            |--------------------------------------------------------------------------
            */

            Route::post(
                'expire-ended',
                [LeaseController::class, 'expireEnded']
            )->name('expire-ended');

            /*
            |--------------------------------------------------------------------------
            | LEASE RESTORE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/restore',
                [LeaseController::class, 'restore']
            )
                ->whereNumber('id')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | LEASE FORCE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}/force',
                [LeaseController::class, 'forceDelete']
            )
                ->whereNumber('id')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | LEASE SHOW
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{id}',
                [LeaseController::class, 'show']
            )
                ->whereNumber('id')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | LEASE UPDATE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{id}',
                [LeaseController::class, 'update']
            )
                ->whereNumber('id')
                ->name('update');

            Route::patch(
                '{id}',
                [LeaseController::class, 'update']
            )
                ->whereNumber('id')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | LEASE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}',
                [LeaseController::class, 'destroy']
            )
                ->whereNumber('id')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | BOOKINGS
    |--------------------------------------------------------------------------
    */

    Route::prefix('bookings')
        ->name('bookings.')
        ->group(function () {

            Route::get(
                'search',
                [BookingController::class, 'search']
            )->name('search');

            Route::get(
                'statistics',
                [BookingController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [BookingController::class, 'reports']
            )->name('reports');

            Route::get(
                'available-units',
                [BookingController::class, 'availableUnits']
            )->name('available-units');

            Route::get(
                'available-users',
                [BookingController::class, 'availableUsers']
            )->name('available-users');

            /*
            |--------------------------------------------------------------------------
            | BOOKING STATUS LISTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'pending',
                [BookingController::class, 'pending']
            )->name('pending');

            Route::get(
                'confirmed',
                [BookingController::class, 'confirmed']
            )->name('confirmed');

            Route::get(
                'active',
                [BookingController::class, 'active']
            )->name('active');

            Route::get(
                'completed',
                [BookingController::class, 'completed']
            )->name('completed');

            Route::get(
                'cancelled',
                [BookingController::class, 'cancelled']
            )->name('cancelled');

            Route::get(
                'rejected',
                [BookingController::class, 'rejected']
            )->name('rejected');

            Route::get(
                'expired',
                [BookingController::class, 'expired']
            )->name('expired');

            /*
            |--------------------------------------------------------------------------
            | BOOKING CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [BookingController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [BookingController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | BOOKING WORKFLOW ACTIONS
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{booking}/confirm',
                [BookingController::class, 'confirm']
            )
                ->whereNumber('booking')
                ->name('confirm');

            Route::post(
                '{booking}/approve',
                [BookingController::class, 'approve']
            )
                ->whereNumber('booking')
                ->name('approve');

            Route::post(
                '{booking}/check-in',
                [BookingController::class, 'checkIn']
            )
                ->whereNumber('booking')
                ->name('check-in');

            Route::post(
                '{booking}/complete',
                [BookingController::class, 'complete']
            )
                ->whereNumber('booking')
                ->name('complete');

            Route::post(
                '{booking}/cancel',
                [BookingController::class, 'cancel']
            )
                ->whereNumber('booking')
                ->name('cancel');

            Route::post(
                '{booking}/reject',
                [BookingController::class, 'reject']
            )
                ->whereNumber('booking')
                ->name('reject');

            Route::post(
                '{booking}/expire',
                [BookingController::class, 'expire']
            )
                ->whereNumber('booking')
                ->name('expire');

            /*
            |--------------------------------------------------------------------------
            | BOOKING RESTORE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{booking}/restore',
                [BookingController::class, 'restore']
            )
                ->whereNumber('booking')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | BOOKING FORCE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{booking}/force',
                [BookingController::class, 'forceDelete']
            )
                ->whereNumber('booking')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | BOOKING SHOW
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{booking}',
                [BookingController::class, 'show']
            )
                ->whereNumber('booking')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | BOOKING UPDATE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{booking}',
                [BookingController::class, 'update']
            )
                ->whereNumber('booking')
                ->name('update');

            Route::patch(
                '{booking}',
                [BookingController::class, 'update']
            )
                ->whereNumber('booking')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | BOOKING DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{booking}',
                [BookingController::class, 'destroy']
            )
                ->whereNumber('booking')
                ->name('destroy');
        });


     /*
     |--------------------------------------------------------------------------
     | MAINTENANCE REQUESTS
     |--------------------------------------------------------------------------
    */

    Route::prefix('maintenance-requests')
         ->name('maintenance-requests.')
         ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            [MaintenanceRequestController::class, 'statistics']
        )->name('statistics');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE STATUS LISTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'pending',
            [MaintenanceRequestController::class, 'pending']
        )->name('pending');

        Route::get(
            'approved',
            [MaintenanceRequestController::class, 'approved']
        )->name('approved');

        Route::get(
            'rejected',
            [MaintenanceRequestController::class, 'rejected']
        )->name('rejected');

        Route::get(
            'assigned',
            [MaintenanceRequestController::class, 'assigned']
        )->name('assigned');

        Route::get(
            'in-progress',
            [MaintenanceRequestController::class, 'inProgress']
        )->name('in-progress');

        Route::get(
            'on-hold',
            [MaintenanceRequestController::class, 'onHold']
        )->name('on-hold');

        Route::get(
            'completed',
            [MaintenanceRequestController::class, 'completed']
        )->name('completed');

        Route::get(
            'cancelled',
            [MaintenanceRequestController::class, 'cancelled']
        )->name('cancelled');

        Route::get(
            'overdue',
            [MaintenanceRequestController::class, 'overdue']
        )->name('overdue');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE REQUESTS BY RELATIONSHIP
        |--------------------------------------------------------------------------
        */

        Route::get(
            'property/{propertyId}',
            [MaintenanceRequestController::class, 'byProperty']
        )
            ->whereNumber('propertyId')
            ->name('by-property');

        Route::get(
            'unit/{unitId}',
            [MaintenanceRequestController::class, 'byUnit']
        )
            ->whereNumber('unitId')
            ->name('by-unit');

        Route::get(
            'tenant/{tenantId}',
            [MaintenanceRequestController::class, 'byTenant']
        )
            ->whereNumber('tenantId')
            ->name('by-tenant');

        Route::get(
            'technician/{technicianId}',
            [MaintenanceRequestController::class, 'byTechnician']
        )
            ->whereNumber('technicianId')
            ->name('by-technician');

        Route::get(
            'category/{categoryId}',
            [MaintenanceRequestController::class, 'byCategory']
        )
            ->whereNumber('categoryId')
            ->name('by-category');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE REQUEST CRUD
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [MaintenanceRequestController::class, 'index']
        )->name('index');

        Route::post(
            '/',
            [MaintenanceRequestController::class, 'store']
        )->name('store');

        /*
        |--------------------------------------------------------------------------
        | UPDATE MAINTENANCE STATUS
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{maintenanceRequest}/status',
            [MaintenanceRequestController::class, 'updateStatus']
        )
            ->whereNumber('maintenanceRequest')
            ->name('update-status');

        /*
        |--------------------------------------------------------------------------
        | SHOW MAINTENANCE REQUEST
        |--------------------------------------------------------------------------
        */

        Route::get(
            '{maintenanceRequest}',
            [MaintenanceRequestController::class, 'show']
        )
            ->whereNumber('maintenanceRequest')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | UPDATE MAINTENANCE REQUEST
        |--------------------------------------------------------------------------
        */

        Route::put(
            '{maintenanceRequest}',
            [MaintenanceRequestController::class, 'update']
        )
            ->whereNumber('maintenanceRequest')
            ->name('update');

        Route::patch(
            '{maintenanceRequest}',
            [MaintenanceRequestController::class, 'update']
        )
            ->whereNumber('maintenanceRequest')
            ->name('patch');

        /*
        |--------------------------------------------------------------------------
        | DELETE MAINTENANCE REQUEST
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '{maintenanceRequest}',
            [MaintenanceRequestController::class, 'destroy']
        )
            ->whereNumber('maintenanceRequest')
            ->name('destroy');
    });



/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORIES
|--------------------------------------------------------------------------
*/

    Route::prefix('maintenance-categories')
        ->name('maintenance-categories.')
        ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | CATEGORY STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            [MaintenanceCategoryController::class, 'statistics']
        )->name('statistics');

        /*
        |--------------------------------------------------------------------------
        | CATEGORY STATUS LISTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'active',
            [MaintenanceCategoryController::class, 'active']
        )->name('active');

        Route::get(
            'inactive',
            [MaintenanceCategoryController::class, 'inactive']
        )->name('inactive');

        /*
        |--------------------------------------------------------------------------
        | CATEGORY LIST AND CREATE
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [MaintenanceCategoryController::class, 'index']
        )->name('index');

        Route::post(
            '/',
            [MaintenanceCategoryController::class, 'store']
        )->name('store');

        /*
        |--------------------------------------------------------------------------
        | CATEGORY STATUS MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/status',
            [MaintenanceCategoryController::class, 'updateStatus']
        )
            ->whereNumber('id')
            ->name('update-status');

        /*
        |--------------------------------------------------------------------------
        | SHOW CATEGORY
        |--------------------------------------------------------------------------
        */

        Route::get(
            '{id}',
            [MaintenanceCategoryController::class, 'show']
        )
            ->whereNumber('id')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | UPDATE CATEGORY
        |--------------------------------------------------------------------------
        */

        Route::put(
            '{id}',
            [MaintenanceCategoryController::class, 'update']
        )
            ->whereNumber('id')
            ->name('update');

        Route::patch(
            '{id}',
            [MaintenanceCategoryController::class, 'update']
        )
            ->whereNumber('id')
            ->name('patch');

        /*
        |--------------------------------------------------------------------------
        | DELETE CATEGORY
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '{id}',
            [MaintenanceCategoryController::class, 'destroy']
        )
            ->whereNumber('id')
            ->name('destroy');
    });



/*
|--------------------------------------------------------------------------
| ONGOING MAINTENANCE
|--------------------------------------------------------------------------
*/
 
    Route::prefix('ongoing-maintenance')
      ->name('ongoing-maintenance.')
      ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | ONGOING MAINTENANCE STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            [OngoingMaintenanceController::class, 'statistics']
        )->name('statistics');

        /*
        |--------------------------------------------------------------------------
        | ONGOING MAINTENANCE STATUS LISTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'assigned',
            [OngoingMaintenanceController::class, 'assigned']
        )->name('assigned');

        Route::get(
            'in-progress',
            [OngoingMaintenanceController::class, 'inProgress']
        )->name('in-progress');

        Route::get(
            'on-hold',
            [OngoingMaintenanceController::class, 'onHold']
        )->name('on-hold');

        Route::get(
            'overdue',
            [OngoingMaintenanceController::class, 'overdue']
        )->name('overdue');

        /*
        |--------------------------------------------------------------------------
        | TECHNICIAN MAINTENANCE
        |--------------------------------------------------------------------------
        */

        Route::get(
            'my-maintenance',
            [OngoingMaintenanceController::class, 'myMaintenance']
        )->name('my-maintenance');

        Route::get(
            'technician/{technicianId}',
            [OngoingMaintenanceController::class, 'byTechnician']
        )
            ->whereNumber('technicianId')
            ->name('technician');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE FILTERS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'property/{propertyId}',
            [OngoingMaintenanceController::class, 'byProperty']
        )
            ->whereNumber('propertyId')
            ->name('property');

        Route::get(
            'unit/{unitId}',
            [OngoingMaintenanceController::class, 'byUnit']
        )
            ->whereNumber('unitId')
            ->name('unit');

        Route::get(
            'category/{categoryId}',
            [OngoingMaintenanceController::class, 'byCategory']
        )
            ->whereNumber('categoryId')
            ->name('category');

        /*
        |--------------------------------------------------------------------------
        | ONGOING MAINTENANCE LIST
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [OngoingMaintenanceController::class, 'index']
        )->name('index');

        /*
        |--------------------------------------------------------------------------
        | SHOW ONGOING MAINTENANCE
        |--------------------------------------------------------------------------
        */

        Route::get(
            '{id}',
            [OngoingMaintenanceController::class, 'show']
        )
            ->whereNumber('id')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | START MAINTENANCE
        |--------------------------------------------------------------------------
        */

        Route::post(
            '{id}/start',
            [OngoingMaintenanceController::class, 'start']
        )
            ->whereNumber('id')
            ->name('start');

        /*
        |--------------------------------------------------------------------------
        | UPDATE MAINTENANCE PROGRESS
        |--------------------------------------------------------------------------
        */

        Route::post(
            '{id}/progress',
            [OngoingMaintenanceController::class, 'updateProgress']
        )
            ->whereNumber('id')
            ->name('progress');

        /*
        |--------------------------------------------------------------------------
        | PUT MAINTENANCE ON HOLD
        |--------------------------------------------------------------------------
        */

        Route::post(
            '{id}/hold',
            [OngoingMaintenanceController::class, 'putOnHold']
        )
            ->whereNumber('id')
            ->name('hold');

        /*
        |--------------------------------------------------------------------------
        | RESUME MAINTENANCE
        |--------------------------------------------------------------------------
        */

        Route::post(
            '{id}/resume',
            [OngoingMaintenanceController::class, 'resume']
        )
            ->whereNumber('id')
            ->name('resume');

        /*
        |--------------------------------------------------------------------------
        | COMPLETE MAINTENANCE
        |--------------------------------------------------------------------------
        */

        Route::post(
            '{id}/complete',
            [OngoingMaintenanceController::class, 'complete']
        )
            ->whereNumber('id')
            ->name('complete');
    });


    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE STATISTICS
    |--------------------------------------------------------------------------
    */

    Route::prefix('completed-maintenance')
       ->name('completed-maintenance.')
       ->group(function () {

      /*
     |--------------------------------------------------------------------------
     | COMPLETED MAINTENANCE STATISTICS
     |--------------------------------------------------------------------------
      */

    Route::get(
        'statistics',
        [CompletedMaintenanceController::class, 'statistics']
    )->name('statistics');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get(
        'dashboard',
        [CompletedMaintenanceController::class, 'dashboard']
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE FINANCIAL SUMMARY
    |--------------------------------------------------------------------------
    */

    Route::get(
        'financial-summary',
        [CompletedMaintenanceController::class, 'financialSummary']
    )->name('financial-summary');

    /*
    |--------------------------------------------------------------------------
    | RECENTLY COMPLETED MAINTENANCE
    |--------------------------------------------------------------------------
    */

    Route::get(
        'recent',
        [CompletedMaintenanceController::class, 'recentlyCompleted']
    )->name('recent');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE BETWEEN DATES
    |--------------------------------------------------------------------------
    */

    Route::get(
        'between',
        [CompletedMaintenanceController::class, 'completedBetween']
    )->name('between');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE BY TECHNICIAN
    |--------------------------------------------------------------------------
    */

    Route::get(
        'technician/{technicianId}',
        [CompletedMaintenanceController::class, 'byTechnician']
    )
        ->whereNumber('technicianId')
        ->name('by-technician');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE BY PROPERTY
    |--------------------------------------------------------------------------
    */

    Route::get(
        'property/{propertyId}',
        [CompletedMaintenanceController::class, 'byProperty']
    )
        ->whereNumber('propertyId')
        ->name('by-property');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE BY UNIT
    |--------------------------------------------------------------------------
    */

    Route::get(
        'unit/{unitId}',
        [CompletedMaintenanceController::class, 'byUnit']
    )
        ->whereNumber('unitId')
        ->name('by-unit');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE BY CATEGORY
    |--------------------------------------------------------------------------
    */

    Route::get(
        'category/{categoryId}',
        [CompletedMaintenanceController::class, 'byCategory']
    )
        ->whereNumber('categoryId')
        ->name('by-category');

    /*
    |--------------------------------------------------------------------------
    | COMPLETED MAINTENANCE LIST
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/',
        [CompletedMaintenanceController::class, 'index']
    )->name('index');

    /*
    |--------------------------------------------------------------------------
    | SHOW COMPLETED MAINTENANCE
    |--------------------------------------------------------------------------
    */

    Route::get(
        '{id}',
        [CompletedMaintenanceController::class, 'show']
    )
        ->whereNumber('id')
        ->name('show');

});


/*
|--------------------------------------------------------------------------
| MAINTENANCE ASSIGNMENT MANAGEMENT
|--------------------------------------------------------------------------
*/

Route::prefix('maintenance-assignments')
    ->name('maintenance-assignments.')
    ->controller(MaintenanceAssignmentController::class)
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE ASSIGNMENT STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            'statistics'
        )->name('statistics');

        /*
        |--------------------------------------------------------------------------
        | TECHNICIAN ASSIGNMENT STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'technician/{technicianId}/statistics',
            'technicianStatistics'
        )
            ->whereNumber('technicianId')
            ->name('technician-statistics');

        /*
        |--------------------------------------------------------------------------
        | RELATIONSHIP RETRIEVAL
        |--------------------------------------------------------------------------
        */

        Route::get(
            'maintenance-request/{maintenanceRequestId}',
            'byMaintenanceRequest'
        )
            ->whereNumber('maintenanceRequestId')
            ->name('by-maintenance-request');

        Route::get(
            'technician/{technicianId}',
            'byTechnician'
        )
            ->whereNumber('technicianId')
            ->name('by-technician');

        Route::get(
            'assigner/{assignerId}',
            'byAssigner'
        )
            ->whereNumber('assignerId')
            ->name('by-assigner');

        /*
        |--------------------------------------------------------------------------
        | STATUS RETRIEVAL
        |--------------------------------------------------------------------------
        */

        Route::get(
            'pending',
            'pending'
        )->name('pending');

        Route::get(
            'accepted',
            'accepted'
        )->name('accepted');

        Route::get(
            'rejected',
            'rejected'
        )->name('rejected');

        Route::get(
            'in-progress',
            'inProgress'
        )->name('in-progress');

        Route::get(
            'on-hold',
            'onHold'
        )->name('on-hold');

        Route::get(
            'completed',
            'completed'
        )->name('completed');

        Route::get(
            'cancelled',
            'cancelled'
        )->name('cancelled');

        Route::get(
            'overdue',
            'overdue'
        )->name('overdue');

        Route::get(
            'scheduled',
            'scheduled'
        )->name('scheduled');

        /*
        |--------------------------------------------------------------------------
        | FILTER BY STATUS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'status/{status}',
            'byStatus'
        )->name('by-status');

        /*
        |--------------------------------------------------------------------------
        | CREATE MAINTENANCE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            'store'
        )->name('store');

        /*
        |--------------------------------------------------------------------------
        | LIST MAINTENANCE ASSIGNMENTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            'index'
        )->name('index');

        /*
        |--------------------------------------------------------------------------
        | ACCEPT ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/accept',
            'accept'
        )
            ->whereNumber('id')
            ->name('accept');

        /*
        |--------------------------------------------------------------------------
        | REJECT ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/reject',
            'reject'
        )
            ->whereNumber('id')
            ->name('reject');

        /*
        |--------------------------------------------------------------------------
        | START ASSIGNMENT WORK
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/start',
            'start'
        )
            ->whereNumber('id')
            ->name('start');

        /*
        |--------------------------------------------------------------------------
        | HOLD ASSIGNMENT WORK
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/hold',
            'hold'
        )
            ->whereNumber('id')
            ->name('hold');

        /*
        |--------------------------------------------------------------------------
        | RESUME ASSIGNMENT WORK
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/resume',
            'resume'
        )
            ->whereNumber('id')
            ->name('resume');

        /*
        |--------------------------------------------------------------------------
        | RESCHEDULE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/reschedule',
            'reschedule'
        )
            ->whereNumber('id')
            ->name('reschedule');

        /*
        |--------------------------------------------------------------------------
        | COMPLETE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/complete',
            'complete'
        )
            ->whereNumber('id')
            ->name('complete');

        /*
        |--------------------------------------------------------------------------
        | CANCEL ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/cancel',
            'cancel'
        )
            ->whereNumber('id')
            ->name('cancel');

        /*
        |--------------------------------------------------------------------------
        | SHOW MAINTENANCE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::get(
            '{id}',
            'show'
        )
            ->whereNumber('id')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | UPDATE MAINTENANCE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::put(
            '{id}',
            'update'
        )
            ->whereNumber('id')
            ->name('update');

        Route::patch(
            '{id}',
            'update'
        )
            ->whereNumber('id')
            ->name('update.patch');

        /*
        |--------------------------------------------------------------------------
        | DELETE MAINTENANCE ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '{id}',
            'destroy'
        )
            ->whereNumber('id')
            ->name('destroy');
    });


/*
|--------------------------------------------------------------------------
| MAINTENANCE REPORTS & ANALYTICS
|--------------------------------------------------------------------------
*/

Route::prefix('maintenance/reports')
    ->name('maintenance.reports.')
    ->controller(MaintenanceReportController::class)
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE OVERVIEW
        |--------------------------------------------------------------------------
        */

        Route::get(
            'overview',
            'overview'
        )->name('overview');

        /*
        |--------------------------------------------------------------------------
        | GENERAL REPORT STATISTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            'statistics'
        )->name('statistics');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE REQUEST REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'requests',
            'requests'
        )->name('requests');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE ASSIGNMENT REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'assignments',
            'assignments'
        )->name('assignments');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE EXPENSE REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'expenses',
            'expenses'
        )->name('expenses');

        /*
        |--------------------------------------------------------------------------
        | TECHNICIAN PERFORMANCE REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'technicians',
            'technicians'
        )->name('technicians');

        /*
        |--------------------------------------------------------------------------
        | PROPERTY MAINTENANCE REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'properties',
            'properties'
        )->name('properties');

        /*
        |--------------------------------------------------------------------------
        | OVERDUE MAINTENANCE REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'overdue',
            'overdue'
        )->name('overdue');

        /*
        |--------------------------------------------------------------------------
        | MAINTENANCE ANALYTICS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'analytics',
            'analytics'
        )->name('analytics');

        /*
        |--------------------------------------------------------------------------
        | EXPORT MAINTENANCE REPORTS
        |--------------------------------------------------------------------------
        */

        Route::post(
            'export',
            'export'
        )->name('export');

    });




    /*
    |--------------------------------------------------------------------------
    | PLOTS
    |--------------------------------------------------------------------------
    */

    Route::prefix('plots')
        ->name('plots.')
        ->group(function () {

            Route::get(
                'search',
                [PlotController::class, 'search']
            )->name('search');

            Route::get(
                'statistics',
                [PlotController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'statistics/inventory',
                [PlotController::class, 'inventoryStatistics']
            )->name('statistics.inventory');

            Route::get(
                'statistics/sales',
                [PlotController::class, 'salesStatistics']
            )->name('statistics.sales');

            Route::get(
                'statistics/payments',
                [PlotController::class, 'paymentStatistics']
            )->name('statistics.payments');

            Route::get(
                'statistics/locations',
                [PlotController::class, 'locationStatistics']
            )->name('statistics.locations');

            /*
            |--------------------------------------------------------------------------
            | PLOT REPORTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'reports/inventory',
                [PlotController::class, 'inventoryReport']
            )->name('reports.inventory');

            Route::get(
                'reports/sales',
                [PlotController::class, 'salesReport']
            )->name('reports.sales');

            Route::get(
                'reports/payments',
                [PlotController::class, 'paymentReport']
            )->name('reports.payments');

            Route::get(
                'reports/outstanding',
                [PlotController::class, 'outstandingReport']
            )->name('reports.outstanding');

            Route::get(
                'reports/agents',
                [PlotController::class, 'agentReport']
            )->name('reports.agents');

            Route::get(
                'reports/locations',
                [PlotController::class, 'locationReport']
            )->name('reports.locations');

            /*
            |--------------------------------------------------------------------------
            | AVAILABLE PLOTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'available',
                [PlotController::class, 'available']
            )->name('available');

            /*
            |--------------------------------------------------------------------------
            | PLOTS BY LOCATION
            |--------------------------------------------------------------------------
            */

            Route::get(
                'county/{county}',
                [PlotController::class, 'byCounty']
            )
                ->whereNumber('county')
                ->name('by-county');

            Route::get(
                'city/{city}',
                [PlotController::class, 'byCity']
            )
                ->whereNumber('city')
                ->name('by-city');

            Route::get(
                'area/{area}',
                [PlotController::class, 'byArea']
            )
                ->whereNumber('area')
                ->name('by-area');

            /*
            |--------------------------------------------------------------------------
            | PLOT CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [PlotController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PlotController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | PLOT STATUS / ACTIONS
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{plot}/status',
                [PlotController::class, 'updateStatus']
            )
                ->whereNumber('plot')
                ->name('status.update');

            Route::patch(
                '{plot}/reserve',
                [PlotController::class, 'reserve']
            )
                ->whereNumber('plot')
                ->name('reserve');

            Route::patch(
                '{plot}/sell',
                [PlotController::class, 'sell']
            )
                ->whereNumber('plot')
                ->name('sell');

            /*
            |--------------------------------------------------------------------------
            | PLOT AVAILABILITY
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{plot}/availability',
                [PlotController::class, 'availability']
            )
                ->whereNumber('plot')
                ->name('availability');

            /*
            |--------------------------------------------------------------------------
            | PLOT RESTORE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{plot}/restore',
                [PlotController::class, 'restore']
            )
                ->whereNumber('plot')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | PLOT FORCE DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{plot}/force',
                [PlotController::class, 'forceDelete']
            )
                ->whereNumber('plot')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | PLOT SHOW
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{plot}',
                [PlotController::class, 'show']
            )
                ->whereNumber('plot')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | PLOT UPDATE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{plot}',
                [PlotController::class, 'update']
            )
                ->whereNumber('plot')
                ->name('update');

            Route::patch(
                '{plot}',
                [PlotController::class, 'update']
            )
                ->whereNumber('plot')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | PLOT DELETE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{plot}',
                [PlotController::class, 'destroy']
            )
                ->whereNumber('plot')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | PLOT SALES
    |--------------------------------------------------------------------------
    */

    Route::prefix('plot-sales')
        ->name('plot-sales.')
        ->group(function () {

            Route::get(
                'statistics',
                [PlotSalesController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [PlotSalesController::class, 'reports']
            )->name('reports');

            Route::get(
                'outstanding',
                [PlotSalesController::class, 'outstanding']
            )->name('outstanding');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALES BY STATUS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'status/{status}',
                [PlotSalesController::class, 'getByStatus']
            )
                ->where('status', '[A-Za-z_-]+')
                ->name('by-status');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALES BY PLOT
            |--------------------------------------------------------------------------
            */

            Route::get(
                'plot/{plotId}',
                [PlotSalesController::class, 'getByPlot']
            )
                ->whereNumber('plotId')
                ->name('by-plot');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALES BY BUYER
            |--------------------------------------------------------------------------
            */

            Route::get(
                'buyer/{buyerId}',
                [PlotSalesController::class, 'getByBuyer']
            )
                ->whereNumber('buyerId')
                ->name('by-buyer');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALE CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [PlotSalesController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PlotSalesController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALE APPROVAL
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{id}/approve',
                [PlotSalesController::class, 'approve']
            )
                ->whereNumber('id')
                ->name('approve');

            /*
            |--------------------------------------------------------------------------
            | PLOT SALE CANCELLATION
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{id}/cancel',
                [PlotSalesController::class, 'cancel']
            )
                ->whereNumber('id')
                ->name('cancel');

            /*
            |--------------------------------------------------------------------------
            | COMPLETE PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{id}/complete',
                [PlotSalesController::class, 'complete']
            )
                ->whereNumber('id')
                ->name('complete');

            /*
            |--------------------------------------------------------------------------
            | RESTORE PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/restore',
                [PlotSalesController::class, 'restore']
            )
                ->whereNumber('id')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | PERMANENTLY DELETE PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}/force',
                [PlotSalesController::class, 'forceDelete']
            )
                ->whereNumber('id')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{id}',
                [PlotSalesController::class, 'show']
            )
                ->whereNumber('id')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{id}',
                [PlotSalesController::class, 'update']
            )
                ->whereNumber('id')
                ->name('update');

            Route::patch(
                '{id}',
                [PlotSalesController::class, 'update']
            )
                ->whereNumber('id')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | DELETE PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}',
                [PlotSalesController::class, 'destroy']
            )
                ->whereNumber('id')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | PLOT PAYMENTS
    |--------------------------------------------------------------------------
    */

    Route::prefix('plot-payments')
        ->name('plot-payments.')
        ->group(function () {

            Route::get(
                'statistics',
                [PlotPaymentController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [PlotPaymentController::class, 'reports']
            )->name('reports');

            Route::get(
                'outstanding',
                [PlotPaymentController::class, 'outstanding']
            )->name('outstanding');

            Route::get(
                'search',
                [PlotPaymentController::class, 'search']
            )->name('search');

            /*
            |--------------------------------------------------------------------------
            | PAYMENTS BY STATUS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'status/{status}',
                [PlotPaymentController::class, 'getByStatus']
            )
                ->where('status', '[A-Za-z_-]+')
                ->name('by-status');

            /*
            |--------------------------------------------------------------------------
            | PAYMENTS BY PLOT SALE
            |--------------------------------------------------------------------------
            */

            Route::get(
                'sale/{plotSaleId}',
                [PlotPaymentController::class, 'getBySale']
            )
                ->whereNumber('plotSaleId')
                ->name('by-sale');

            /*
            |--------------------------------------------------------------------------
            | PLOT PAYMENT CRUD
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [PlotPaymentController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PlotPaymentController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | UPDATE PAYMENT STATUS
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/status',
                [PlotPaymentController::class, 'updateStatus']
            )
                ->whereNumber('id')
                ->name('update-status');

            Route::post(
                '{id}/confirm',
                [PlotPaymentController::class, 'confirm']
            )
                ->whereNumber('id')
                ->name('confirm');

            /*
            |--------------------------------------------------------------------------
            | RESTORE SOFT-DELETED PAYMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/restore',
                [PlotPaymentController::class, 'restore']
            )
                ->whereNumber('id')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | PERMANENTLY DELETE PAYMENT
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}/force',
                [PlotPaymentController::class, 'forceDelete']
            )
                ->whereNumber('id')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW PAYMENT DETAILS
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{id}',
                [PlotPaymentController::class, 'show']
            )
                ->whereNumber('id')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE PAYMENT
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{id}',
                [PlotPaymentController::class, 'update']
            )
                ->whereNumber('id')
                ->name('update');

            Route::patch(
                '{id}',
                [PlotPaymentController::class, 'update']
            )
                ->whereNumber('id')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | SOFT-DELETE PAYMENT
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}',
                [PlotPaymentController::class, 'destroy']
            )
                ->whereNumber('id')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | PROPERTY VISITS
    |--------------------------------------------------------------------------
    */

    Route::prefix('property-visits')
        ->name('property-visits.')
        ->group(function () {

            Route::get(
                '/',
                [PropertyVisitController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PropertyVisitController::class, 'store']
            )->name('store');

            Route::get(
                '{propertyVisit}',
                [PropertyVisitController::class, 'show']
            )->name('show');

            Route::put(
                '{propertyVisit}',
                [PropertyVisitController::class, 'update']
            )->name('update');

            Route::patch(
                '{propertyVisit}',
                [PropertyVisitController::class, 'update']
            )->name('patch');

            Route::delete(
                '{propertyVisit}',
                [PropertyVisitController::class, 'destroy']
            )->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | PROPERTY REVIEWS
    |--------------------------------------------------------------------------
    */

    Route::prefix('property-reviews')
        ->name('property-reviews.')
        ->group(function () {

            Route::get(
                '/',
                [PropertyReviewController::class, 'index']
            )->name('index');

            Route::get(
                '{propertyReview}',
                [PropertyReviewController::class, 'show']
            )->name('show');

            Route::put(
                '{propertyReview}',
                [PropertyReviewController::class, 'update']
            )->name('update');

            Route::patch(
                '{propertyReview}',
                [PropertyReviewController::class, 'update']
            )->name('patch');

            Route::delete(
                '{propertyReview}',
                [PropertyReviewController::class, 'destroy']
            )->name('destroy');

            Route::patch(
                '{propertyReview}/publish',
                [PropertyReviewController::class, 'publish']
            )->name('publish');

            Route::patch(
                '{propertyReview}/unpublish',
                [PropertyReviewController::class, 'unpublish']
            )->name('unpublish');

            Route::patch(
                '{propertyReview}/verify',
                [PropertyReviewController::class, 'verify']
            )->name('verify');

            Route::patch(
                '{propertyReview}/unverify',
                [PropertyReviewController::class, 'unverify']
            )->name('unverify');

            Route::patch(
                '{propertyReview}/toggle-publish',
                [PropertyReviewController::class, 'togglePublish']
            )->name('toggle-publish');

            Route::patch(
                '{propertyReview}/toggle-verification',
                [PropertyReviewController::class, 'toggleVerification']
            )->name('toggle-verification');

            Route::post(
                '{propertyReview}/like',
                [PropertyReviewController::class, 'like']
            )->name('like');

            Route::delete(
                '{propertyReview}/like',
                [PropertyReviewController::class, 'unlike']
            )->name('unlike');
        });


    /*
    |--------------------------------------------------------------------------
    | PROPERTY REVIEW SHORTCUTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        'reviews',
        [PropertyReviewController::class, 'propertyReviews']
    )->name('properties.reviews.index');

    Route::get(
        'reviews/my-review',
        [PropertyReviewController::class, 'myReview']
    )->name('properties.reviews.my-review');

    Route::get(
        'reviews/summary',
        [PropertyReviewController::class, 'summary']
    )->name('properties.reviews.summary');

    Route::post(
        'reviews',
        [PropertyReviewController::class, 'store']
    )->name('properties.reviews.store');


    /*
    |--------------------------------------------------------------------------
    | PROPERTY FAVORITES
    |--------------------------------------------------------------------------
    */

    Route::prefix('property-favorites')
        ->name('property-favorites.')
        ->group(function () {

            Route::get(
                'my',
                [PropertyFavoriteController::class, 'myFavorites']
            )->name('my');

            Route::get(
                'status/{propertyId}',
                [PropertyFavoriteController::class, 'status']
            )
                ->whereNumber('propertyId')
                ->name('status');

            Route::post(
                'toggle/{propertyId}',
                [PropertyFavoriteController::class, 'toggle']
            )
                ->whereNumber('propertyId')
                ->name('toggle');

            Route::get(
                '/',
                [PropertyFavoriteController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PropertyFavoriteController::class, 'store']
            )->name('store');

            Route::get(
                '{favorite}',
                [PropertyFavoriteController::class, 'show']
            )
                ->whereNumber('favorite')
                ->name('show');

            Route::put(
                '{favorite}',
                [PropertyFavoriteController::class, 'update']
            )
                ->whereNumber('favorite')
                ->name('update');

            Route::patch(
                '{favorite}',
                [PropertyFavoriteController::class, 'update']
            )
                ->whereNumber('favorite')
                ->name('patch');

            Route::delete(
                '{favorite}',
                [PropertyFavoriteController::class, 'destroy']
            )
                ->whereNumber('favorite')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | PROPERTY ANALYTICS
    |--------------------------------------------------------------------------
    */

    Route::prefix('property-analytics')
        ->name('property-analytics.')
        ->group(function () {

            Route::get(
                '/',
                [PropertyAnalyticsController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [PropertyAnalyticsController::class, 'store']
            )->name('store');

            Route::get(
                '{id}',
                [PropertyAnalyticsController::class, 'show']
            )
                ->whereNumber('id')
                ->name('show');

            Route::put(
                '{id}',
                [PropertyAnalyticsController::class, 'update']
            )
                ->whereNumber('id')
                ->name('update');

            Route::patch(
                '{id}',
                [PropertyAnalyticsController::class, 'update']
            )
                ->whereNumber('id')
                ->name('patch');

            Route::delete(
                '{id}',
                [PropertyAnalyticsController::class, 'destroy']
            )
                ->whereNumber('id')
                ->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | COUNTRIES
    |--------------------------------------------------------------------------
    */

    Route::prefix('countries')
        ->name('countries.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | COUNTRY STATISTICS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'statistics',
                [CountryController::class, 'statistics']
            )->name('statistics');

            /*
            |--------------------------------------------------------------------------
            | ACTIVE COUNTRIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'active',
                [CountryController::class, 'active']
            )->name('active');

            /*
            |--------------------------------------------------------------------------
            | INACTIVE COUNTRIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'inactive',
                [CountryController::class, 'inactive']
            )->name('inactive');

            /*
            |--------------------------------------------------------------------------
            | TRASHED COUNTRIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'trashed',
                [CountryController::class, 'trashed']
            )->name('trashed');

            Route::get(
                'trashed/{country}',
                [CountryController::class, 'showTrashed']
            )
                ->whereNumber('country')
                ->name('trashed.show');

            /*
            |--------------------------------------------------------------------------
            | COUNTRY CRUD - LIST AND CREATE
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [CountryController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [CountryController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | COUNTRY STATUS MANAGEMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{country}/activate',
                [CountryController::class, 'activate']
            )
                ->whereNumber('country')
                ->name('activate');

            Route::patch(
                '{country}/deactivate',
                [CountryController::class, 'deactivate']
            )
                ->whereNumber('country')
                ->name('deactivate');

            Route::patch(
                '{country}/toggle-status',
                [CountryController::class, 'toggleStatus']
            )
                ->whereNumber('country')
                ->name('toggle-status');

            /*
            |--------------------------------------------------------------------------
            | RESTORE COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{country}/restore',
                [CountryController::class, 'restore']
            )
                ->whereNumber('country')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | FORCE DELETE COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{country}/force-delete',
                [CountryController::class, 'forceDelete']
            )
                ->whereNumber('country')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{country}',
                [CountryController::class, 'show']
            )
                ->whereNumber('country')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{country}',
                [CountryController::class, 'update']
            )
                ->whereNumber('country')
                ->name('update');

            Route::patch(
                '{country}',
                [CountryController::class, 'update']
            )
                ->whereNumber('country')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | DELETE COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{country}',
                [CountryController::class, 'destroy']
            )
                ->whereNumber('country')
                ->name('destroy');
        });


        
    /*
    |--------------------------------------------------------------------------
    | COUNTIES
    |--------------------------------------------------------------------------
    */

    Route::prefix('counties')
        ->name('counties.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | COUNTY STATISTICS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'statistics',
                [CountyController::class, 'statistics']
            )->name('statistics');

            /*
            |--------------------------------------------------------------------------
            | ACTIVE COUNTIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'active',
                [CountyController::class, 'active']
            )->name('active');

            /*
            |--------------------------------------------------------------------------
            | INACTIVE COUNTIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'inactive',
                [CountyController::class, 'inactive']
            )->name('inactive');

            /*
            |--------------------------------------------------------------------------
            | COUNTY SEARCH
            |--------------------------------------------------------------------------
            */

            Route::get(
                'search',
                [CountyController::class, 'search']
            )->name('search');

            /*
            |--------------------------------------------------------------------------
            | COUNTIES BY COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::get(
                'country/{country}',
                [CountyController::class, 'byCountry']
            )
                ->whereNumber('country')
                ->name('by-country');

            /*
            |--------------------------------------------------------------------------
            | COUNTIES BY REGION
            |--------------------------------------------------------------------------
            */

            Route::get(
                'region/{region}',
                [CountyController::class, 'byRegion']
            )
                ->whereNumber('region')
                ->name('by-region');

            /*
            |--------------------------------------------------------------------------
            | TRASHED COUNTIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'trashed',
                [CountyController::class, 'trashed']
            )->name('trashed');

            Route::get(
                'trashed/{county}',
                [CountyController::class, 'showTrashed']
            )
                ->whereNumber('county')
                ->name('trashed.show');

            /*
            |--------------------------------------------------------------------------
            | COUNTY LIST AND CREATE
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [CountyController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [CountyController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | COUNTY STATUS MANAGEMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{county}/activate',
                [CountyController::class, 'activate']
            )
                ->whereNumber('county')
                ->name('activate');

            Route::patch(
                '{county}/deactivate',
                [CountyController::class, 'deactivate']
            )
                ->whereNumber('county')
                ->name('deactivate');

            Route::patch(
                '{county}/toggle-status',
                [CountyController::class, 'toggleStatus']
            )
                ->whereNumber('county')
                ->name('toggle-status');

            /*
            |--------------------------------------------------------------------------
            | RESTORE COUNTY
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{county}/restore',
                [CountyController::class, 'restore']
            )
                ->whereNumber('county')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | FORCE DELETE COUNTY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{county}/force-delete',
                [CountyController::class, 'forceDelete']
            )
                ->whereNumber('county')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW COUNTY
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{county}',
                [CountyController::class, 'show']
            )
                ->whereNumber('county')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE COUNTY
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{county}',
                [CountyController::class, 'update']
            )
                ->whereNumber('county')
                ->name('update');

            Route::patch(
                '{county}',
                [CountyController::class, 'update']
            )
                ->whereNumber('county')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | DELETE COUNTY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{county}',
                [CountyController::class, 'destroy']
            )
                ->whereNumber('county')
                ->name('destroy');
        });

        /*
          |--------------------------------------------------------------------------
          | REGIONS
          |--------------------------------------------------------------------------
        */

    Route::prefix('regions')
        ->name('regions.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | REGION STATISTICS AND REPORTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'statistics',
                [RegionController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [RegionController::class, 'reports']
            )->name('reports');

            /*
            |--------------------------------------------------------------------------
            | REGION STATUS LISTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'active',
                [RegionController::class, 'active']
            )->name('active');

            Route::get(
                'inactive',
                [RegionController::class, 'inactive']
            )->name('inactive');

            /*
            |--------------------------------------------------------------------------
            | REGION SEARCH
            |--------------------------------------------------------------------------
            */

            Route::get(
                'search',
                [RegionController::class, 'search']
            )->name('search');

            /*
            |--------------------------------------------------------------------------
            | REGIONS BY COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::get(
                'country/{countryId}',
                [RegionController::class, 'byCountry']
            )
                ->whereNumber('countryId')
                ->name('by-country');

            /*
            |--------------------------------------------------------------------------
            | TRASHED REGIONS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'trashed',
                [RegionController::class, 'trashed']
            )->name('trashed');

            Route::get(
                'trashed/{id}',
                [RegionController::class, 'showTrashed']
            )
                ->whereNumber('id')
                ->name('trashed.show');

            /*
            |--------------------------------------------------------------------------
            | REGION LIST AND CREATE
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [RegionController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [RegionController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | REGION STATUS MANAGEMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{region}/activate',
                [RegionController::class, 'activate']
            )
                ->whereNumber('region')
                ->name('activate');

            Route::patch(
                '{region}/deactivate',
                [RegionController::class, 'deactivate']
            )
                ->whereNumber('region')
                ->name('deactivate');

            Route::patch(
                '{region}/toggle-status',
                [RegionController::class, 'toggleStatus']
            )
                ->whereNumber('region')
                ->name('toggle-status');

            /*
            |--------------------------------------------------------------------------
            | RESTORE REGION
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{id}/restore',
                [RegionController::class, 'restore']
            )
                ->whereNumber('id')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | FORCE DELETE REGION
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}/force-delete',
                [RegionController::class, 'forceDelete']
            )
                ->whereNumber('id')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW REGION
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{region}',
                [RegionController::class, 'show']
            )
                ->whereNumber('region')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE REGION
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{region}',
                [RegionController::class, 'update']
            )
                ->whereNumber('region')
                ->name('update');

            Route::patch(
                '{region}',
                [RegionController::class, 'update']
            )
                ->whereNumber('region')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | DELETE REGION
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{region}',
                [RegionController::class, 'destroy']
            )
                ->whereNumber('region')
                ->name('destroy');
        });
        
    /*
    |--------------------------------------------------------------------------
    | CITIES
    |--------------------------------------------------------------------------
    */

    Route::prefix('cities')
        ->name('cities.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | CITY STATISTICS AND REPORTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'statistics',
                [CityController::class, 'statistics']
            )->name('statistics');

            Route::get(
                'reports',
                [CityController::class, 'reports']
            )->name('reports');

            /*
            |--------------------------------------------------------------------------
            | CITY STATUS LISTS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'active',
                [CityController::class, 'active']
            )->name('active');

            Route::get(
                'inactive',
                [CityController::class, 'inactive']
            )->name('inactive');

            /*
            |--------------------------------------------------------------------------
            | CITY LIST
            |--------------------------------------------------------------------------
            */

            Route::get(
                'all',
                [CityController::class, 'all']
            )->name('all');

            /*
            |--------------------------------------------------------------------------
            | CITY SEARCH
            |--------------------------------------------------------------------------
            */

            Route::get(
                'search',
                [CityController::class, 'index']
            )->name('search');

            /*
            |--------------------------------------------------------------------------
            | CITIES BY COUNTRY
            |--------------------------------------------------------------------------
            */

            Route::get(
                'country/{countryId}',
                [CityController::class, 'byCountry']
            )
                ->whereNumber('countryId')
                ->name('by-country');

            /*
            |--------------------------------------------------------------------------
            | CITIES BY REGION
            |--------------------------------------------------------------------------
            */

            Route::get(
                'region/{regionId}',
                [CityController::class, 'byRegion']
            )
                ->whereNumber('regionId')
                ->name('by-region');

            /*
            |--------------------------------------------------------------------------
            | CITIES BY COUNTY
            |--------------------------------------------------------------------------
            */

            Route::get(
                'county/{countyId}',
                [CityController::class, 'byCounty']
            )
                ->whereNumber('countyId')
                ->name('by-county');

            /*
            |--------------------------------------------------------------------------
            | CITY LOOKUP
            |--------------------------------------------------------------------------
            */

            Route::get(
                'slug/{slug}',
                [CityController::class, 'showBySlug']
            )->name('by-slug');

            Route::get(
                'code/{code}',
                [CityController::class, 'showByCode']
            )->name('by-code');

            /*
            |--------------------------------------------------------------------------
            | CITY EXISTENCE CHECKS
            |--------------------------------------------------------------------------
            */

            Route::get(
                'check-exists',
                [CityController::class, 'checkExists']
            )->name('check-exists');

            Route::get(
                'check-code',
                [CityController::class, 'checkCode']
            )->name('check-code');

            Route::get(
                'check-slug',
                [CityController::class, 'checkSlug']
            )->name('check-slug');

            /*
            |--------------------------------------------------------------------------
            | TRASHED CITIES
            |--------------------------------------------------------------------------
            */

            Route::get(
                'trashed',
                [CityController::class, 'trashed']
            )->name('trashed');

            Route::get(
                'trashed/{id}',
                [CityController::class, 'showTrashed']
            )
                ->whereNumber('id')
                ->name('trashed.show');

            /*
            |--------------------------------------------------------------------------
            | CITY LIST AND CREATE
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [CityController::class, 'index']
            )->name('index');

            Route::post(
                '/',
                [CityController::class, 'store']
            )->name('store');

            /*
            |--------------------------------------------------------------------------
            | CITY STATUS MANAGEMENT
            |--------------------------------------------------------------------------
            */

            Route::patch(
                '{id}/activate',
                [CityController::class, 'activate']
            )
                ->whereNumber('id')
                ->name('activate');

            Route::patch(
                '{id}/deactivate',
                [CityController::class, 'deactivate']
            )
                ->whereNumber('id')
                ->name('deactivate');

            Route::patch(
                '{id}/toggle-status',
                [CityController::class, 'toggleStatus']
            )
                ->whereNumber('id')
                ->name('toggle-status');

            /*
            |--------------------------------------------------------------------------
            | RESTORE CITY
            |--------------------------------------------------------------------------
            */

            Route::post(
                '{id}/restore',
                [CityController::class, 'restore']
            )
                ->whereNumber('id')
                ->name('restore');

            /*
            |--------------------------------------------------------------------------
            | FORCE DELETE CITY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}/force-delete',
                [CityController::class, 'forceDelete']
            )
                ->whereNumber('id')
                ->name('force-delete');

            /*
            |--------------------------------------------------------------------------
            | SHOW CITY
            |--------------------------------------------------------------------------
            */

            Route::get(
                '{id}',
                [CityController::class, 'show']
            )
                ->whereNumber('id')
                ->name('show');

            /*
            |--------------------------------------------------------------------------
            | UPDATE CITY
            |--------------------------------------------------------------------------
            */

            Route::put(
                '{id}',
                [CityController::class, 'update']
            )
                ->whereNumber('id')
                ->name('update');

            Route::patch(
                '{id}',
                [CityController::class, 'update']
            )
                ->whereNumber('id')
                ->name('patch');

            /*
            |--------------------------------------------------------------------------
            | DELETE CITY
            |--------------------------------------------------------------------------
            */

            Route::delete(
                '{id}',
                [CityController::class, 'destroy']
            )
                ->whereNumber('id')
                ->name('destroy');
        });


     Route::prefix('areas')
    ->name('areas.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | AREA STATISTICS AND REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'statistics',
            [AreaController::class, 'statistics']
        )->name('statistics');

        Route::get(
            'reports',
            [AreaController::class, 'reports']
        )->name('reports');

        Route::get(
            'reports/status-breakdown',
            [AreaController::class, 'statusBreakdown']
        )->name('reports.status-breakdown');

        Route::get(
            'reports/country-breakdown',
            [AreaController::class, 'countryBreakdown']
        )->name('reports.country-breakdown');

        Route::get(
            'reports/region-breakdown',
            [AreaController::class, 'regionBreakdown']
        )->name('reports.region-breakdown');

        Route::get(
            'reports/county-breakdown',
            [AreaController::class, 'countyBreakdown']
        )->name('reports.county-breakdown');

        Route::get(
            'reports/city-breakdown',
            [AreaController::class, 'cityBreakdown']
        )->name('reports.city-breakdown');

        /*
        |--------------------------------------------------------------------------
        | AREA COUNTS
        |--------------------------------------------------------------------------
        */

        Route::get(
            'count/total',
            [AreaController::class, 'totalCount']
        )->name('count.total');

        Route::get(
            'count/active',
            [AreaController::class, 'activeCount']
        )->name('count.active');

        Route::get(
            'count/inactive',
            [AreaController::class, 'inactiveCount']
        )->name('count.inactive');

        /*
        |--------------------------------------------------------------------------
        | AREA COUNTS BY LOCATION
        |--------------------------------------------------------------------------
        */

        Route::get(
            'count-by-country',
            [AreaController::class, 'countByCountry']
        )->name('count-by-country');

        Route::get(
            'count-by-region',
            [AreaController::class, 'countByRegion']
        )->name('count-by-region');

        Route::get(
            'count-by-county',
            [AreaController::class, 'countByCounty']
        )->name('count-by-county');

        Route::get(
            'count-by-city',
            [AreaController::class, 'countByCity']
        )->name('count-by-city');

        /*
        |--------------------------------------------------------------------------
        | AREAS WITH AND WITHOUT PROPERTIES
        |--------------------------------------------------------------------------
        */

        Route::get(
            'with-properties/count',
            [AreaController::class, 'withPropertiesCount']
        )->name('with-properties.count');

        Route::get(
            'without-properties/count',
            [AreaController::class, 'withoutPropertiesCount']
        )->name('without-properties.count');

        /*
        |--------------------------------------------------------------------------
        | AREA LIST
        |--------------------------------------------------------------------------
        */

        Route::get(
            'all',
            [AreaController::class, 'all']
        )->name('all');

        /*
        |--------------------------------------------------------------------------
        | AREA SEARCH
        |--------------------------------------------------------------------------
        */

        Route::get(
            'search',
            [AreaController::class, 'search']
        )->name('search');

        /*
        |--------------------------------------------------------------------------
        | AREAS BY COUNTRY
        |--------------------------------------------------------------------------
        */

        Route::get(
            'country/{countryId}',
            [AreaController::class, 'byCountry']
        )
            ->whereNumber('countryId')
            ->name('by-country');

        /*
        |--------------------------------------------------------------------------
        | AREAS BY REGION
        |--------------------------------------------------------------------------
        */

        Route::get(
            'region/{regionId}',
            [AreaController::class, 'byRegion']
        )
            ->whereNumber('regionId')
            ->name('by-region');

        /*
        |--------------------------------------------------------------------------
        | AREAS BY COUNTY
        |--------------------------------------------------------------------------
        */

        Route::get(
            'county/{countyId}',
            [AreaController::class, 'byCounty']
        )
            ->whereNumber('countyId')
            ->name('by-county');

        /*
        |--------------------------------------------------------------------------
        | AREAS BY CITY
        |--------------------------------------------------------------------------
        */

        Route::get(
            'city/{cityId}',
            [AreaController::class, 'byCity']
        )
            ->whereNumber('cityId')
            ->name('by-city');

        Route::get(
            'city/{cityId}/active',
            [AreaController::class, 'activeByCity']
        )
            ->whereNumber('cityId')
            ->name('city.active');

        /*
        |--------------------------------------------------------------------------
        | AREA LOOKUP
        |--------------------------------------------------------------------------
        */

        Route::get(
            'slug/{slug}',
            [AreaController::class, 'showBySlug']
        )->name('by-slug');

        /*
        |--------------------------------------------------------------------------
        | AREA LIST AND CREATE
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [AreaController::class, 'index']
        )->name('index');

        Route::post(
            '/',
            [AreaController::class, 'store']
        )->name('store');

        /*
        |--------------------------------------------------------------------------
        | AREA STATUS MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::patch(
            '{id}/activate',
            [AreaController::class, 'activate']
        )
            ->whereNumber('id')
            ->name('activate');

        Route::patch(
            '{id}/deactivate',
            [AreaController::class, 'deactivate']
        )
            ->whereNumber('id')
            ->name('deactivate');

        Route::patch(
            '{id}/status',
            [AreaController::class, 'updateStatus']
        )
            ->whereNumber('id')
            ->name('update-status');

        /*
        |--------------------------------------------------------------------------
        | SHOW AREA
        |--------------------------------------------------------------------------
        */

        Route::get(
            '{id}',
            [AreaController::class, 'show']
        )
            ->whereNumber('id')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | UPDATE AREA
        |--------------------------------------------------------------------------
        */

        Route::put(
            '{id}',
            [AreaController::class, 'update']
        )
            ->whereNumber('id')
            ->name('update');

        Route::patch(
            '{id}',
            [AreaController::class, 'update']
        )
            ->whereNumber('id')
            ->name('patch');

        /*
        |--------------------------------------------------------------------------
        | DELETE AREA
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '{id}',
            [AreaController::class, 'destroy']
        )
            ->whereNumber('id')
            ->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | MASTER DATA
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'amenities',
        AmenityController::class
    );

    Route::apiResource(
        'property-categories',
        PropertyCategoryController::class
    );

    Route::apiResource(
        'property-types',
        PropertyTypeController::class
    );

    Route::apiResource(
        'property-features',
        PropertyFeatureController::class
    );

    Route::apiResource(
        'units',
        UnitController::class
    );


    /*
    |--------------------------------------------------------------------------
    | ADMIN ROUTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super-admin|admin')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | USERS
            |--------------------------------------------------------------------------
            */

            Route::apiResource(
                'users',
                UserController::class
            );


            /*
            |--------------------------------------------------------------------------
            | RBAC
            |--------------------------------------------------------------------------
            */

            Route::prefix('rbac')
                ->name('rbac.')
                ->group(function () {

                    /*
                    |--------------------------------------------------------------------------
                    | ROLES
                    |--------------------------------------------------------------------------
                    */

                    Route::apiResource(
                        'roles',
                        RoleController::class
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | ROLE PERMISSIONS
                    |--------------------------------------------------------------------------
                    */

                    Route::get(
                        'roles/{role}/permissions',
                        [RoleController::class, 'getPermissions']
                    )->name('roles.permissions');

                    Route::post(
                        'roles/{role}/permissions',
                        [RoleController::class, 'assignPermissions']
                    )->name('roles.assign-permissions');

                    /*
                    |--------------------------------------------------------------------------
                    | PERMISSIONS
                    |--------------------------------------------------------------------------
                    */

                    Route::apiResource(
                        'permissions',
                        PermissionController::class
                    );
                });
        });
});
