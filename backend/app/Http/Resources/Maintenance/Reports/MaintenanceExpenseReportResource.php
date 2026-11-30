<?php

namespace App\Http\Resources\Maintenance\Reports;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceExpenseReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $maintenanceRequest = $this->maintenanceRequest;

        $amount = (float) ($this->amount ?? 0);

        return [
            /*
            |--------------------------------------------------------------------------
            | Expense Information
            |--------------------------------------------------------------------------
            */
            'id' => $this->id,

            'reference' => $this->reference,

            'title' => $this->title,

            'description' => $this->description,

            'expense_type' => $this->expense_type,

            'expense_type_label' => $this->expense_type
                ? str($this->expense_type)
                    ->replace('_', ' ')
                    ->title()
                    ->toString()
                : null,

            /*
            |--------------------------------------------------------------------------
            | Maintenance Request
            |--------------------------------------------------------------------------
            */
            'maintenance_request' => [
                'id' => $maintenanceRequest?->id,

                'reference' => $maintenanceRequest?->reference,

                'title' => $maintenanceRequest?->title,

                'status' => $maintenanceRequest?->status,

                'priority' => $maintenanceRequest?->priority,

                'is_emergency' => (bool) (
                    $maintenanceRequest?->is_emergency ?? false
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Property Information
            |--------------------------------------------------------------------------
            */
            'property' => [
                'id' => $maintenanceRequest?->property?->id,

                'name' => $maintenanceRequest?->property?->name,
            ],

            'apartment' => [
                'id' => $maintenanceRequest?->apartment?->id,

                'name' => $maintenanceRequest?->apartment?->name,
            ],

            'unit' => [
                'id' => $maintenanceRequest?->unit?->id,

                'unit_number' => $maintenanceRequest?->unit?->unit_number,
            ],

            /*
            |--------------------------------------------------------------------------
            | Technician Information
            |--------------------------------------------------------------------------
            */
            'technician' => [
                'id' => $this->technician?->id,

                'name' => $this->technician?->name,
            ],

            /*
            |--------------------------------------------------------------------------
            | Financial Information
            |--------------------------------------------------------------------------
            */
            'financial' => [
                'amount' => round($amount, 2),

                'currency' => $this->currency ?? 'KES',

                'tax_amount' => round(
                    (float) ($this->tax_amount ?? 0),
                    2
                ),

                'total_amount' => round(
                    (float) (
                        $this->total_amount ?? $amount
                    ),
                    2
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Payment Information
            |--------------------------------------------------------------------------
            */
            'payment' => [
                'status' => $this->payment_status,

                'status_label' => $this->payment_status
                    ? str($this->payment_status)
                        ->replace('_', ' ')
                        ->title()
                        ->toString()
                    : null,

                'payment_method' => $this->payment_method,

                'paid_at' => $this->paid_at?->toISOString(),

                'is_paid' => $this->payment_status === 'paid',
            ],

            /*
            |--------------------------------------------------------------------------
            | Supplier Information
            |--------------------------------------------------------------------------
            */
            'supplier' => [
                'name' => $this->supplier_name,

                'phone' => $this->supplier_phone,
            ],

            /*
            |--------------------------------------------------------------------------
            | Recording Information
            |--------------------------------------------------------------------------
            */
            'recorded_by' => [
                'id' => $this->recordedBy?->id,

                'name' => $this->recordedBy?->name,
            ],

            'approved_by' => [
                'id' => $this->approvedBy?->id,

                'name' => $this->approvedBy?->name,
            ],

            /*
            |--------------------------------------------------------------------------
            | Expense Dates
            |--------------------------------------------------------------------------
            */
            'expense_date' => $this->expense_date?->toDateString(),

            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),

            /*
            |--------------------------------------------------------------------------
            | Additional Information
            |--------------------------------------------------------------------------
            */
            'notes' => $this->notes,
        ];
    }
}
