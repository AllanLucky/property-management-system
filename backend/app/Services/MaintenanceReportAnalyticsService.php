<?php

namespace App\Services;

use App\Repositories\Interfaces\MaintenanceReportRepositoryInterface;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class MaintenanceReportAnalyticsService
{
    /**
     * Maintenance request statuses.
     */
    private const REQUEST_STATUSES = [
        'pending',
        'approved',
        'rejected',
        'assigned',
        'in_progress',
        'on_hold',
        'completed',
        'cancelled',
    ];

    /**
     * Active maintenance request statuses.
     */
    private const ACTIVE_STATUSES = [
        'assigned',
        'in_progress',
        'on_hold',
    ];

    /**
     * Maintenance priorities.
     */
    private const PRIORITIES = [
        'low',
        'medium',
        'high',
        'urgent',
    ];

    /**
     * Repository instance.
     */
    protected MaintenanceReportRepositoryInterface $repository;

    /**
     * Create a new service instance.
     */
    public function __construct(
        MaintenanceReportRepositoryInterface $repository
    ) {
        $this->repository = $repository;
    }

    /**
     * Generate comprehensive maintenance analytics.
     *
     * The repository must return normalized request, assignment,
     * and expense records through getAnalyticsData().
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getAnalytics(array $filters = []): array
    {
        $data = $this->repository->getAnalyticsData($filters);

        $requests = $this->toCollection($data['requests'] ?? []);
        $assignments = $this->toCollection($data['assignments'] ?? []);
        $expenses = $this->toCollection($data['expenses'] ?? []);

        return [
            'summary' => $this->getSummary($requests),

            'request_trends' => $this->getRequestTrends(
                $requests,
                $filters
            ),

            'status_distribution' => $this->getStatusDistribution(
                $requests
            ),

            'priority_distribution' => $this->getPriorityDistribution(
                $requests
            ),

            'category_breakdown' => $this->getCategoryBreakdown(
                $requests
            ),

            'emergency_analytics' => $this->getEmergencyAnalytics(
                $requests
            ),

            'cost_trends' => $this->getCostTrends(
                $expenses,
                $filters
            ),

            'financial_summary' => $this->getFinancialSummary(
                $expenses
            ),

            'assignment_analytics' => $this->getAssignmentAnalytics(
                $assignments
            ),

            'resolution_analytics' => $this->getResolutionAnalytics(
                $requests
            ),

            'filters' => $this->formatFilters($filters),
        ];
    }

    /**
     * Generate the maintenance summary.
     *
     * @param Collection $requests
     * @return array<string, mixed>
     */
    public function getSummary(Collection $requests): array
    {
        $total = $requests->count();

        $completed = $this->countByStatus(
            $requests,
            'completed'
        );

        $pending = $this->countByStatus(
            $requests,
            'pending'
        );

        $active = $requests->whereIn(
            'status',
            self::ACTIVE_STATUSES
        )->count();

        $rejected = $this->countByStatus(
            $requests,
            'rejected'
        );

        $cancelled = $this->countByStatus(
            $requests,
            'cancelled'
        );

        $emergency = $requests->filter(
            fn ($request) => (bool) data_get(
                $request,
                'is_emergency',
                false
            )
        )->count();

        $overdue = $requests->filter(
            fn ($request) => $this->isOverdue($request)
        )->count();

        return [
            'total_requests' => $total,
            'completed_requests' => $completed,
            'pending_requests' => $pending,
            'active_requests' => $active,
            'rejected_requests' => $rejected,
            'cancelled_requests' => $cancelled,
            'emergency_requests' => $emergency,
            'overdue_requests' => $overdue,

            'completion_rate' => $this->percentage(
                $completed,
                $total
            ),

            'emergency_rate' => $this->percentage(
                $emergency,
                $total
            ),

            'overdue_rate' => $this->percentage(
                $overdue,
                $total
            ),
        ];
    }

    /**
     * Generate monthly maintenance request trends.
     *
     * @param Collection $requests
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getRequestTrends(
        Collection $requests,
        array $filters = []
    ): array {
        [$from, $to] = $this->resolveDateRange($filters, $requests);

        $months = CarbonPeriod::create(
            $from->copy()->startOfMonth(),
            '1 month',
            $to->copy()->startOfMonth()
        );

        $trends = [];

        foreach ($months as $month) {
            $monthKey = $month->format('Y-m');

            $monthRequests = $requests->filter(
                function ($request) use ($monthKey) {
                    $createdAt = data_get($request, 'created_at');

                    return $createdAt
                        && Carbon::parse($createdAt)->format('Y-m') === $monthKey;
                }
            );

            $trends[] = [
                'month' => $month->format('M Y'),
                'period' => $monthKey,
                'total' => $monthRequests->count(),
                'completed' => $this->countByStatus(
                    $monthRequests,
                    'completed'
                ),
                'pending' => $this->countByStatus(
                    $monthRequests,
                    'pending'
                ),
                'in_progress' => $this->countByStatus(
                    $monthRequests,
                    'in_progress'
                ),
                'emergency' => $monthRequests->filter(
                    fn ($request) => (bool) data_get(
                        $request,
                        'is_emergency',
                        false
                    )
                )->count(),
            ];
        }

        return $trends;
    }

    /**
     * Generate request status distribution.
     *
     * @param Collection $requests
     * @return array<int, array<string, mixed>>
     */
    public function getStatusDistribution(Collection $requests): array
    {
        $distribution = [];

        foreach (self::REQUEST_STATUSES as $status) {
            $count = $this->countByStatus($requests, $status);

            $distribution[] = [
                'status' => $status,
                'count' => $count,
                'percentage' => $this->percentage(
                    $count,
                    $requests->count()
                ),
            ];
        }

        return $distribution;
    }

    /**
     * Generate maintenance priority distribution.
     *
     * @param Collection $requests
     * @return array<int, array<string, mixed>>
     */
    public function getPriorityDistribution(Collection $requests): array
    {
        $distribution = [];

        foreach (self::PRIORITIES as $priority) {
            $count = $requests->filter(
                fn ($request) => data_get($request, 'priority') === $priority
            )->count();

            $distribution[] = [
                'priority' => $priority,
                'count' => $count,
                'percentage' => $this->percentage(
                    $count,
                    $requests->count()
                ),
            ];
        }

        return $distribution;
    }

    /**
     * Generate maintenance category breakdown.
     *
     * @param Collection $requests
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryBreakdown(Collection $requests): array
    {
        return $requests
            ->groupBy(
                fn ($request) => data_get(
                    $request,
                    'category_id',
                    'uncategorized'
                )
            )
            ->map(function (Collection $categoryRequests, $categoryId) use ($requests) {
                $completed = $this->countByStatus(
                    $categoryRequests,
                    'completed'
                );

                return [
                    'category_id' => $categoryId === 'uncategorized'
                        ? null
                        : $categoryId,

                    'category_name' => data_get(
                        $categoryRequests->first(),
                        'category_name',
                        'Uncategorized'
                    ),

                    'total_requests' => $categoryRequests->count(),

                    'completed_requests' => $completed,

                    'pending_requests' => $this->countByStatus(
                        $categoryRequests,
                        'pending'
                    ),

                    'active_requests' => $categoryRequests
                        ->whereIn('status', self::ACTIVE_STATUSES)
                        ->count(),

                    'completion_rate' => $this->percentage(
                        $completed,
                        $categoryRequests->count()
                    ),
                ];
            })
            ->values()
            ->sortByDesc('total_requests')
            ->values()
            ->all();
    }

    /**
     * Generate emergency maintenance analytics.
     *
     * @param Collection $requests
     * @return array<string, mixed>
     */
    public function getEmergencyAnalytics(Collection $requests): array
    {
        $emergencies = $requests->filter(
            fn ($request) => (bool) data_get(
                $request,
                'is_emergency',
                false
            )
        );

        $total = $emergencies->count();

        $completed = $this->countByStatus(
            $emergencies,
            'completed'
        );

        return [
            'total_emergencies' => $total,

            'completed_emergencies' => $completed,

            'pending_emergencies' => $this->countByStatus(
                $emergencies,
                'pending'
            ),

            'active_emergencies' => $emergencies
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->count(),

            'overdue_emergencies' => $emergencies->filter(
                fn ($request) => $this->isOverdue($request)
            )->count(),

            'completion_rate' => $this->percentage(
                $completed,
                $total
            ),

            'priority_distribution' => $this->getPriorityDistribution(
                $emergencies
            ),
        ];
    }

    /**
     * Generate monthly maintenance expense trends.
     *
     * Expense records must provide:
     * - amount
     * - expense_date
     *
     * @param Collection $expenses
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getCostTrends(
        Collection $expenses,
        array $filters = []
    ): array {
        [$from, $to] = $this->resolveDateRange($filters, $expenses, 'expense_date');

        $months = CarbonPeriod::create(
            $from->copy()->startOfMonth(),
            '1 month',
            $to->copy()->startOfMonth()
        );

        $trends = [];

        foreach ($months as $month) {
            $monthKey = $month->format('Y-m');

            $monthExpenses = $expenses->filter(
                function ($expense) use ($monthKey) {
                    $expenseDate = data_get($expense, 'expense_date');

                    return $expenseDate
                        && Carbon::parse($expenseDate)->format('Y-m') === $monthKey;
                }
            );

            $trends[] = [
                'month' => $month->format('M Y'),
                'period' => $monthKey,
                'expense_count' => $monthExpenses->count(),
                'total_amount' => $this->sumAmount($monthExpenses),
            ];
        }

        return $trends;
    }

    /**
     * Generate maintenance financial summary.
     *
     * Expense records must provide normalized:
     * - amount
     * - payment_status
     *
     * @param Collection $expenses
     * @return array<string, mixed>
     */
    public function getFinancialSummary(Collection $expenses): array
    {
        $total = $this->sumAmount($expenses);

        $paid = $expenses->filter(
            fn ($expense) => data_get($expense, 'payment_status') === 'paid'
        );

        $outstanding = $expenses->filter(
            fn ($expense) => in_array(
                data_get($expense, 'payment_status'),
                ['pending', 'unpaid', 'outstanding'],
                true
            )
        );

        $approved = $expenses->filter(
            fn ($expense) => (bool) data_get(
                $expense,
                'is_approved',
                false
            )
        );

        return [
            'total_expenses' => round($total, 2),

            'expense_count' => $expenses->count(),

            'paid_amount' => round(
                $this->sumAmount($paid),
                2
            ),

            'paid_count' => $paid->count(),

            'outstanding_amount' => round(
                $this->sumAmount($outstanding),
                2
            ),

            'outstanding_count' => $outstanding->count(),

            'approved_amount' => round(
                $this->sumAmount($approved),
                2
            ),

            'approved_count' => $approved->count(),

            'average_expense' => $expenses->isNotEmpty()
                ? round($total / $expenses->count(), 2)
                : 0.0,

            'currency' => $expenses->first()
                ? data_get($expenses->first(), 'currency', 'KES')
                : 'KES',
        ];
    }

    /**
     * Generate assignment analytics.
     *
     * Assignment records must provide their own assignment status.
     * Parent maintenance request status must not be used as a substitute.
     *
     * @param Collection $assignments
     * @return array<string, mixed>
     */
    public function getAssignmentAnalytics(Collection $assignments): array
    {
        $total = $assignments->count();

        $completed = $assignments->filter(
            fn ($assignment) => data_get($assignment, 'status') === 'completed'
        )->count();

        $active = $assignments->filter(
            fn ($assignment) => in_array(
                data_get($assignment, 'status'),
                ['assigned', 'in_progress', 'on_hold'],
                true
            )
        )->count();

        $overdue = $assignments->filter(
            fn ($assignment) => $this->isOverdue($assignment)
        )->count();

        return [
            'total_assignments' => $total,

            'completed_assignments' => $completed,

            'active_assignments' => $active,

            'pending_assignments' => $assignments->filter(
                fn ($assignment) => data_get($assignment, 'status') === 'pending'
            )->count(),

            'overdue_assignments' => $overdue,

            'cancelled_assignments' => $assignments->filter(
                fn ($assignment) => data_get($assignment, 'status') === 'cancelled'
            )->count(),

            'completion_rate' => $this->percentage(
                $completed,
                $total
            ),
        ];
    }

    /**
     * Generate maintenance resolution analytics.
     *
     * Completed requests must have started_at and completed_at.
     *
     * @param Collection $requests
     * @return array<string, mixed>
     */
    public function getResolutionAnalytics(Collection $requests): array
    {
        $completedRequests = $requests->filter(
            fn ($request) => data_get($request, 'status') === 'completed'
                && data_get($request, 'started_at')
                && data_get($request, 'completed_at')
        );

        $durations = $completedRequests->map(
            function ($request) {
                $startedAt = Carbon::parse(
                    data_get($request, 'started_at')
                );

                $completedAt = Carbon::parse(
                    data_get($request, 'completed_at')
                );

                return max(
                    0,
                    $startedAt->diffInMinutes($completedAt)
                );
            }
        );

        return [
            'completed_requests_with_duration' => $durations->count(),

            'average_resolution_time_minutes' => $durations->isNotEmpty()
                ? round($durations->avg(), 2)
                : 0.0,

            'average_resolution_time_hours' => $durations->isNotEmpty()
                ? round($durations->avg() / 60, 2)
                : 0.0,

            'average_resolution_time_days' => $durations->isNotEmpty()
                ? round($durations->avg() / 1440, 2)
                : 0.0,

            'fastest_resolution_minutes' => $durations->isNotEmpty()
                ? $durations->min()
                : null,

            'longest_resolution_minutes' => $durations->isNotEmpty()
                ? $durations->max()
                : null,
        ];
    }

    /**
     * Determine whether a maintenance record is overdue.
     *
     * An open record is overdue when its scheduled_at date has passed.
     */
    private function isOverdue(mixed $record): bool
    {
        $status = data_get($record, 'status');

        $scheduledAt = data_get($record, 'scheduled_at');

        if (!$scheduledAt) {
            return false;
        }

        if (in_array($status, ['completed', 'cancelled', 'rejected'], true)) {
            return false;
        }

        return Carbon::parse($scheduledAt)->isPast();
    }

    /**
     * Count records with a specific status.
     */
    private function countByStatus(
        Collection $records,
        string $status
    ): int {
        return $records->filter(
            fn ($record) => data_get($record, 'status') === $status
        )->count();
    }

    /**
     * Calculate a percentage safely.
     */
    private function percentage(
        int|float $value,
        int|float $total
    ): float {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($value / $total) * 100, 2);
    }

    /**
     * Calculate the total amount from normalized expense records.
     */
    private function sumAmount(Collection $records): float
    {
        return (float) $records->sum(
            fn ($record) => (float) data_get($record, 'amount', 0)
        );
    }

    /**
     * Convert arrays, collections, or paginator data into a collection.
     */
    private function toCollection(mixed $data): Collection
    {
        if ($data instanceof Collection) {
            return $data->values();
        }

        if (is_array($data)) {
            return collect($data)->values();
        }

        if ($data instanceof \Illuminate\Contracts\Pagination\Paginator) {
            return collect($data->items())->values();
        }

        return collect();
    }

    /**
     * Resolve the reporting date range.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(
        array $filters,
        Collection $records,
        string $dateColumn = 'created_at'
    ): array {
        $from = !empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : null;

        $to = !empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : null;

        if (!$from || !$to) {
            $dates = $records
                ->pluck($dateColumn)
                ->filter()
                ->map(fn ($date) => Carbon::parse($date));

            if (!$from) {
                $from = $dates->isNotEmpty()
                    ? $dates->min()->copy()->startOfMonth()
                    : now()->subMonths(11)->startOfMonth();
            }

            if (!$to) {
                $to = $dates->isNotEmpty()
                    ? $dates->max()->copy()->endOfMonth()
                    : now()->endOfMonth();
            }
        }

        if ($from->greaterThan($to)) {
            throw new InvalidArgumentException(
                'The analytics start date cannot be after the end date.'
            );
        }

        return [$from, $to];
    }

    /**
     * Format filters included in the analytics response.
     */
    private function formatFilters(array $filters): array
    {
        return [
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'property_id' => $filters['property_id'] ?? null,
            'apartment_id' => $filters['apartment_id'] ?? null,
            'unit_id' => $filters['unit_id'] ?? null,
            'tenant_id' => $filters['tenant_id'] ?? null,
            'technician_id' => $filters['technician_id'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'status' => $filters['status'] ?? null,
            'priority' => $filters['priority'] ?? null,
            'is_emergency' => $filters['is_emergency'] ?? null,
            'is_overdue' => $filters['is_overdue'] ?? null,
        ];
    }
}
