<?php

namespace App\Repositories\Eloquent;

use App\Models\MaintenanceAssignment;
use App\Models\MaintenanceRequest;
use App\Repositories\Interfaces\MaintenanceReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MaintenanceReportRepository implements MaintenanceReportRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | CONSTANTS
    |--------------------------------------------------------------------------
    */

    protected array $activeStatuses = [
        'assigned',
        'in_progress',
        'on_hold',
    ];

    protected array $completedStatuses = [
        'completed',
    ];

    protected array $requestStatuses = [
        'pending',
        'approved',
        'rejected',
        'assigned',
        'in_progress',
        'on_hold',
        'completed',
        'cancelled',
    ];

    /*
    |--------------------------------------------------------------------------
    | BASE QUERIES
    |--------------------------------------------------------------------------
    */

    /**
     * Base maintenance request query.
     */
    protected function requestQuery(array $filters = []): Builder
    {
        $query = MaintenanceRequest::query();

        return $this->applyRequestFilters($query, $filters);
    }

    /**
     * Base maintenance expense query.
     */
    protected function expenseQuery(array $filters = [])
    {
        $query = DB::table('maintenance_expenses');

        return $this->applyExpenseFilters($query, $filters);
    }

    /**
     * Base maintenance assignment query.
     */
    protected function assignmentQuery(array $filters = []): Builder
    {
        $query = MaintenanceAssignment::query();

        return $this->applyAssignmentFilters($query, $filters);
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED REQUEST FILTERS
    |--------------------------------------------------------------------------
    */

    /**
     * Apply filters to maintenance requests.
     */
    protected function applyRequestFilters(
        Builder $query,
        array $filters = []
    ): Builder {
        return $query
            ->when(
                $filters['property_id'] ?? null,
                fn ($q, $id) => $q->where('property_id', $id)
            )
            ->when(
                $filters['apartment_id'] ?? null,
                fn ($q, $id) => $q->where('apartment_id', $id)
            )
            ->when(
                $filters['unit_id'] ?? null,
                fn ($q, $id) => $q->where('unit_id', $id)
            )
            ->when(
                $filters['tenant_id'] ?? null,
                fn ($q, $id) => $q->where('tenant_id', $id)
            )
            ->when(
                $filters['category_id'] ?? null,
                fn ($q, $id) => $q->where('category_id', $id)
            )
            ->when(
                $filters['technician_id'] ?? null,
                fn ($q, $id) => $q->whereHas(
                    'assignments',
                    fn ($assignmentQuery) => $assignmentQuery->where(
                        'technician_id',
                        $id
                    )
                )
            )
            ->when(
                $filters['status'] ?? null,
                function ($q, $status) {
                    is_array($status)
                        ? $q->whereIn('status', $status)
                        : $q->where('status', $status);
                }
            )
            ->when(
                $filters['priority'] ?? null,
                fn ($q, $priority) => $q->where('priority', $priority)
            )
            ->when(
                array_key_exists('is_emergency', $filters)
                    && $filters['is_emergency'] !== null,
                fn ($q) => $q->where(
                    'is_emergency',
                    (bool) $filters['is_emergency']
                )
            )
            ->when(
                $filters['search'] ?? null,
                function ($q, $search) {
                    $q->where(function ($searchQuery) use ($search) {
                        $searchQuery
                            ->where('reference', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '<=', $date)
            )
            ->when(
                $filters['min_cost'] ?? null,
                fn ($q, $amount) => $q->where('total_cost', '>=', $amount)
            )
            ->when(
                $filters['max_cost'] ?? null,
                fn ($q, $amount) => $q->where('total_cost', '<=', $amount)
            )
            ->when(
                $filters['is_overdue'] ?? false,
                fn ($q) => $this->applyOverdueCondition($q)
            );
    }

    /**
     * Apply overdue conditions to request queries.
     */
    protected function applyOverdueCondition(Builder $query): Builder
    {
        return $query
            ->whereIn('status', $this->activeStatuses)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now());
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED EXPENSE FILTERS
    |--------------------------------------------------------------------------
    */

    /**
     * Apply filters to maintenance expenses.
     */
    protected function applyExpenseFilters(
        $query,
        array $filters = []
    ) {
        return $query
            ->when(
                $filters['property_id'] ?? null,
                fn ($q, $id) => $q->where('property_id', $id)
            )
            ->when(
                $filters['category_id'] ?? null,
                fn ($q, $id) => $q->where('category_id', $id)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '<=', $date)
            )
            ->when(
                $filters['min_cost'] ?? null,
                fn ($q, $amount) => $q->where('amount', '>=', $amount)
            )
            ->when(
                $filters['max_cost'] ?? null,
                fn ($q, $amount) => $q->where('amount', '<=', $amount)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED ASSIGNMENT FILTERS
    |--------------------------------------------------------------------------
    */

    /**
     * Apply filters to maintenance assignments.
     */
    protected function applyAssignmentFilters(
        Builder $query,
        array $filters = []
    ): Builder {
        return $query
            ->when(
                $filters['technician_id'] ?? null,
                fn ($q, $id) => $q->where('technician_id', $id)
            )
            ->when(
                $filters['status'] ?? null,
                function ($q, $status) {
                    is_array($status)
                        ? $q->whereIn('status', $status)
                        : $q->where('status', $status);
                }
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($q, $date) => $q->whereDate('created_at', '<=', $date)
            )
            ->when(
                $filters['maintenance_request_id'] ?? null,
                fn ($q, $id) => $q->where(
                    'maintenance_request_id',
                    $id
                )
            )
            ->when(
                $filters['property_id'] ?? null,
                fn ($q) => $q->whereHas(
                    'maintenanceRequest',
                    fn ($requestQuery) => $requestQuery->where(
                        'property_id',
                        $filters['property_id']
                    )
                )
            )
            ->when(
                $filters['unit_id'] ?? null,
                fn ($q) => $q->whereHas(
                    'maintenanceRequest',
                    fn ($requestQuery) => $requestQuery->where(
                        'unit_id',
                        $filters['unit_id']
                    )
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | OVERVIEW REPORT
    |--------------------------------------------------------------------------
    */

    /**
     * Get all data required by the overview report.
     */
    public function getOverviewData(array $filters = []): array
    {
        $requests = $this->requestQuery($filters);

        $total = (clone $requests)->count();

        $completed = (clone $requests)
            ->where('status', 'completed')
            ->count();

        $pending = (clone $requests)
            ->where('status', 'pending')
            ->count();

        $ongoing = (clone $requests)
            ->whereIn('status', $this->activeStatuses)
            ->count();

        $overdue = (clone $requests)
            ->whereIn('status', $this->activeStatuses)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now())
            ->count();

        $emergencies = (clone $requests)
            ->where('is_emergency', true)
            ->count();

        $financial = $this->financialSummary($filters);

        return [
            'summary' => [
                'total_requests' => $total,
                'completed_requests' => $completed,
                'pending_requests' => $pending,
                'ongoing_requests' => $ongoing,
                'overdue_requests' => $overdue,
                'emergency_requests' => $emergencies,

                'completion_rate' => $this->percentage(
                    $completed,
                    $total
                ),

                'total_maintenance_cost' => (float) (
                    (clone $requests)
                        ->where('status', 'completed')
                        ->sum('total_cost')
                ),
            ],

            'assignments' => $this->assignmentSummary($filters),

            'emergencies' => $this->emergencySummary($filters),

            'financial' => $financial,

            'priority_distribution' => $this->requestsByPriority($filters)
                ->toArray(),

            'status_distribution' => $this->requestsByStatus($filters)
                ->toArray(),

            'categories' => $this->requestsByCategory($filters)
                ->toArray(),

            'recent_requests' => $this->requestQuery($filters)
                ->with([
                    'property',
                    'unit',
                    'tenant',
                    'category',
                    'reporter',
                    'latestAssignment',
                ])
                ->latest()
                ->limit(10)
                ->get()
                ->toArray(),

            'top_properties' => $this->requestsByProperty($filters)
                ->take(10)
                ->toArray(),

            'monthly_trends' => $this->monthlyRequestTrends($filters)
                ->toArray(),
        ];
    }

    /**
     * Legacy overview method.
     */
    public function overview(array $filters = []): array
    {
        return $this->getOverviewData($filters)['summary'];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERAL STATISTICS
    |--------------------------------------------------------------------------
    */

    /**
     * Get request statistics by status.
     */
    public function statistics(array $filters = []): array
    {
        $requests = $this->requestQuery($filters);

        return [
            'total' => (clone $requests)->count(),

            'pending' => (clone $requests)
                ->where('status', 'pending')
                ->count(),

            'approved' => (clone $requests)
                ->where('status', 'approved')
                ->count(),

            'rejected' => (clone $requests)
                ->where('status', 'rejected')
                ->count(),

            'assigned' => (clone $requests)
                ->where('status', 'assigned')
                ->count(),

            'in_progress' => (clone $requests)
                ->where('status', 'in_progress')
                ->count(),

            'on_hold' => (clone $requests)
                ->where('status', 'on_hold')
                ->count(),

            'completed' => (clone $requests)
                ->where('status', 'completed')
                ->count(),

            'cancelled' => (clone $requests)
                ->where('status', 'cancelled')
                ->count(),

            'total_completed_cost' => (float) (
                (clone $requests)
                    ->where('status', 'completed')
                    ->sum('total_cost')
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REQUEST REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get paginated maintenance requests report.
     */
    public function getRequestsReport(array $filters = []): array
    {
        $query = $this->requestQuery($filters)
            ->with([
                'property',
                'apartment',
                'unit',
                'tenant',
                'category',
                'reporter',
                'approver',
                'assigner',
                'assignments',
            ]);

        $this->applyRequestSorting($query, $filters);

        return $this->paginatedResult($query, $filters);
    }

    /**
     * Get requests grouped by status.
     */
    public function requestsByStatus(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->select(
                'status',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Get requests grouped by priority.
     */
    public function requestsByPriority(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->select(
                'priority',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('priority')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Get requests grouped by category.
     */
    public function requestsByCategory(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->select(
                'category_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('COALESCE(SUM(total_cost), 0) as total_cost')
            )
            ->with('category:id,name')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Get requests grouped by property.
     *
     * Includes request status counts and the related property.
     * The properties table uses "title", not "name".
     */
    public function requestsByProperty(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->select(
                'property_id',

                DB::raw('COUNT(*) as total'),

                DB::raw('COALESCE(SUM(total_cost), 0) as total_cost'),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'pending' THEN 1
                            ELSE 0
                        END
                    ) as pending_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'approved' THEN 1
                            ELSE 0
                        END
                    ) as approved_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'assigned' THEN 1
                            ELSE 0
                        END
                    ) as assigned_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'in_progress' THEN 1
                            ELSE 0
                        END
                    ) as in_progress_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'on_hold' THEN 1
                            ELSE 0
                        END
                    ) as on_hold_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'completed' THEN 1
                            ELSE 0
                        END
                    ) as completed_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'rejected' THEN 1
                            ELSE 0
                        END
                    ) as rejected_requests
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'cancelled' THEN 1
                            ELSE 0
                        END
                    ) as cancelled_requests
                ")
            )
            ->with('property')
            ->groupBy('property_id')
            ->orderByDesc('total')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | ASSIGNMENT REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get paginated maintenance assignments report.
     */
    public function getAssignmentsReport(array $filters = []): array
    {
        $query = $this->assignmentQuery($filters)
            ->with([
                'maintenanceRequest',
                'technician',
            ]);

        $this->applyAssignmentSorting($query, $filters);

        return $this->paginatedResult($query, $filters);
    }

    /**
     * Get assignment statistics.
     */
    public function assignmentSummary(array $filters = []): array
    {
        $assignments = $this->assignmentQuery($filters);

        $total = (clone $assignments)->count();

        $completed = (clone $assignments)
            ->where('status', 'completed')
            ->count();

        $active = (clone $assignments)
            ->whereIn('status', $this->activeStatuses)
            ->count();

        $cancelled = (clone $assignments)
            ->where('status', 'cancelled')
            ->count();

        return [
            'total_assignments' => $total,
            'completed_assignments' => $completed,
            'active_assignments' => $active,
            'cancelled_assignments' => $cancelled,
            'completion_rate' => $this->percentage(
                $completed,
                $total
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Generate financial summary.
     */
    public function financialSummary(array $filters = []): array
    {
        $expenses = $this->expenseQuery($filters);

        $totalExpenses = (float) (clone $expenses)->sum('amount');

        $completedRequests = $this->requestQuery($filters)
            ->where('status', 'completed');

        $completedCost = (float) (
            (clone $completedRequests)->sum('total_cost')
        );

        $expenseCount = (clone $expenses)->count();

        return [
            'total_expenses' => $totalExpenses,

            'total_completed_maintenance_cost' => $completedCost,

            'total_completed_jobs' => (clone $completedRequests)->count(),

            'total_expense_records' => $expenseCount,

            'average_expense' => (float) (
                (clone $expenses)->avg('amount') ?? 0
            ),

            'highest_expense' => (float) (
                (clone $expenses)->max('amount') ?? 0
            ),

            'lowest_expense' => (float) (
                (clone $expenses)->min('amount') ?? 0
            ),
        ];
    }

    /**
     * Get paginated maintenance expenses report.
     */
    public function getExpensesReport(array $filters = []): array
    {
        $query = $this->expenseQuery($filters)
            ->orderByDesc('created_at');

        $perPage = $this->resolvePerPage($filters);

        $paginator = $query->paginate(
            $perPage,
            ['*'],
            'page',
            $this->resolvePage($filters)
        );

        return [
            'data' => $paginator->items(),

            'summary' => [
                'total_records' => $paginator->total(),

                'total_amount' => (float) (
                    (clone $this->expenseQuery($filters))->sum('amount')
                ),
            ],

            'pagination' => $this->paginationMeta($paginator),
        ];
    }

    /**
     * Get completed maintenance costs.
     */
    public function maintenanceCosts(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->where('status', 'completed')
            ->select([
                'id',
                'reference',
                'property_id',
                'unit_id',
                'category_id',
                'completed_at',
                'total_cost',
            ])
            ->orderByDesc('completed_at')
            ->get();
    }

    /**
     * Get expenses grouped by category.
     */
    public function expensesByCategory(array $filters = []): Collection
    {
        return $this->expenseQuery($filters)
            ->select(
                'category_id',
                DB::raw('COUNT(*) as expenses_count'),
                DB::raw('COALESCE(SUM(amount), 0) as total_amount')
            )
            ->groupBy('category_id')
            ->orderByDesc('total_amount')
            ->get();
    }

    /**
     * Get expenses grouped by property.
     */
    public function expensesByProperty(array $filters = []): Collection
    {
        return $this->expenseQuery($filters)
            ->select(
                'property_id',
                DB::raw('COUNT(*) as expenses_count'),
                DB::raw('COALESCE(SUM(amount), 0) as total_amount')
            )
            ->groupBy('property_id')
            ->orderByDesc('total_amount')
            ->get();
    }

    /**
     * Get monthly expenses.
     */
    public function monthlyExpenses(array $filters = []): Collection
    {
        return $this->expenseQuery($filters)
            ->select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTH(created_at) as month'),
                DB::raw('COALESCE(SUM(amount), 0) as total_amount'),
                DB::raw('COUNT(*) as expenses_count')
            )
            ->groupBy(
                DB::raw('YEAR(created_at)'),
                DB::raw('MONTH(created_at)')
            )
            ->orderBy('year')
            ->orderBy('month')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | TECHNICIAN PERFORMANCE
    |--------------------------------------------------------------------------
    */

    /**
     * Generate technician performance report.
     */
    public function getTechniciansReport(array $filters = []): array
    {
        $performance = $this->technicianPerformance($filters);

        $totalAssignments = (int) $performance->sum(
            'total_assignments'
        );

        $completedAssignments = (int) $performance->sum(
            'completed_assignments'
        );

        $activeAssignments = (int) $performance->sum(
            'active_assignments'
        );

        $cancelledAssignments = (int) $performance->sum(
            'cancelled_assignments'
        );

        return [
            'data' => $performance,

            'summary' => [
                'total_technicians' => $performance->count(),

                'total_assignments' => $totalAssignments,

                'completed_assignments' => $completedAssignments,

                'active_assignments' => $activeAssignments,

                'cancelled_assignments' => $cancelledAssignments,

                'assigned_assignments' => (int) $performance->sum(
                    'assigned_assignments'
                ),

                'in_progress_assignments' => (int) $performance->sum(
                    'in_progress_assignments'
                ),

                'on_hold_assignments' => (int) $performance->sum(
                    'on_hold_assignments'
                ),

                'completion_rate' => $this->percentage(
                    $completedAssignments,
                    $totalAssignments
                ),
            ],
        ];
    }

    /**
     * Get assignments grouped by technician.
     */
    public function requestsByTechnician(array $filters = []): Collection
    {
        return $this->technicianPerformance($filters);
    }

    /**
     * Get technician performance aggregates.
     */
    public function technicianPerformance(array $filters = []): Collection
    {
        return $this->assignmentQuery($filters)
            ->select(
                'technician_id',

                DB::raw('COUNT(*) as total_assignments'),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'completed' THEN 1
                            ELSE 0
                        END
                    ) as completed_assignments
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status IN ('assigned', 'in_progress', 'on_hold')
                            THEN 1
                            ELSE 0
                        END
                    ) as active_assignments
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'cancelled' THEN 1
                            ELSE 0
                        END
                    ) as cancelled_assignments
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'assigned' THEN 1
                            ELSE 0
                        END
                    ) as assigned_assignments
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'in_progress' THEN 1
                            ELSE 0
                        END
                    ) as in_progress_assignments
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'on_hold' THEN 1
                            ELSE 0
                        END
                    ) as on_hold_assignments
                ")
            )
            ->whereNotNull('technician_id')
            ->groupBy('technician_id')
            ->orderByDesc('completed_assignments')
            ->get()
            ->map(function ($technician) {
                $total = (int) $technician->total_assignments;

                $completed = (int) $technician->completed_assignments;

                return [
                    'technician_id' => (int) $technician->technician_id,

                    'total_assignments' => $total,

                    'completed_assignments' => $completed,

                    'active_assignments' => (int) $technician->active_assignments,

                    'cancelled_assignments' => (int) $technician->cancelled_assignments,

                    'assigned_assignments' => (int) $technician->assigned_assignments,

                    'in_progress_assignments' => (int) $technician->in_progress_assignments,

                    'on_hold_assignments' => (int) $technician->on_hold_assignments,

                    'completion_rate' => $this->percentage(
                        $completed,
                        $total
                    ),
                ];
            });
    }

    /*
    |--------------------------------------------------------------------------
    | PROPERTY REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Generate property maintenance report.
     */
    public function getPropertiesReport(array $filters = []): array
    {
        $properties = $this->requestsByProperty($filters);

        return [
            'data' => $properties,

            'summary' => [
                'total_properties' => $properties->count(),

                'total_requests' => (int) $properties->sum('total'),

                'pending_requests' => (int) $properties->sum(
                    'pending_requests'
                ),

                'approved_requests' => (int) $properties->sum(
                    'approved_requests'
                ),

                'assigned_requests' => (int) $properties->sum(
                    'assigned_requests'
                ),

                'in_progress_requests' => (int) $properties->sum(
                    'in_progress_requests'
                ),

                'on_hold_requests' => (int) $properties->sum(
                    'on_hold_requests'
                ),

                'completed_requests' => (int) $properties->sum(
                    'completed_requests'
                ),

                'rejected_requests' => (int) $properties->sum(
                    'rejected_requests'
                ),

                'cancelled_requests' => (int) $properties->sum(
                    'cancelled_requests'
                ),

                'total_maintenance_cost' => (float) $properties->sum(
                    'total_cost'
                ),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | OVERDUE REPORT
    |--------------------------------------------------------------------------
    */

    /**
     * Get overdue maintenance report.
     */
    public function getOverdueReport(array $filters = []): array
    {
        $query = $this->requestQuery($filters)
            ->whereIn('status', $this->activeStatuses)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now())
            ->with([
                'property',
                'unit',
                'tenant',
                'category',
                'assignments',
            ])
            ->orderBy('scheduled_at');

        return $this->paginatedResult($query, $filters);
    }

    /**
     * Legacy overdue report method.
     */
    public function overdueReport(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->whereIn('status', $this->activeStatuses)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now())
            ->with([
                'property',
                'unit',
                'tenant',
                'category',
                'assignments',
            ])
            ->orderBy('scheduled_at')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | EMERGENCY REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get emergency maintenance summary.
     */
    public function emergencySummary(array $filters = []): array
    {
        $emergencies = $this->requestQuery($filters)
            ->where('is_emergency', true);

        $total = (clone $emergencies)->count();

        return [
            'total_emergencies' => $total,

            'pending' => (clone $emergencies)
                ->where('status', 'pending')
                ->count(),

            'active' => (clone $emergencies)
                ->whereIn('status', $this->activeStatuses)
                ->count(),

            'completed' => (clone $emergencies)
                ->where('status', 'completed')
                ->count(),

            'urgent' => (clone $emergencies)
                ->where('priority', 'urgent')
                ->count(),

            'high_priority' => (clone $emergencies)
                ->where('priority', 'high')
                ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ANALYTICS DATA
    |--------------------------------------------------------------------------
    */

    /**
     * Return normalized data for MaintenanceReportAnalyticsService.
     */
    public function getAnalyticsData(array $filters = []): array
    {
        $requests = $this->requestQuery($filters)
            ->with('category:id,name')
            ->get();

        $assignments = $this->assignmentQuery($filters)->get();

        $expenses = $this->expenseQuery($filters)->get();

        return [
            'requests' => $requests->map(function ($request) {
                return [
                    'id' => $request->id,
                    'status' => $request->status,
                    'priority' => $request->priority,
                    'is_emergency' => (bool) $request->is_emergency,
                    'category_id' => $request->category_id,
                    'category_name' => $request->category?->name,
                    'created_at' => $request->created_at,
                    'scheduled_at' => $request->scheduled_at,
                    'started_at' => $request->started_at,
                    'completed_at' => $request->completed_at,
                    'total_cost' => $request->total_cost,
                ];
            })->values()->all(),

            'assignments' => $assignments->map(function ($assignment) {
                return [
                    'id' => $assignment->id,
                    'technician_id' => $assignment->technician_id,
                    'maintenance_request_id' => $assignment->maintenance_request_id,
                    'status' => $assignment->status,
                    'scheduled_at' => $assignment->scheduled_at ?? null,
                    'created_at' => $assignment->created_at,
                    'completed_at' => $assignment->completed_at ?? null,
                ];
            })->values()->all(),

            'expenses' => $expenses->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'amount' => $expense->amount,
                    'currency' => $expense->currency ?? null,
                    'payment_status' => $expense->payment_status ?? null,
                    'is_approved' => $expense->is_approved ?? null,
                    'expense_date' => $expense->expense_date
                        ?? $expense->created_at,
                    'created_at' => $expense->created_at,
                ];
            })->values()->all(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | MONTHLY TRENDS
    |--------------------------------------------------------------------------
    */

    /**
     * Get monthly maintenance request trends.
     */
    public function monthlyRequestTrends(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTH(created_at) as month'),
                DB::raw('COUNT(*) as total_requests'),
                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'completed' THEN 1
                            ELSE 0
                        END
                    ) as completed_requests
                "),
                DB::raw("
                    SUM(
                        CASE
                            WHEN status = 'pending' THEN 1
                            ELSE 0
                        END
                    ) as pending_requests
                ")
            )
            ->groupBy(
                DB::raw('YEAR(created_at)'),
                DB::raw('MONTH(created_at)')
            )
            ->orderBy('year')
            ->orderBy('month')
            ->get();
    }

    /**
     * Get monthly completion trends.
     */
    public function completionTrends(array $filters = []): Collection
    {
        return $this->requestQuery($filters)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->select(
                DB::raw('YEAR(completed_at) as year'),
                DB::raw('MONTH(completed_at) as month'),
                DB::raw('COUNT(*) as completed_count'),
                DB::raw('COALESCE(SUM(total_cost), 0) as total_cost')
            )
            ->groupBy(
                DB::raw('YEAR(completed_at)'),
                DB::raw('MONTH(completed_at)')
            )
            ->orderBy('year')
            ->orderBy('month')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | RESOLUTION TIME
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate average maintenance resolution time.
     */
    public function averageResolutionTime(array $filters = []): array
    {
        $query = $this->requestQuery($filters)
            ->where('status', 'completed')
            ->whereNotNull('created_at')
            ->whereNotNull('completed_at');

        $averageHours = (clone $query)
            ->selectRaw(
                'AVG(TIMESTAMPDIFF(SECOND, created_at, completed_at)) / 3600 as average_hours'
            )
            ->value('average_hours');

        $total = (clone $query)->count();

        return [
            'total_completed' => $total,

            'average_hours' => round(
                (float) ($averageHours ?? 0),
                2
            ),

            'average_days' => round(
                (float) ($averageHours ?? 0) / 24,
                2
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */

    /**
     * Return a standardized paginated result.
     */
    protected function paginatedResult(
        Builder $query,
        array $filters = []
    ): array {
        $paginator = $query->paginate(
            $this->resolvePerPage($filters),
            ['*'],
            'page',
            $this->resolvePage($filters)
        );

        return [
            'data' => $paginator->items(),

            'pagination' => $this->paginationMeta($paginator),

            'summary' => [
                'total_records' => $paginator->total(),
            ],
        ];
    }

    /**
     * Build pagination metadata.
     */
    protected function paginationMeta(
        LengthAwarePaginator $paginator
    ): array {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'has_more_pages' => $paginator->hasMorePages(),
        ];
    }

    /**
     * Resolve per-page value.
     */
    protected function resolvePerPage(array $filters = []): int
    {
        return min(
            max((int) ($filters['per_page'] ?? 15), 1),
            100
        );
    }

    /**
     * Resolve page number.
     */
    protected function resolvePage(array $filters = []): int
    {
        return max((int) ($filters['page'] ?? 1), 1);
    }

    /*
    |--------------------------------------------------------------------------
    | SORTING
    |--------------------------------------------------------------------------
    */

    /**
     * Apply request sorting.
     */
    protected function applyRequestSorting(
        Builder $query,
        array $filters = []
    ): Builder {
        $allowedColumns = [
            'created_at',
            'updated_at',
            'scheduled_at',
            'completed_at',
            'priority',
            'status',
            'total_cost',
            'reference',
            'title',
        ];

        $sortBy = $filters['sort_by'] ?? 'created_at';

        if (! in_array($sortBy, $allowedColumns, true)) {
            $sortBy = 'created_at';
        }

        $direction = strtolower(
            $filters['sort_direction']
                ?? $filters['direction']
                ?? 'desc'
        );

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        return $query->orderBy($sortBy, $direction);
    }

    /**
     * Apply assignment sorting.
     */
    protected function applyAssignmentSorting(
        Builder $query,
        array $filters = []
    ): Builder {
        $allowedColumns = [
            'created_at',
            'updated_at',
            'status',
            'scheduled_at',
            'completed_at',
        ];

        $sortBy = $filters['sort_by'] ?? 'created_at';

        if (! in_array($sortBy, $allowedColumns, true)) {
            $sortBy = 'created_at';
        }

        $direction = strtolower(
            $filters['sort_direction']
                ?? $filters['direction']
                ?? 'desc'
        );

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        return $query->orderBy($sortBy, $direction);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate percentage safely.
     */
    protected function percentage(
        int|float $value,
        int|float $total
    ): float {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($value / $total) * 100, 2);
    }
}
