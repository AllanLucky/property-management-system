<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyMaintenanceReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalRequests = (int) data_get(
            $this->resource,
            'total_requests',
            0
        );

        $completedRequests = (int) data_get(
            $this->resource,
            'completed_requests',
            0
        );

        $completionRate = $totalRequests > 0
            ? ($completedRequests / $totalRequests) * 100
            : 0;

        return [
            /*
            |--------------------------------------------------------------------------
            | Property Information
            |--------------------------------------------------------------------------
            */
            'property' => [
                'id' => $this->id
                    ?? data_get($this->resource, 'property_id'),

                'name' => $this->name
                    ?? data_get($this->resource, 'property_name'),

                'reference' => $this->property_code
                    ?? data_get($this->resource, 'property_code'),

                'type' => $this->property_type
                    ?? data_get($this->resource, 'property_type'),

                'status' => $this->status
                    ?? data_get($this->resource, 'property_status'),

                'address' => $this->address
                    ?? data_get($this->resource, 'address'),
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Summary
            |--------------------------------------------------------------------------
            */
            'summary' => [
                'total_requests' => $totalRequests,

                'pending_requests' => (int) data_get(
                    $this->resource,
                    'pending_requests',
                    0
                ),

                'approved_requests' => (int) data_get(
                    $this->resource,
                    'approved_requests',
                    0
                ),

                'assigned_requests' => (int) data_get(
                    $this->resource,
                    'assigned_requests',
                    0
                ),

                'in_progress_requests' => (int) data_get(
                    $this->resource,
                    'in_progress_requests',
                    0
                ),

                'on_hold_requests' => (int) data_get(
                    $this->resource,
                    'on_hold_requests',
                    0
                ),

                'completed_requests' => $completedRequests,

                'rejected_requests' => (int) data_get(
                    $this->resource,
                    'rejected_requests',
                    0
                ),

                'cancelled_requests' => (int) data_get(
                    $this->resource,
                    'cancelled_requests',
                    0
                ),

                'overdue_requests' => (int) data_get(
                    $this->resource,
                    'overdue_requests',
                    0
                ),

                'emergency_requests' => (int) data_get(
                    $this->resource,
                    'emergency_requests',
                    0
                ),

                'completion_rate' => round(
                    (float) data_get(
                        $this->resource,
                        'completion_rate',
                        $completionRate
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Priority Distribution
            |--------------------------------------------------------------------------
            */
            'priority_distribution' => [
                'low' => (int) data_get(
                    $this->resource,
                    'priority_distribution.low',
                    0
                ),

                'medium' => (int) data_get(
                    $this->resource,
                    'priority_distribution.medium',
                    0
                ),

                'high' => (int) data_get(
                    $this->resource,
                    'priority_distribution.high',
                    0
                ),

                'urgent' => (int) data_get(
                    $this->resource,
                    'priority_distribution.urgent',
                    0
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Assignment Performance
            |--------------------------------------------------------------------------
            */
            'assignments' => [
                'total' => (int) data_get(
                    $this->resource,
                    'assignments.total',
                    0
                ),

                'pending' => (int) data_get(
                    $this->resource,
                    'assignments.pending',
                    0
                ),

                'in_progress' => (int) data_get(
                    $this->resource,
                    'assignments.in_progress',
                    0
                ),

                'completed' => (int) data_get(
                    $this->resource,
                    'assignments.completed',
                    0
                ),

                'unassigned_requests' => (int) data_get(
                    $this->resource,
                    'assignments.unassigned_requests',
                    0
                ),

                'average_completion_time_hours' => round(
                    (float) data_get(
                        $this->resource,
                        'assignments.average_completion_time_hours',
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
                    $this->resource,
                    'financial.currency',
                    'KES'
                ),

                'estimated_cost' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.estimated_cost',
                        0
                    ),
                    2
                ),

                'actual_cost' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.actual_cost',
                        0
                    ),
                    2
                ),

                'total_expenses' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.total_expenses',
                        0
                    ),
                    2
                ),

                'approved_expenses' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.approved_expenses',
                        0
                    ),
                    2
                ),

                'paid_expenses' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.paid_expenses',
                        0
                    ),
                    2
                ),

                'outstanding_expenses' => round(
                    (float) data_get(
                        $this->resource,
                        'financial.outstanding_expenses',
                        0
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Category Breakdown
            |--------------------------------------------------------------------------
            */
            'category_breakdown' => collect(
                data_get($this->resource, 'category_breakdown', [])
            )->map(function ($category) {
                return [
                    'category_id' => data_get(
                        $category,
                        'category_id'
                    ),

                    'category' => data_get(
                        $category,
                        'category'
                    ),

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
                        (float) data_get(
                            $category,
                            'total_cost',
                            0
                        ),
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
                data_get($this->resource, 'recent_requests', [])
            )->map(function ($maintenanceRequest) {
                return [
                    'id' => data_get(
                        $maintenanceRequest,
                        'id'
                    ),

                    'reference' => data_get(
                        $maintenanceRequest,
                        'reference'
                    ),

                    'title' => data_get(
                        $maintenanceRequest,
                        'title'
                    ),

                    'status' => data_get(
                        $maintenanceRequest,
                        'status'
                    ),

                    'priority' => data_get(
                        $maintenanceRequest,
                        'priority'
                    ),

                    'is_emergency' => (bool) data_get(
                        $maintenanceRequest,
                        'is_emergency',
                        false
                    ),

                    'unit' => data_get(
                        $maintenanceRequest,
                        'unit.unit_number'
                    ),

                    'created_at' => data_get(
                        $maintenanceRequest,
                        'created_at'
                    ),

                    'completed_at' => data_get(
                        $maintenanceRequest,
                        'completed_at'
                    ),
                ];
            })->values(),

            /*
            |--------------------------------------------------------------------------
            | Reporting Period
            |--------------------------------------------------------------------------
            */
            'period' => [
                'date_from' => data_get(
                    $this->resource,
                    'date_from'
                ),

                'date_to' => data_get(
                    $this->resource,
                    'date_to'
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Report Metadata
            |--------------------------------------------------------------------------
            */
            'meta' => [
                'generated_at' => now()->toISOString(),

                'record_count' => $totalRequests,

                'currency' => data_get(
                    $this->resource,
                    'financial.currency',
                    'KES'
                ),
            ],
        ];
    }
}
