<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceRequestReportResource extends JsonResource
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
            | Request Information
            |--------------------------------------------------------------------------
            */
            'id' => $this->id,

            'reference' => $this->reference,

            'title' => $this->title,

            'description' => $this->description,

            /*
            |--------------------------------------------------------------------------
            | Status and Priority
            |--------------------------------------------------------------------------
            */
            'status' => $this->status,

            'status_label' => $this->status
                ? str($this->status)
                    ->replace('_', ' ')
                    ->title()
                    ->toString()
                : null,

            'priority' => $this->priority,

            'priority_label' => $this->priority
                ? str($this->priority)
                    ->title()
                    ->toString()
                : null,

            'is_emergency' => (bool) $this->is_emergency,

            /*
            |--------------------------------------------------------------------------
            | Location Information
            |--------------------------------------------------------------------------
            */
            'location' => [
                'property' => [
                    'id' => $this->property?->id,
                    'name' => $this->property?->name,
                ],

                'apartment' => [
                    'id' => $this->apartment?->id,
                    'name' => $this->apartment?->name,
                ],

                'unit' => [
                    'id' => $this->unit?->id,
                    'unit_number' => $this->unit?->unit_number,
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Tenant Information
            |--------------------------------------------------------------------------
            */
            'tenant' => [
                'id' => $this->tenant?->id,

                'name' => $this->tenant?->name,

                'email' => $this->tenant?->email,

                'phone' => $this->tenant?->phone,
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Category
            |--------------------------------------------------------------------------
            */
            'category' => [
                'id' => $this->category?->id,

                'name' => $this->category?->name,

                'description' => $this->category?->description,
            ],

            /*
            |--------------------------------------------------------------------------
            | Request Personnel
            |--------------------------------------------------------------------------
            */
            'reporter' => [
                'id' => $this->reporter?->id,

                'name' => $this->reporter?->name,
            ],

            'approver' => [
                'id' => $this->approver?->id,

                'name' => $this->approver?->name,
            ],

            'assigner' => [
                'id' => $this->assigner?->id,

                'name' => $this->assigner?->name,
            ],

            /*
            |--------------------------------------------------------------------------
            | Assignment Summary
            |--------------------------------------------------------------------------
            */
            'assignments' => [
                'total' => $this->assignments?->count() ?? 0,

                'latest' => $this->latestAssignment ? [
                    'id' => $this->latestAssignment->id,

                    'technician' => $this->latestAssignment->technician?->name,

                    'status' => $this->latestAssignment->status,

                    'assigned_at' => $this->latestAssignment->assigned_at
                        ?->toISOString(),

                    'completed_at' => $this->latestAssignment->completed_at
                        ?->toISOString(),
                ] : null,
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Financial Summary
            |--------------------------------------------------------------------------
            */
            'financial' => [
                'currency' => 'KES',

                'estimated_cost' => round(
                    (float) ($this->estimated_cost ?? 0),
                    2
                ),

                'total_cost' => round(
                    (float) ($this->total_cost ?? 0),
                    2
                ),

                'expenses_count' => $this->expenses?->count() ?? 0,
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Timeline
            |--------------------------------------------------------------------------
            */
            'timeline' => [
                'reported_at' => $this->created_at?->toISOString(),

                'scheduled_at' => $this->scheduled_at?->toISOString(),

                'started_at' => $this->started_at?->toISOString(),

                'completed_at' => $this->completed_at?->toISOString(),

                'rejected_at' => $this->rejected_at?->toISOString(),

                'cancelled_at' => $this->cancelled_at?->toISOString(),
            ],

            /*
            |--------------------------------------------------------------------------
            | Workflow Reasons and Notes
            |--------------------------------------------------------------------------
            */
            'workflow' => [
                'approval_notes' => $this->approval_notes,

                'rejection_reason' => $this->rejection_reason,

                'cancellation_reason' => $this->cancellation_reason,

                'completion_notes' => $this->completion_notes,
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Activity Counts
            |--------------------------------------------------------------------------
            */
            'activity' => [
                'updates_count' => $this->updates?->count() ?? 0,

                'attachments_count' => $this->attachments?->count() ?? 0,

                'checklists_count' => $this->checklists?->count() ?? 0,

                'expenses_count' => $this->expenses?->count() ?? 0,
            ],

            /*
            |--------------------------------------------------------------------------
            | Duration and Performance
            |--------------------------------------------------------------------------
            */
            'performance' => [
                'resolution_time_hours' => $this->started_at && $this->completed_at
                    ? round(
                        $this->started_at->diffInMinutes(
                            $this->completed_at
                        ) / 60,
                        2
                    )
                    : null,

                'is_completed' => $this->status === 'completed',

                'is_overdue' => $this->scheduled_at
                    && ! in_array($this->status, [
                        'completed',
                        'rejected',
                        'cancelled',
                    ], true)
                    && $this->scheduled_at->isPast(),
            ],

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
