<?php

namespace App\Http\Requests\MaintenanceReport;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MaintenanceReportExportRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can export reports.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return $user->hasRole('super-admin')
            || $user->hasAnyPermission([
                'maintenance.reports.export',
                'maintenance.reports.export-financial',
            ]);
    }

    /**
     * Prepare incoming data before validation.
     */
    protected function prepareForValidation(): void
    {
        $booleanFields = [
            'is_emergency',
            'is_overdue',
            'include_details',
            'include_financial',
            'include_attachments',
            'include_updates',
        ];

        $data = [];

        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $data[$field] = filter_var(
                    $this->input($field),
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                );
            }
        }

        if (!empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * Validation rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Export Configuration
            |--------------------------------------------------------------------------
            */

            'format' => [
                'required',
                'string',
                Rule::in([
                    'xlsx',
                    'csv',
                    'pdf',
                ]),
            ],

            'report_type' => [
                'required',
                'string',
                Rule::in([
                    'overview',
                    'statistics',
                    'requests',
                    'assignments',
                    'expenses',
                    'technicians',
                    'properties',
                    'overdue',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Search and Date Filters
            |--------------------------------------------------------------------------
            */

            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'date_from' => [
                'nullable',
                'date',
                'before_or_equal:date_to',
            ],

            'date_to' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            /*
            |--------------------------------------------------------------------------
            | Property and Location Filters
            |--------------------------------------------------------------------------
            */

            'property_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:properties,id',
            ],

            'apartment_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:apartments,id',
            ],

            'unit_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:units,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Tenant and Technician Filters
            |--------------------------------------------------------------------------
            */

            'tenant_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:tenants,id',
            ],

            'technician_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:users,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Maintenance Category
            |--------------------------------------------------------------------------
            */

            'category_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:maintenance_categories,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Status and Priority
            |--------------------------------------------------------------------------
            */

            'status' => [
                'nullable',
                'string',
                Rule::in([
                    'pending',
                    'approved',
                    'rejected',
                    'assigned',
                    'in_progress',
                    'on_hold',
                    'completed',
                    'cancelled',
                ]),
            ],

            'priority' => [
                'nullable',
                'string',
                Rule::in([
                    'low',
                    'medium',
                    'high',
                    'urgent',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Emergency and Overdue
            |--------------------------------------------------------------------------
            */

            'is_emergency' => [
                'nullable',
                'boolean',
            ],

            'is_overdue' => [
                'nullable',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Financial Filters
            |--------------------------------------------------------------------------
            */

            'min_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'max_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:min_cost',
            ],

            /*
            |--------------------------------------------------------------------------
            | Sorting
            |--------------------------------------------------------------------------
            */

            'sort_by' => [
                'nullable',
                'string',
                Rule::in([
                    'created_at',
                    'updated_at',
                    'scheduled_at',
                    'completed_at',
                    'priority',
                    'status',
                    'estimated_cost',
                    'total_cost',
                ]),
            ],

            'sort_direction' => [
                'nullable',
                'string',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | Export Options
            |--------------------------------------------------------------------------
            */

            'include_details' => [
                'nullable',
                'boolean',
            ],

            'include_financial' => [
                'nullable',
                'boolean',
            ],

            'include_attachments' => [
                'nullable',
                'boolean',
            ],

            'include_updates' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    /**
     * Additional validation.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();

            if (!$user) {
                return;
            }

            $isSuperAdmin = $user->hasRole('super-admin');

            $canExportFinancial = $isSuperAdmin
                || $user->hasPermissionTo(
                    'maintenance.reports.export-financial'
                );

            $reportType = $this->input('report_type');

            $includeFinancial = $this->boolean('include_financial');

            /*
            |--------------------------------------------------------------------------
            | Financial Report Authorization
            |--------------------------------------------------------------------------
            */

            if (
                $reportType === 'expenses'
                && !$canExportFinancial
            ) {
                $validator->errors()->add(
                    'report_type',
                    'You are not authorized to export maintenance expense reports.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Financial Information Authorization
            |--------------------------------------------------------------------------
            */

            if (
                $includeFinancial
                && !$canExportFinancial
            ) {
                $validator->errors()->add(
                    'include_financial',
                    'You do not have permission to include financial information in exports.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Expense Reports Must Include Financial Information
            |--------------------------------------------------------------------------
            */

            if (
                $reportType === 'expenses'
                && !$includeFinancial
            ) {
                $validator->errors()->add(
                    'include_financial',
                    'Financial information must be enabled when exporting an expense report.'
                );
            }
        });
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'format.required' => 'Please select an export format.',
            'format.in' => 'The export format must be XLSX, CSV, or PDF.',

            'report_type.required' => 'Please select a maintenance report type.',
            'report_type.in' => 'The selected maintenance report type is invalid.',

            'search.max' => 'The search term cannot exceed 255 characters.',

            'date_from.date' => 'The start date must be a valid date.',
            'date_from.before_or_equal' => 'The start date must be before or equal to the end date.',

            'date_to.date' => 'The end date must be a valid date.',
            'date_to.before_or_equal' => 'The end date cannot be in the future.',

            'property_id.exists' => 'The selected property does not exist.',
            'apartment_id.exists' => 'The selected apartment does not exist.',
            'unit_id.exists' => 'The selected unit does not exist.',
            'tenant_id.exists' => 'The selected tenant does not exist.',
            'technician_id.exists' => 'The selected technician does not exist.',
            'category_id.exists' => 'The selected maintenance category does not exist.',

            'status.in' => 'The selected maintenance status is invalid.',
            'priority.in' => 'The selected maintenance priority is invalid.',

            'is_emergency.boolean' => 'Emergency filter must be true or false.',
            'is_overdue.boolean' => 'Overdue filter must be true or false.',

            'min_cost.numeric' => 'The minimum cost must be a valid number.',
            'min_cost.min' => 'The minimum cost cannot be negative.',
            'max_cost.numeric' => 'The maximum cost must be a valid number.',
            'max_cost.min' => 'The maximum cost cannot be negative.',
            'max_cost.gte' => 'The maximum cost must be greater than or equal to the minimum cost.',

            'sort_by.in' => 'The selected sorting field is not supported.',
            'sort_direction.in' => 'Sort direction must be ascending or descending.',

            'include_details.boolean' => 'Include details must be true or false.',
            'include_financial.boolean' => 'Include financial information must be true or false.',
            'include_attachments.boolean' => 'Include attachments must be true or false.',
            'include_updates.boolean' => 'Include updates must be true or false.',
        ];
    }

    /**
     * Return validated filters for the export service.
     */
    public function filters(): array
    {
        return $this->safe()->except([
            'format',
            'report_type',
            'include_details',
            'include_financial',
            'include_attachments',
            'include_updates',
        ]);
    }

    /**
     * Return requested export format.
     */
    public function exportFormat(): string
    {
        return $this->validated('format');
    }

    /**
     * Return requested report type.
     */
    public function reportType(): string
    {
        return $this->validated('report_type');
    }

    public function shouldIncludeDetails(): bool
    {
        return $this->boolean('include_details');
    }

    public function shouldIncludeFinancial(): bool
    {
        return $this->boolean('include_financial');
    }

    public function shouldIncludeAttachments(): bool
    {
        return $this->boolean('include_attachments');
    }

    public function shouldIncludeUpdates(): bool
    {
        return $this->boolean('include_updates');
    }
}
