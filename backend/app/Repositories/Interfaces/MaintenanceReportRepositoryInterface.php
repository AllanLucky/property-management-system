<?php

namespace App\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface MaintenanceReportRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | OVERVIEW REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get complete maintenance overview report data.
     */
    public function getOverviewData(array $filters = []): array;

    /**
     * Get maintenance overview summary.
     */
    public function overview(array $filters = []): array;

    /**
     * Get maintenance request statistics.
     */
    public function statistics(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | GENERAL REQUEST REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get paginated maintenance requests report.
     */
    public function getRequestsReport(array $filters = []): array;

    /**
     * Get requests grouped by status.
     */
    public function requestsByStatus(array $filters = []): Collection;

    /**
     * Get requests grouped by priority.
     */
    public function requestsByPriority(array $filters = []): Collection;

    /**
     * Get requests grouped by maintenance category.
     */
    public function requestsByCategory(array $filters = []): Collection;

    /**
     * Get requests grouped by property.
     */
    public function requestsByProperty(array $filters = []): Collection;

    /*
    |--------------------------------------------------------------------------
    | ASSIGNMENT REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get paginated maintenance assignments report.
     */
    public function getAssignmentsReport(array $filters = []): array;

    /**
     * Get assignment statistics.
     */
    public function assignmentSummary(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get maintenance financial summary.
     */
    public function financialSummary(array $filters = []): array;

    /**
     * Get completed maintenance costs.
     */
    public function maintenanceCosts(array $filters = []): Collection;

    /**
     * Get expenses grouped by category.
     */
    public function expensesByCategory(array $filters = []): Collection;

    /**
     * Get expenses grouped by property.
     */
    public function expensesByProperty(array $filters = []): Collection;

    /**
     * Get monthly maintenance expenses.
     */
    public function monthlyExpenses(array $filters = []): Collection;

    /**
     * Get paginated maintenance expenses report.
     */
    public function getExpensesReport(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | TECHNICIAN PERFORMANCE REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get maintenance requests grouped by technician.
     */
    public function requestsByTechnician(array $filters = []): Collection;

    /**
     * Get technician performance statistics.
     */
    public function technicianPerformance(array $filters = []): Collection;

    /**
     * Get complete technician performance report.
     */
    public function getTechniciansReport(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | PROPERTY REPORTS
    |--------------------------------------------------------------------------
    */

    /**
     * Get property maintenance report.
     */
    public function getPropertiesReport(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | OPERATIONAL ANALYTICS
    |--------------------------------------------------------------------------
    */

    /**
     * Get monthly maintenance request trends.
     */
    public function monthlyRequestTrends(array $filters = []): Collection;

    /**
     * Get maintenance completion trends.
     */
    public function completionTrends(array $filters = []): Collection;

    /**
     * Get average maintenance resolution time.
     */
    public function averageResolutionTime(array $filters = []): array;

    /**
     * Get overdue maintenance report.
     */
    public function overdueReport(array $filters = []): Collection;

    /**
     * Get paginated overdue maintenance report.
     */
    public function getOverdueReport(array $filters = []): array;

    /**
     * Get emergency maintenance summary.
     */
    public function emergencySummary(array $filters = []): array;

    /*
    |--------------------------------------------------------------------------
    | ANALYTICS DATA
    |--------------------------------------------------------------------------
    */

    /**
     * Get normalized data for maintenance analytics calculations.
     */
    public function getAnalyticsData(array $filters = []): array;
}
