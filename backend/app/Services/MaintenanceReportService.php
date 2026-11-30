<?php

namespace App\Services;

use App\Repositories\Interfaces\MaintenanceReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MaintenanceReportService
{
    protected MaintenanceReportRepositoryInterface $repository;

    protected MaintenanceReportAnalyticsService $analyticsService;

    protected array $supportedReportTypes = [
        'overview',
        'statistics',
        'requests',
        'assignments',
        'expenses',
        'technicians',
        'properties',
        'overdue',
        'analytics',
    ];

    public function __construct(
        MaintenanceReportRepositoryInterface $repository,
        MaintenanceReportAnalyticsService $analyticsService
    ) {
        $this->repository = $repository;
        $this->analyticsService = $analyticsService;
    }

    /*
    |--------------------------------------------------------------------------
    | Overview Report
    |--------------------------------------------------------------------------
    */

    public function getOverviewReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->normalizeArray(
                $this->repository->getOverviewData($filters)
            );

            return [
                'report' => $this->reportMetadata(
                    'Maintenance Overview Report',
                    'overview'
                ),

                'summary' => $result['summary'] ?? [],
                'assignments' => $result['assignments'] ?? [],
                'emergencies' => $result['emergencies'] ?? [],
                'financial' => $result['financial'] ?? [],
                'priority_distribution' => $result['priority_distribution'] ?? [],
                'status_distribution' => $result['status_distribution'] ?? [],
                'categories' => $result['categories'] ?? [],
                'recent_requests' => $result['recent_requests'] ?? [],
                'top_properties' => $result['top_properties'] ?? [],
                'monthly_trends' => $result['monthly_trends'] ?? [],
                'filters' => $this->formatFilters($filters),
            ];
        } catch (Throwable $exception) {
            $this->logFailure('overview', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Maintenance Statistics
    |--------------------------------------------------------------------------
    |
    | Uses the repository's dedicated statistics method.
    | This is separate from the full overview report.
    |
    */

    public function getStatisticsReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->statistics($filters);

            return [
                'report' => $this->reportMetadata(
                    'Maintenance Statistics Report',
                    'statistics'
                ),

                'statistics' => $this->normalizeArray($result),

                'filters' => $this->formatFilters($filters),
            ];
        } catch (Throwable $exception) {
            $this->logFailure('statistics', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Maintenance Requests Report
    |--------------------------------------------------------------------------
    */

    public function getRequestsReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->getRequestsReport($filters);

            return $this->buildReportResponse(
                reportType: 'requests',
                title: 'Maintenance Requests Report',
                result: $result,
                filters: $filters
            );
        } catch (Throwable $exception) {
            $this->logFailure('requests', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Assignments Report
    |--------------------------------------------------------------------------
    */

    public function getAssignmentsReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->getAssignmentsReport($filters);

            return $this->buildReportResponse(
                reportType: 'assignments',
                title: 'Maintenance Assignments Report',
                result: $result,
                filters: $filters
            );
        } catch (Throwable $exception) {
            $this->logFailure('assignments', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Expenses Report
    |--------------------------------------------------------------------------
    */

    public function getExpensesReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->getExpensesReport($filters);

            $response = $this->buildReportResponse(
                reportType: 'expenses',
                title: 'Maintenance Expenses Report',
                result: $result,
                filters: $filters
            );

            /*
             * Keep the repository's financial summary.
             * Do not fabricate financial values when it is absent.
             */
            $response['financial'] = $response['financial'] ?: [];

            return $response;
        } catch (Throwable $exception) {
            $this->logFailure('expenses', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Technician Performance Report
    |--------------------------------------------------------------------------
    */

    public function getTechniciansReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->getTechniciansReport($filters);

            return $this->buildReportResponse(
                reportType: 'technicians',
                title: 'Technician Performance Report',
                result: $result,
                filters: $filters
            );
        } catch (Throwable $exception) {
            $this->logFailure('technicians', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Property Maintenance Report
    |--------------------------------------------------------------------------
    */

    public function getPropertiesReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $result = $this->repository->getPropertiesReport($filters);

            return $this->buildReportResponse(
                reportType: 'properties',
                title: 'Property Maintenance Report',
                result: $result,
                filters: $filters
            );
        } catch (Throwable $exception) {
            $this->logFailure('properties', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Overdue Maintenance Report
    |--------------------------------------------------------------------------
    */

    public function getOverdueReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $overdueFilters = array_merge($filters, [
                'is_overdue' => true,
            ]);

            $result = $this->repository->getOverdueReport($overdueFilters);

            return $this->buildReportResponse(
                reportType: 'overdue',
                title: 'Overdue Maintenance Report',
                result: $result,
                filters: $overdueFilters
            );
        } catch (Throwable $exception) {
            $this->logFailure('overdue', $filters, $exception);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Analytics Report
    |--------------------------------------------------------------------------
    */

    public function getAnalyticsReport(array $filters = []): array
    {
        $this->validateFilters($filters);

        try {
            $analytics = $this->analyticsService->getAnalytics($filters);

            return [
                'report' => $this->reportMetadata(
                    'Maintenance Analytics Report',
                    'analytics'
                ),

                'summary' => $analytics['summary'] ?? [],
                'request_trends' => $analytics['request_trends'] ?? [],
                'status_distribution' => $analytics['status_distribution'] ?? [],
                'priority_distribution' => $analytics['priority_distribution'] ?? [],
                'category_breakdown' => $analytics['category_breakdown'] ?? [],
                'emergency_analytics' => $analytics['emergency_analytics'] ?? [],
                'cost_trends' => $analytics['cost_trends'] ?? [],
                'financial_summary' => $analytics['financial_summary'] ?? [],
                'assignment_analytics' => $analytics['assignment_analytics'] ?? [],
                'resolution_analytics' => $analytics['resolution_analytics'] ?? [],
                'filters' => $analytics['filters'] ?? $this->formatFilters($filters),
            ];
        } catch (Throwable $exception) {
            $this->logFailure('analytics', $filters, $exception);

            throw $exception;
        }
    }

    public function getAnalytics(array $filters = []): array
    {
        return $this->getAnalyticsReport($filters);
    }

    /*
    |--------------------------------------------------------------------------
    | Generic Report Response
    |--------------------------------------------------------------------------
    */

    protected function buildReportResponse(
        string $reportType,
        string $title,
        mixed $result,
        array $filters = []
    ): array {
        $pagination = null;
        $summary = [];
        $financial = [];
        $meta = [];

        if (is_array($result) && $this->isStructuredResult($result)) {
            $summary = $result['summary'] ?? [];
            $financial = $result['financial'] ?? [];
            $meta = $result['meta'] ?? [];
            $pagination = $result['pagination'] ?? null;

            $result = $result['data']
                ?? $result['records']
                ?? $result['items']
                ?? [];
        }

        if ($result instanceof LengthAwarePaginator) {
            $pagination = [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem(),
                'has_more_pages' => $result->hasMorePages(),
            ];

            $result = $result->getCollection();
        } elseif ($result instanceof Paginator) {
            $pagination = [
                'current_page' => $result->currentPage(),
                'per_page' => $result->perPage(),
                'has_more_pages' => $result->hasMorePages(),
            ];

            $result = $result->getCollection();
        }

        $data = $this->normalizeArray($result);

        return [
            'report' => $this->reportMetadata($title, $reportType),
            'summary' => $this->normalizeArray($summary),
            'financial' => $this->normalizeArray($financial),
            'data' => $data,
            'filters' => $this->formatFilters($filters),
            'pagination' => $pagination,
            'meta' => $this->normalizeArray($meta),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Report Metadata
    |--------------------------------------------------------------------------
    */

    protected function reportMetadata(
        string $title,
        string $type
    ): array {
        return [
            'title' => $title,
            'type' => $type,
            'generated_at' => now()->toIso8601String(),
            'generated_by' => Auth::id(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Data Normalization
    |--------------------------------------------------------------------------
    */

    protected function normalizeArray(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if ($value instanceof JsonResource) {
            return $this->normalizeArray($value->resolve());
        }

        if ($value instanceof LengthAwarePaginator) {
            return $this->normalizeArray($value->getCollection());
        }

        if ($value instanceof Paginator) {
            return $this->normalizeArray($value->getCollection());
        }

        if ($value instanceof Collection) {
            return $value
                ->map(fn ($item) => $this->normalizeItem($item))
                ->values()
                ->all();
        }

        if ($value instanceof Model) {
            return $value->toArray();
        }

        if ($value instanceof \Illuminate\Contracts\Support\Arrayable) {
            return $this->normalizeArray($value->toArray());
        }

        if (is_object($value)) {
            return $this->normalizeArray((array) $value);
        }

        if (is_array($value)) {
            return array_map(
                fn ($item) => $this->normalizeItem($item),
                $value
            );
        }

        return ['value' => $value];
    }

    protected function normalizeItem(mixed $item): mixed
    {
        if ($item instanceof JsonResource) {
            return $item->resolve();
        }

        if ($item instanceof Model) {
            return $item->toArray();
        }

        if ($item instanceof \Illuminate\Contracts\Support\Arrayable) {
            return $item->toArray();
        }

        if ($item instanceof Collection) {
            return $item
                ->map(fn ($value) => $this->normalizeItem($value))
                ->values()
                ->all();
        }

        if (is_object($item)) {
            return (array) $item;
        }

        if (is_array($item)) {
            return array_map(
                fn ($value) => $this->normalizeItem($value),
                $item
            );
        }

        return $item;
    }

    protected function isStructuredResult(array $result): bool
    {
        return array_key_exists('data', $result)
            || array_key_exists('records', $result)
            || array_key_exists('items', $result)
            || array_key_exists('summary', $result)
            || array_key_exists('financial', $result)
            || array_key_exists('pagination', $result);
    }

    /*
    |--------------------------------------------------------------------------
    | Filter Handling
    |--------------------------------------------------------------------------
    */

    protected function validateFilters(array $filters): void
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($dateFrom && $dateTo) {
            try {
                $from = \Illuminate\Support\Carbon::parse($dateFrom);
                $to = \Illuminate\Support\Carbon::parse($dateTo);
            } catch (Throwable) {
                throw ValidationException::withMessages([
                    'date_from' => [
                        'The supplied report date range is invalid.',
                    ],
                ]);
            }

            if ($from->greaterThan($to)) {
                throw ValidationException::withMessages([
                    'date_from' => [
                        'The start date must be before or equal to the end date.',
                    ],
                ]);
            }
        }

        if (
            isset($filters['min_cost'], $filters['max_cost'])
            && (float) $filters['min_cost'] > (float) $filters['max_cost']
        ) {
            throw ValidationException::withMessages([
                'min_cost' => [
                    'The minimum cost cannot be greater than the maximum cost.',
                ],
            ]);
        }

        if (
            isset($filters['page'])
            && (int) $filters['page'] < 1
        ) {
            throw ValidationException::withMessages([
                'page' => [
                    'The page must be at least 1.',
                ],
            ]);
        }

        if (
            isset($filters['per_page'])
            && (
                (int) $filters['per_page'] < 1
                || (int) $filters['per_page'] > 100
            )
        ) {
            throw ValidationException::withMessages([
                'per_page' => [
                    'The per-page value must be between 1 and 100.',
                ],
            ]);
        }
    }

    protected function formatFilters(array $filters): array
    {
        $allowedFilters = [
            'search',
            'date_from',
            'date_to',
            'property_id',
            'apartment_id',
            'unit_id',
            'tenant_id',
            'technician_id',
            'category_id',
            'status',
            'priority',
            'is_emergency',
            'is_overdue',
            'min_cost',
            'max_cost',
            'sort_by',
            'sort_direction',
            'direction',
            'page',
            'per_page',
        ];

        return collect($filters)
            ->only($allowedFilters)
            ->toArray();
    }

    /*
    |--------------------------------------------------------------------------
    | Report Metadata
    |--------------------------------------------------------------------------
    */

    public function getSupportedReportTypes(): array
    {
        return $this->supportedReportTypes;
    }

    public function supportsReportType(string $reportType): bool
    {
        return in_array(
            Str::lower($reportType),
            $this->supportedReportTypes,
            true
        );
    }

    public function getReportMetadata(): array
    {
        return [
            'module' => 'maintenance',
            'title' => 'Maintenance Reports & Analytics',

            'reports' => [
                [
                    'type' => 'overview',
                    'title' => 'Maintenance Overview',
                    'description' => 'Summary of maintenance operations and performance.',
                ],
                [
                    'type' => 'statistics',
                    'title' => 'Maintenance Statistics',
                    'description' => 'Key maintenance performance indicators.',
                ],
                [
                    'type' => 'requests',
                    'title' => 'Maintenance Requests',
                    'description' => 'Report of maintenance requests and their statuses.',
                ],
                [
                    'type' => 'assignments',
                    'title' => 'Maintenance Assignments',
                    'description' => 'Report of technician assignments and progress.',
                ],
                [
                    'type' => 'expenses',
                    'title' => 'Maintenance Expenses',
                    'description' => 'Report of maintenance expenditure and payments.',
                ],
                [
                    'type' => 'technicians',
                    'title' => 'Technician Performance',
                    'description' => 'Technician workload and assignment performance.',
                ],
                [
                    'type' => 'properties',
                    'title' => 'Property Maintenance',
                    'description' => 'Maintenance activity grouped by property.',
                ],
                [
                    'type' => 'overdue',
                    'title' => 'Overdue Maintenance',
                    'description' => 'Maintenance work that has passed its due date.',
                ],
                [
                    'type' => 'analytics',
                    'title' => 'Maintenance Analytics',
                    'description' => 'Maintenance trends, distributions and performance metrics.',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    */

    protected function logFailure(
        string $reportType,
        array $filters,
        Throwable $exception
    ): void {
        Log::error('Maintenance report generation failed.', [
            'report_type' => $reportType,
            'user_id' => Auth::id(),
            'filters' => $filters,
            'exception' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);
    }
}
