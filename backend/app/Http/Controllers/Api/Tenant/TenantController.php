<?php

namespace App\Http\Controllers\Api\Tenant;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CreateTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class TenantController extends Controller
{
    public function __construct(
        protected TenantService $tenantService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | AVAILABLE TENANT USERS
    |--------------------------------------------------------------------------
    */

    public function tenantUsers(Request $request): JsonResponse
    {
        try {
            $search = $request->input('search');

            $limit = max(
                1,
                min((int) $request->input('limit', 100), 500)
            );

            $users = $this->tenantService->getAvailableTenantUsers(
                $search,
                $limit
            );

            $data = $users->map(static function ($user): array {
                $name = trim(implode(' ', array_filter([
                    $user->first_name,
                    $user->last_name,
                ])));

                return [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'name' => $name !== '' ? $name : ($user->name ?? null),
                    'email' => $user->email,
                    'phone' => $user->phone,
                ];
            })->values();

            return ApiResponse::collection(
                $data,
                'Available tenant users fetched successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to fetch available tenant users.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ALL TENANT ROLE USERS
    |--------------------------------------------------------------------------
    */

    public function allTenantUsers(): JsonResponse
    {
        try {
            $users = User::query()
                ->role('tenant')
                ->with([
                    'tenant:id,user_id,tenant_number,status',
                ])
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get([
                    'id',
                    'first_name',
                    'last_name',
                    'name',
                    'email',
                    'phone',
                ]);

            $data = $users->map(static function ($user): array {
                $name = trim(implode(' ', array_filter([
                    $user->first_name,
                    $user->last_name,
                ])));

                return [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'name' => $name !== '' ? $name : ($user->name ?? null),
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'has_tenant_profile' => $user->tenant !== null,
                    'tenant' => $user->tenant ? [
                        'id' => $user->tenant->id,
                        'tenant_number' => $user->tenant->tenant_number,
                        'status' => $user->tenant->status,
                    ] : null,
                ];
            })->values();

            return ApiResponse::collection(
                $data,
                'All tenant-role users fetched successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to fetch tenant-role users.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AVAILABLE USERS ALIAS
    |--------------------------------------------------------------------------
    */

    public function availableUsers(Request $request): JsonResponse
    {
        return $this->tenantUsers($request);
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    | GET /api/tenants
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'user_id' => $request->input('user_id'),
                'status' => $request->input('status'),

                'is_active' => $request->has('is_active')
                    ? $request->input('is_active')
                    : null,

                'has_active_tenancy' => $request->has('has_active_tenancy')
                    ? $request->input('has_active_tenancy')
                    : null,

                'is_verified' => $request->has('is_verified')
                    ? $request->input('is_verified')
                    : null,

                'gender' => $request->input('gender'),
                'nationality' => $request->input('nationality'),

                'country' => $request->input('country'),
                'region' => $request->input('region'),
                'county' => $request->input('county'),
                'city' => $request->input('city'),
                'area' => $request->input('area'),
                'postal_code' => $request->input('postal_code'),

                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),

                'sort_by' => $request->input('sort_by', 'created_at'),
                'sort_direction' => $request->input('sort_direction', 'desc'),

                'per_page' => $request->input('per_page', 15),
            ];

            $filters = array_filter(
                $filters,
                static fn ($value): bool =>
                    $value !== null && $value !== ''
            );

            /*
            |--------------------------------------------------------------------------
            | Fetch paginated tenants
            |--------------------------------------------------------------------------
            */

            $tenants = $this->tenantService->paginate($filters);

            /*
             * Ensure the service returns a LengthAwarePaginator.
             */

            if (!$tenants instanceof LengthAwarePaginator) {
                throw new RuntimeException(
                    'TenantService::paginate() must return a LengthAwarePaginator.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Load relationships
            |--------------------------------------------------------------------------
            */

            $tenants->loadMissing([
                'user',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Transform resources
            |--------------------------------------------------------------------------
            */

            $tenantResources = TenantResource::collection($tenants);

            /*
            |--------------------------------------------------------------------------
            | Return paginated response
            |--------------------------------------------------------------------------
            |
            | IMPORTANT:
            | Pass the paginator as argument one.
            | Pass the resource collection as argument three only if
            | your ApiResponse::paginated() supports that signature.
            |
            */

            return ApiResponse::paginated(
                $tenants,
                'Tenants fetched successfully.',
                $tenantResources
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to fetch tenants.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(CreateTenantRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if (
                !isset($data['user_id']) ||
                !filled($data['user_id'])
            ) {
                return ApiResponse::validation([
                    'user_id' => [
                        'An existing user with the tenant role must be selected.',
                    ],
                ]);
            }

            $this->tenantService->getAvailableTenantUser(
                $data['user_id']
            );

            $tenant = $this->tenantService->create(
                $data,
                $request->file('photo'),
                $request->file('id_front'),
                $request->file('id_back')
            );

            $tenant->loadMissing(['user']);

            return ApiResponse::created(
                new TenantResource($tenant),
                'Tenant profile created successfully from the existing tenant user account.'
            );

        } catch (RuntimeException $e) {
            return ApiResponse::validation([
                'user_id' => [$e->getMessage()],
            ]);

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to create tenant profile.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */

    public function show(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->find($tenant->id);

            $tenant->loadMissing(['user']);

            return ApiResponse::success(
                new TenantResource($tenant),
                'Tenant fetched successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to fetch tenant.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateTenantRequest $request,
        Tenant $tenant
    ): JsonResponse {
        try {
            $updatedTenant = $this->tenantService->update(
                $tenant,
                $request->validated(),
                $request->file('photo'),
                $request->file('id_front'),
                $request->file('id_back')
            );

            $updatedTenant->loadMissing(['user']);

            return ApiResponse::updated(
                new TenantResource($updatedTenant),
                'Tenant profile updated successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to update tenant profile.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy(Tenant $tenant): JsonResponse
    {
        try {
            $deleted = $this->tenantService->delete($tenant);

            if (!$deleted) {
                return ApiResponse::serverError(
                    'Failed to delete tenant profile.'
                );
            }

            return ApiResponse::deleted(
                null,
                'Tenant profile deleted successfully. The user account remains unchanged.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to delete tenant profile.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH
    |--------------------------------------------------------------------------
    */

    public function search(Request $request): JsonResponse
    {
        try {
            $search = trim((string) $request->input('search', ''));

            if ($search === '') {
                return ApiResponse::validation([
                    'search' => ['Search term is required.'],
                ]);
            }

            $limit = max(
                1,
                min((int) $request->input('limit', 20), 100)
            );

            $tenants = $this->tenantService->search($search, $limit);

            $tenants->loadMissing(['user']);

            return ApiResponse::collection(
                TenantResource::collection($tenants),
                'Tenant search completed successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to search tenants.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVE
    |--------------------------------------------------------------------------
    */

    public function active(): JsonResponse
    {
        return $this->collectionResponse(
            fn () => $this->tenantService->getActive(),
            'Active tenants fetched successfully.',
            'Failed to fetch active tenants.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PENDING
    |--------------------------------------------------------------------------
    */

    public function pending(): JsonResponse
    {
        return $this->collectionResponse(
            fn () => $this->tenantService->getPending(),
            'Pending tenants fetched successfully.',
            'Failed to fetch pending tenants.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INACTIVE
    |--------------------------------------------------------------------------
    */

    public function inactive(): JsonResponse
    {
        return $this->collectionResponse(
            fn () => $this->tenantService->getInactive(),
            'Inactive tenants fetched successfully.',
            'Failed to fetch inactive tenants.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BLACKLISTED
    |--------------------------------------------------------------------------
    */

    public function blacklisted(): JsonResponse
    {
        return $this->collectionResponse(
            fn () => $this->tenantService->getBlacklisted(),
            'Blacklisted tenants fetched successfully.',
            'Failed to fetch blacklisted tenants.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVATE
    |--------------------------------------------------------------------------
    */

    public function activate(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->activate($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant activated successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to activate tenant.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DEACTIVATE
    |--------------------------------------------------------------------------
    */

    public function deactivate(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->deactivate($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant deactivated successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to deactivate tenant.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | BLACKLIST
    |--------------------------------------------------------------------------
    */

    public function blacklist(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->blacklist($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant blacklisted successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to blacklist tenant.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SET PENDING
    |--------------------------------------------------------------------------
    */

    public function pendingStatus(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->setPending($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant status changed to pending.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to update tenant status.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY
    |--------------------------------------------------------------------------
    */

    public function verify(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->verify($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant verified successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to verify tenant.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UNVERIFY
    |--------------------------------------------------------------------------
    */

    public function unverify(Tenant $tenant): JsonResponse
    {
        try {
            $tenant = $this->tenantService->unverify($tenant);

            return $this->resourceResponse(
                $tenant,
                'Tenant verification removed successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to remove tenant verification.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STATISTICS
    |--------------------------------------------------------------------------
    */

    public function statistics(): JsonResponse
    {
        try {
            return ApiResponse::success(
                $this->tenantService->statistics(),
                'Tenant statistics fetched successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to fetch tenant statistics.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */

    public function reports(Request $request): JsonResponse
    {
        try {
            $filters = array_filter([
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ], static fn ($value): bool =>
                $value !== null && $value !== ''
            );

            return ApiResponse::success(
                $this->tenantService->reports($filters),
                'Tenant reports fetched successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to generate tenant reports.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESTORE
    |--------------------------------------------------------------------------
    */

    public function restore(int $id): JsonResponse
    {
        try {
            $tenant = $this->tenantService->restore($id);

            return $this->resourceResponse(
                $tenant,
                'Tenant profile restored successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to restore tenant profile.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORCE DELETE
    |--------------------------------------------------------------------------
    */

    public function forceDelete(int $id): JsonResponse
    {
        try {
            $deleted = $this->tenantService->forceDelete($id);

            if (!$deleted) {
                return ApiResponse::notFound(
                    'Tenant profile not found.'
                );
            }

            return ApiResponse::deleted(
                null,
                'Tenant profile permanently deleted successfully. The user account remains untouched.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to permanently delete tenant profile.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD PHOTO
    |--------------------------------------------------------------------------
    */

    public function uploadPhoto(
        Request $request,
        Tenant $tenant
    ): JsonResponse {
        try {
            $request->validate([
                'photo' => [
                    'required',
                    'file',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],
            ]);

            $tenant = $this->tenantService->uploadPhoto(
                $tenant,
                $request->file('photo')
            );

            return $this->resourceResponse(
                $tenant,
                'Tenant photo uploaded successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to upload tenant photo.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD FRONT ID
    |--------------------------------------------------------------------------
    */

    public function uploadIdFront(
        Request $request,
        Tenant $tenant
    ): JsonResponse {
        try {
            $request->validate([
                'id_front' => [
                    'required',
                    'file',
                    'mimes:jpg,jpeg,png,webp,pdf',
                    'max:5120',
                ],
            ]);

            $tenant = $this->tenantService->uploadIdFront(
                $tenant,
                $request->file('id_front')
            );

            return $this->resourceResponse(
                $tenant,
                'Tenant ID front uploaded successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to upload tenant ID front.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD BACK ID
    |--------------------------------------------------------------------------
    */

    public function uploadIdBack(
        Request $request,
        Tenant $tenant
    ): JsonResponse {
        try {
            $request->validate([
                'id_back' => [
                    'required',
                    'file',
                    'mimes:jpg,jpeg,png,webp,pdf',
                    'max:5120',
                ],
            ]);

            $tenant = $this->tenantService->uploadIdBack(
                $tenant,
                $request->file('id_back')
            );

            return $this->resourceResponse(
                $tenant,
                'Tenant ID back uploaded successfully.'
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                'Failed to upload tenant ID back.',
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PRIVATE RESPONSE HELPERS
    |--------------------------------------------------------------------------
    */

    protected function resourceResponse(
        Tenant $tenant,
        string $message
    ): JsonResponse {
        $tenant->loadMissing(['user']);

        return ApiResponse::updated(
            new TenantResource($tenant),
            $message
        );
    }

    protected function collectionResponse(
        callable $callback,
        string $successMessage,
        string $errorMessage
    ): JsonResponse {
        try {
            $tenants = $callback();

            $tenants->loadMissing(['user']);

            return ApiResponse::collection(
                TenantResource::collection($tenants),
                $successMessage
            );

        } catch (Throwable $e) {
            return ApiResponse::serverError(
                $errorMessage,
                $this->exceptionErrors($e)
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EXCEPTION ERRORS
    |--------------------------------------------------------------------------
    */

    protected function exceptionErrors(
        Throwable $exception
    ): ?array {
        if (
            !app()->environment('local') &&
            !config('app.debug')
        ) {
            return null;
        }

        return [
            'error' => $exception->getMessage(),
            'exception' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ];
    }
}
