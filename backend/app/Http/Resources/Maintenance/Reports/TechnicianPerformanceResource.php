<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TechnicianPerformanceResource extends JsonResource
{
    /**
     * Transform the technician performance report.
     *
     * Expected aggregated data:
     * - technician_id
     * - technician_name
     * - technician_email
     * - total_assignments
     * - completed_assignments
     * - active_assignments
     * - pending_assignments
     * - overdue_assignments
     * - cancelled_assignments
     * - completion_rate
     * - average_completion_time_hours
     * - total_estimated_cost
     * - total_actual_cost
     * - performance_period
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = $this->resource;

        $totalAssignments = (int) data_get(
            $data,
            'total_assignments',
            0
        );

        $completedAssignments = (int) data_get(
            $data,
            'completed_assignments',
            0
        );

        $completionRate = $totalAssignments > 0
            ? round(($completedAssignments / $totalAssignments) * 100, 2)
            : 0.0;

        return [
            'technician' => [
                'id' => data_get($data, 'technician_id'),
                'name' => data_get($data, 'technician_name', 'Unknown Technician'),
                'email' => data_get($data, 'technician_email'),
                'phone' => data_get($data, 'technician_phone'),
            ],

            'assignments' => [
                'total' => $totalAssignments,
                'completed' => $completedAssignments,
                'active' => (int) data_get($data, 'active_assignments', 0),
                'pending' => (int) data_get($data, 'pending_assignments', 0),
                'overdue' => (int) data_get($data, 'overdue_assignments', 0),
                'cancelled' => (int) data_get($data, 'cancelled_assignments', 0),
                'completion_rate' => $completionRate,
            ],

            'performance' => [
                'average_completion_time_hours' => $this->formatDecimal(
                    data_get($data, 'average_completion_time_hours')
                ),

                'average_completion_time_days' => $this->formatDecimal(
                    data_get($data, 'average_completion_time_hours') !== null
                        ? ((float) data_get($data, 'average_completion_time_hours') / 24)
                        : null
                ),

                'performance_rating' => $this->getPerformanceRating(
                    $completionRate,
                    (int) data_get($data, 'overdue_assignments', 0),
                    $totalAssignments
                ),
            ],

            'financial' => [
                'total_estimated_cost' => $this->formatMoney(
                    data_get($data, 'total_estimated_cost', 0)
                ),

                'total_actual_cost' => $this->formatMoney(
                    data_get($data, 'total_actual_cost', 0)
                ),

                'currency' => data_get($data, 'currency', 'KES'),
            ],

            'period' => [
                'from' => data_get($data, 'performance_period.from'),
                'to' => data_get($data, 'performance_period.to'),
            ],
        ];
    }

    /**
     * Format a decimal value.
     */
    private function formatDecimal(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return round((float) $value, 2);
    }

    /**
     * Format a monetary value.
     */
    private function formatMoney(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }

    /**
     * Calculate a simple performance rating from assignment results.
     *
     * This is a reporting indicator, not a formal employee evaluation.
     */
    private function getPerformanceRating(
        float $completionRate,
        int $overdueAssignments,
        int $totalAssignments
    ): string {
        if ($totalAssignments === 0) {
            return 'no_data';
        }

        if ($completionRate >= 90 && $overdueAssignments === 0) {
            return 'excellent';
        }

        if ($completionRate >= 75) {
            return 'good';
        }

        if ($completionRate >= 50) {
            return 'average';
        }

        return 'needs_improvement';
    }
}
