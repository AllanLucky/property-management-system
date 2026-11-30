<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceReportResource extends JsonResource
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
                'title' => data_get(
                    $data,
                    'report.title',
                    'Maintenance Report'
                ),

                'type' => data_get(
                    $data,
                    'report.type',
                    'maintenance'
                ),

                'description' => data_get(
                    $data,
                    'report.description'
                ),

                'generated_at' => data_get(
                    $data,
                    'report.generated_at',
                    now()->toISOString()
                ),

                'period' => [
                    'date_from' => data_get(
                        $data,
                        'report.period.date_from',
                        data_get($data, 'date_from')
                    ),

                    'date_to' => data_get(
                        $data,
                        'report.period.date_to',
                        data_get($data, 'date_to')
                    ),
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Summary Statistics
            |--------------------------------------------------------------------------
            */
            'summary' => [
                'total' => (int) data_get(
                    $data,
                    'summary.total',
                    data_get($data, 'summary.total_requests', 0)
                ),

                'completed' => (int) data_get(
                    $data,
                    'summary.completed',
                    data_get($data, 'summary.completed_requests', 0)
                ),

                'pending' => (int) data_get(
                    $data,
                    'summary.pending',
                    data_get($data, 'summary.pending_requests', 0)
                ),

                'in_progress' => (int) data_get(
                    $data,
                    'summary.in_progress',
                    data_get($data, 'summary.in_progress_requests', 0)
                ),

                'overdue' => (int) data_get(
                    $data,
                    'summary.overdue',
                    data_get($data, 'summary.overdue_requests', 0)
                ),

                'emergency' => (int) data_get(
                    $data,
                    'summary.emergency',
                    data_get($data, 'summary.emergency_requests', 0)
                ),

                'completion_rate' => round(
                    (float) data_get(
                        $data,
                        'summary.completion_rate',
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
            ],

            /*
            |--------------------------------------------------------------------------
            | Report Data
            |--------------------------------------------------------------------------
            */
            'data' => data_get($data, 'data', []),

            /*
            |--------------------------------------------------------------------------
            | Applied Filters
            |--------------------------------------------------------------------------
            */
            'filters' => [
                'property_id' => data_get(
                    $data,
                    'filters.property_id'
                ),

                'apartment_id' => data_get(
                    $data,
                    'filters.apartment_id'
                ),

                'unit_id' => data_get(
                    $data,
                    'filters.unit_id'
                ),

                'tenant_id' => data_get(
                    $data,
                    'filters.tenant_id'
                ),

                'technician_id' => data_get(
                    $data,
                    'filters.technician_id'
                ),

                'category_id' => data_get(
                    $data,
                    'filters.category_id'
                ),

                'status' => data_get(
                    $data,
                    'filters.status'
                ),

                'priority' => data_get(
                    $data,
                    'filters.priority'
                ),

                'is_emergency' => data_get(
                    $data,
                    'filters.is_emergency'
                ),

                'date_from' => data_get(
                    $data,
                    'filters.date_from'
                ),

                'date_to' => data_get(
                    $data,
                    'filters.date_to'
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Pagination
            |--------------------------------------------------------------------------
            */
            'pagination' => [
                'current_page' => data_get(
                    $data,
                    'pagination.current_page'
                ),

                'per_page' => data_get(
                    $data,
                    'pagination.per_page'
                ),

                'total' => data_get(
                    $data,
                    'pagination.total'
                ),

                'last_page' => data_get(
                    $data,
                    'pagination.last_page'
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Report Metadata
            |--------------------------------------------------------------------------
            */
            'meta' => [
                'currency' => data_get(
                    $data,
                    'meta.currency',
                    'KES'
                ),

                'timezone' => data_get(
                    $data,
                    'meta.timezone',
                    config('app.timezone')
                ),

                'record_count' => (int) data_get(
                    $data,
                    'meta.record_count',
                    0
                ),
            ],
        ];
    }
}
