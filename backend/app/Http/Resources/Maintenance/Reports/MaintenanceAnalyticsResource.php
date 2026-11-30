<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceAnalyticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $analytics = $this->resource;

        return [
            /*
            |--------------------------------------------------------------------------
            | Report Information
            |--------------------------------------------------------------------------
            */
            'report' => [
                'title' => 'Maintenance Analytics',
                'generated_at' => now()->toISOString(),
                'period' => [
                    'date_from' => data_get($analytics, 'date_from'),
                    'date_to' => data_get($analytics, 'date_to'),
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Summary Statistics
            |--------------------------------------------------------------------------
            */
            'summary' => [
                'total_requests' => (int) data_get(
                    $analytics,
                    'summary.total_requests',
                    0
                ),

                'completed_requests' => (int) data_get(
                    $analytics,
                    'summary.completed_requests',
                    0
                ),

                'pending_requests' => (int) data_get(
                    $analytics,
                    'summary.pending_requests',
                    0
                ),

                'active_requests' => (int) data_get(
                    $analytics,
                    'summary.active_requests',
                    0
                ),

                'overdue_requests' => (int) data_get(
                    $analytics,
                    'summary.overdue_requests',
                    0
                ),

                'emergency_requests' => (int) data_get(
                    $analytics,
                    'summary.emergency_requests',
                    0
                ),

                'completion_rate' => round(
                    (float) data_get(
                        $analytics,
                        'summary.completion_rate',
                        0
                    ),
                    2
                ),

                'average_resolution_time_hours' => round(
                    (float) data_get(
                        $analytics,
                        'summary.average_resolution_time_hours',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Request Trends
            |--------------------------------------------------------------------------
            */
            'request_trends' => collect(
                data_get($analytics, 'request_trends', [])
            )->map(function ($trend) {
                return [
                    'period' => data_get($trend, 'period'),
                    'label' => data_get($trend, 'label'),
                    'total' => (int) data_get($trend, 'total', 0),
                    'completed' => (int) data_get($trend, 'completed', 0),
                    'pending' => (int) data_get($trend, 'pending', 0),
                    'rejected' => (int) data_get($trend, 'rejected', 0),
                    'cancelled' => (int) data_get($trend, 'cancelled', 0),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Status Distribution
            |--------------------------------------------------------------------------
            */
            'status_distribution' => collect(
                data_get($analytics, 'status_distribution', [])
            )->map(function ($status) {
                return [
                    'status' => data_get($status, 'status'),
                    'label' => data_get($status, 'label'),
                    'total' => (int) data_get($status, 'total', 0),
                    'percentage' => round(
                        (float) data_get($status, 'percentage', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Priority Distribution
            |--------------------------------------------------------------------------
            */
            'priority_distribution' => collect(
                data_get($analytics, 'priority_distribution', [])
            )->map(function ($priority) {
                return [
                    'priority' => data_get($priority, 'priority'),
                    'label' => data_get($priority, 'label'),
                    'total' => (int) data_get($priority, 'total', 0),
                    'percentage' => round(
                        (float) data_get($priority, 'percentage', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Category Breakdown
            |--------------------------------------------------------------------------
            */
            'category_breakdown' => collect(
                data_get($analytics, 'category_breakdown', [])
            )->map(function ($category) {
                return [
                    'category_id' => data_get($category, 'category_id'),
                    'category' => data_get($category, 'category'),
                    'total_requests' => (int) data_get(
                        $category,
                        'total_requests',
                        0
                    ),
                    'completed_requests' => (int) data_get(
                        $category,
                        'completed_requests',
                        0
                    ),
                    'pending_requests' => (int) data_get(
                        $category,
                        'pending_requests',
                        0
                    ),
                    'total_cost' => round(
                        (float) data_get($category, 'total_cost', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Emergency Analytics
            |--------------------------------------------------------------------------
            */
            'emergency_analytics' => [
                'total' => (int) data_get(
                    $analytics,
                    'emergency_analytics.total',
                    0
                ),

                'completed' => (int) data_get(
                    $analytics,
                    'emergency_analytics.completed',
                    0
                ),

                'pending' => (int) data_get(
                    $analytics,
                    'emergency_analytics.pending',
                    0
                ),

                'percentage' => round(
                    (float) data_get(
                        $analytics,
                        'emergency_analytics.percentage',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Cost Trends
            |--------------------------------------------------------------------------
            */
            'cost_trends' => collect(
                data_get($analytics, 'cost_trends', [])
            )->map(function ($trend) {
                return [
                    'period' => data_get($trend, 'period'),
                    'label' => data_get($trend, 'label'),
                    'total_cost' => round(
                        (float) data_get($trend, 'total_cost', 0),
                        2
                    ),
                    'estimated_cost' => round(
                        (float) data_get($trend, 'estimated_cost', 0),
                        2
                    ),
                    'actual_cost' => round(
                        (float) data_get($trend, 'actual_cost', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Financial Summary
            |--------------------------------------------------------------------------
            */
            'financial_summary' => [
                'currency' => data_get(
                    $analytics,
                    'financial_summary.currency',
                    'KES'
                ),

                'estimated_cost' => round(
                    (float) data_get(
                        $analytics,
                        'financial_summary.estimated_cost',
                        0
                    ),
                    2
                ),

                'actual_cost' => round(
                    (float) data_get(
                        $analytics,
                        'financial_summary.actual_cost',
                        0
                    ),
                    2
                ),

                'total_expenses' => round(
                    (float) data_get(
                        $analytics,
                        'financial_summary.total_expenses',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Report Filters
            |--------------------------------------------------------------------------
            */
            'filters' => [
                'property_id' => data_get($analytics, 'filters.property_id'),
                'apartment_id' => data_get($analytics, 'filters.apartment_id'),
                'unit_id' => data_get($analytics, 'filters.unit_id'),
                'tenant_id' => data_get($analytics, 'filters.tenant_id'),
                'technician_id' => data_get($analytics, 'filters.technician_id'),
                'category_id' => data_get($analytics, 'filters.category_id'),
                'status' => data_get($analytics, 'filters.status'),
                'priority' => data_get($analytics, 'filters.priority'),
                'is_emergency' => data_get($analytics, 'filters.is_emergency'),
                'date_from' => data_get($analytics, 'filters.date_from'),
                'date_to' => data_get($analytics, 'filters.date_to'),
            ],
        ];
    }
}
