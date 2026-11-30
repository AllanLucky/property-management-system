<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceOverviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = $this->resource;

        return [
            /*
            |--------------------------------------------------------------------------
            | Report Information
            |--------------------------------------------------------------------------
            */
            'report' => [
                'title' => 'Maintenance Overview',
                'description' => 'Summary of maintenance operations and performance.',
                'generated_at' => now()->toISOString(),

                'period' => [
                    'date_from' => data_get($data, 'date_from'),
                    'date_to' => data_get($data, 'date_to'),
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | General Maintenance Statistics
            |--------------------------------------------------------------------------
            */
            'summary' => [
                'total_requests' => (int) data_get(
                    $data,
                    'summary.total_requests',
                    0
                ),

                'pending_requests' => (int) data_get(
                    $data,
                    'summary.pending_requests',
                    0
                ),

                'approved_requests' => (int) data_get(
                    $data,
                    'summary.approved_requests',
                    0
                ),

                'rejected_requests' => (int) data_get(
                    $data,
                    'summary.rejected_requests',
                    0
                ),

                'assigned_requests' => (int) data_get(
                    $data,
                    'summary.assigned_requests',
                    0
                ),

                'in_progress_requests' => (int) data_get(
                    $data,
                    'summary.in_progress_requests',
                    0
                ),

                'on_hold_requests' => (int) data_get(
                    $data,
                    'summary.on_hold_requests',
                    0
                ),

                'completed_requests' => (int) data_get(
                    $data,
                    'summary.completed_requests',
                    0
                ),

                'cancelled_requests' => (int) data_get(
                    $data,
                    'summary.cancelled_requests',
                    0
                ),

                'overdue_requests' => (int) data_get(
                    $data,
                    'summary.overdue_requests',
                    0
                ),

                'emergency_requests' => (int) data_get(
                    $data,
                    'summary.emergency_requests',
                    0
                ),

                'active_requests' => (int) data_get(
                    $data,
                    'summary.active_requests',
                    0
                ),

                'completion_rate' => round(
                    (float) data_get(
                        $data,
                        'summary.completion_rate',
                        0
                    ),
                    2
                ),

                'average_resolution_time_hours' => round(
                    (float) data_get(
                        $data,
                        'summary.average_resolution_time_hours',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Assignment Statistics
            |--------------------------------------------------------------------------
            */
            'assignments' => [
                'total' => (int) data_get(
                    $data,
                    'assignments.total',
                    0
                ),

                'pending' => (int) data_get(
                    $data,
                    'assignments.pending',
                    0
                ),

                'accepted' => (int) data_get(
                    $data,
                    'assignments.accepted',
                    0
                ),

                'in_progress' => (int) data_get(
                    $data,
                    'assignments.in_progress',
                    0
                ),

                'completed' => (int) data_get(
                    $data,
                    'assignments.completed',
                    0
                ),

                'rejected' => (int) data_get(
                    $data,
                    'assignments.rejected',
                    0
                ),

                'cancelled' => (int) data_get(
                    $data,
                    'assignments.cancelled',
                    0
                ),

                'unassigned_requests' => (int) data_get(
                    $data,
                    'assignments.unassigned_requests',
                    0
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Emergency Maintenance
            |--------------------------------------------------------------------------
            */
            'emergencies' => [
                'total' => (int) data_get(
                    $data,
                    'emergencies.total',
                    0
                ),

                'pending' => (int) data_get(
                    $data,
                    'emergencies.pending',
                    0
                ),

                'in_progress' => (int) data_get(
                    $data,
                    'emergencies.in_progress',
                    0
                ),

                'completed' => (int) data_get(
                    $data,
                    'emergencies.completed',
                    0
                ),

                'overdue' => (int) data_get(
                    $data,
                    'emergencies.overdue',
                    0
                ),

                'percentage' => round(
                    (float) data_get(
                        $data,
                        'emergencies.percentage',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Financial Summary
            |--------------------------------------------------------------------------
            */
            'financial' => [
                'currency' => data_get(
                    $data,
                    'financial.currency',
                    'KES'
                ),

                'estimated_cost' => round(
                    (float) data_get(
                        $data,
                        'financial.estimated_cost',
                        0
                    ),
                    2
                ),

                'actual_cost' => round(
                    (float) data_get(
                        $data,
                        'financial.actual_cost',
                        0
                    ),
                    2
                ),

                'total_expenses' => round(
                    (float) data_get(
                        $data,
                        'financial.total_expenses',
                        0
                    ),
                    2
                ),

                'approved_expenses' => round(
                    (float) data_get(
                        $data,
                        'financial.approved_expenses',
                        0
                    ),
                    2
                ),

                'paid_expenses' => round(
                    (float) data_get(
                        $data,
                        'financial.paid_expenses',
                        0
                    ),
                    2
                ),

                'outstanding_expenses' => round(
                    (float) data_get(
                        $data,
                        'financial.outstanding_expenses',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Priority Distribution
            |--------------------------------------------------------------------------
            */
            'priority_distribution' => collect(
                data_get($data, 'priority_distribution', [])
            )->map(function ($item) {
                return [
                    'priority' => data_get($item, 'priority'),

                    'label' => data_get(
                        $item,
                        'label',
                        str(data_get($item, 'priority', ''))
                            ->title()
                            ->toString()
                    ),

                    'total' => (int) data_get($item, 'total', 0),

                    'percentage' => round(
                        (float) data_get($item, 'percentage', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Status Distribution
            |--------------------------------------------------------------------------
            */
            'status_distribution' => collect(
                data_get($data, 'status_distribution', [])
            )->map(function ($item) {
                return [
                    'status' => data_get($item, 'status'),

                    'label' => data_get(
                        $item,
                        'label',
                        str(data_get($item, 'status', ''))
                            ->replace('_', ' ')
                            ->title()
                            ->toString()
                    ),

                    'total' => (int) data_get($item, 'total', 0),

                    'percentage' => round(
                        (float) data_get($item, 'percentage', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Category Statistics
            |--------------------------------------------------------------------------
            */
            'categories' => collect(
                data_get($data, 'categories', [])
            )->map(function ($item) {
                return [
                    'category_id' => data_get($item, 'category_id'),

                    'category' => data_get($item, 'category'),

                    'total_requests' => (int) data_get(
                        $item,
                        'total_requests',
                        0
                    ),

                    'completed_requests' => (int) data_get(
                        $item,
                        'completed_requests',
                        0
                    ),

                    'pending_requests' => (int) data_get(
                        $item,
                        'pending_requests',
                        0
                    ),

                    'total_cost' => round(
                        (float) data_get($item, 'total_cost', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Recent Maintenance Requests
            |--------------------------------------------------------------------------
            */
            'recent_requests' => collect(
                data_get($data, 'recent_requests', [])
            )->map(function ($item) {
                return [
                    'id' => data_get($item, 'id'),

                    'reference' => data_get($item, 'reference'),

                    'title' => data_get($item, 'title'),

                    'status' => data_get($item, 'status'),

                    'priority' => data_get($item, 'priority'),

                    'is_emergency' => (bool) data_get(
                        $item,
                        'is_emergency',
                        false
                    ),

                    'property' => data_get(
                        $item,
                        'property.name'
                    ),

                    'unit' => data_get(
                        $item,
                        'unit.unit_number'
                    ),

                    'created_at' => data_get(
                        $item,
                        'created_at'
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Top Maintenance Properties
            |--------------------------------------------------------------------------
            */
            'top_properties' => collect(
                data_get($data, 'top_properties', [])
            )->map(function ($item) {
                return [
                    'property_id' => data_get($item, 'property_id'),

                    'property_name' => data_get(
                        $item,
                        'property_name'
                    ),

                    'total_requests' => (int) data_get(
                        $item,
                        'total_requests',
                        0
                    ),

                    'completed_requests' => (int) data_get(
                        $item,
                        'completed_requests',
                        0
                    ),

                    'pending_requests' => (int) data_get(
                        $item,
                        'pending_requests',
                        0
                    ),

                    'total_cost' => round(
                        (float) data_get($item, 'total_cost', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Monthly Maintenance Trends
            |--------------------------------------------------------------------------
            */
            'monthly_trends' => collect(
                data_get($data, 'monthly_trends', [])
            )->map(function ($item) {
                return [
                    'month' => data_get($item, 'month'),

                    'label' => data_get($item, 'label'),

                    'total_requests' => (int) data_get(
                        $item,
                        'total_requests',
                        0
                    ),

                    'completed_requests' => (int) data_get(
                        $item,
                        'completed_requests',
                        0
                    ),

                    'pending_requests' => (int) data_get(
                        $item,
                        'pending_requests',
                        0
                    ),

                    'total_cost' => round(
                        (float) data_get($item, 'total_cost', 0),
                        2
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Applied Filters
            |--------------------------------------------------------------------------
            */
            'filters' => [
                'property_id' => data_get($data, 'filters.property_id'),

                'apartment_id' => data_get($data, 'filters.apartment_id'),

                'unit_id' => data_get($data, 'filters.unit_id'),

                'tenant_id' => data_get($data, 'filters.tenant_id'),

                'technician_id' => data_get($data, 'filters.technician_id'),

                'category_id' => data_get($data, 'filters.category_id'),

                'status' => data_get($data, 'filters.status'),

                'priority' => data_get($data, 'filters.priority'),

                'is_emergency' => data_get($data, 'filters.is_emergency'),

                'date_from' => data_get($data, 'filters.date_from'),

                'date_to' => data_get($data, 'filters.date_to'),
            ],
        ];
    }
}
