<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceAssignmentReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Assignment Information
            |--------------------------------------------------------------------------
            */
            'id' => $this->id,

            'reference' => $this->reference,

            'status' => $this->status,

            'status_label' => $this->status
                ? str($this->status)->replace('_', ' ')->title()->toString()
                : null,

            /*
            |--------------------------------------------------------------------------
            | Maintenance Request
            |--------------------------------------------------------------------------
            */
            'maintenance_request' => [
                'id' => $this->maintenance_request_id,

                'reference' => $this->maintenanceRequest?->reference,

                'title' => $this->maintenanceRequest?->title,

                'description' => $this->maintenanceRequest?->description,

                'priority' => $this->maintenanceRequest?->priority,

                'priority_label' => $this->maintenanceRequest?->priority
                    ? str($this->maintenanceRequest->priority)
                        ->title()
                        ->toString()
                    : null,

                'is_emergency' => (bool) (
                    $this->maintenanceRequest?->is_emergency ?? false
                ),

                'request_status' => $this->maintenanceRequest?->status,
            ],

            /*
            |--------------------------------------------------------------------------
            | Property Information
            |--------------------------------------------------------------------------
            */
            'property' => [
                'id' => $this->maintenanceRequest?->property?->id,

                'name' => $this->maintenanceRequest?->property?->name,
            ],

            'apartment' => [
                'id' => $this->maintenanceRequest?->apartment?->id,

                'name' => $this->maintenanceRequest?->apartment?->name,
            ],

            'unit' => [
                'id' => $this->maintenanceRequest?->unit?->id,

                'unit_number' => $this->maintenanceRequest?->unit?->unit_number,
            ],

            /*
            |--------------------------------------------------------------------------
            | Technician Information
            |--------------------------------------------------------------------------
            */
            'technician' => [
                'id' => $this->technician?->id,

                'name' => $this->technician?->name,

                'email' => $this->technician?->email,

                'phone' => $this->technician?->phone,
            ],

            /*
            |--------------------------------------------------------------------------
            | Assignment Personnel
            |--------------------------------------------------------------------------
            */
            'assigned_by' => [
                'id' => $this->assignedBy?->id,

                'name' => $this->assignedBy?->name,
            ],

            /*
            |--------------------------------------------------------------------------
            | Scheduling Information
            |--------------------------------------------------------------------------
            */
            'assigned_at' => $this->assigned_at?->toISOString(),

            'scheduled_at' => $this->scheduled_at?->toISOString(),

            'started_at' => $this->started_at?->toISOString(),

            'completed_at' => $this->completed_at?->toISOString(),

            'due_at' => $this->due_at?->toISOString(),

            /*
            |--------------------------------------------------------------------------
            | Duration Information
            |--------------------------------------------------------------------------
            */
            'duration' => [
                'completion_time_hours' => $this->started_at && $this->completed_at
                    ? round(
                        $this->started_at->diffInMinutes(
                            $this->completed_at
                        ) / 60,
                        2
                    )
                    : null,

                'is_completed' => $this->status === 'completed',

                'is_overdue' => $this->due_at
                    && $this->status !== 'completed'
                    && $this->due_at->isPast(),
            ],

            /*
            |--------------------------------------------------------------------------
            | Financial Information
            |--------------------------------------------------------------------------
            */
            'financial' => [
                'estimated_cost' => round(
                    (float) ($this->estimated_cost ?? 0),
                    2
                ),

                'actual_cost' => round(
                    (float) ($this->actual_cost ?? 0),
                    2
                ),

                'currency' => 'KES',
            ],

            /*
            |--------------------------------------------------------------------------
            | Assignment Notes
            |--------------------------------------------------------------------------
            */
            'notes' => $this->notes,

            'completion_notes' => $this->completion_notes,

            /*
            |--------------------------------------------------------------------------
            | Audit Information
            |--------------------------------------------------------------------------
            */
            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
