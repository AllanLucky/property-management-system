<?php

namespace App\Http\Requests\MaintenanceReport;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceReportFilterRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can view maintenance reports.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return $user->hasRole('super-admin')
            || $user->hasAnyPermission([
                'maintenance.reports.view',
                'maintenance.reports.overview',
                'maintenance.reports.requests',
                'maintenance.reports.assignments',
                'maintenance.reports.expenses',
                'maintenance.reports.technicians',
                'maintenance.reports.properties',
                'maintenance.reports.overdue',
                'maintenance.reports.analytics',
                'maintenance.reports.emergencies',
            ]);
    }

    /**
     * Prepare request values before validation.
     */
    protected function prepareForValidation(): void
    {
        $booleanFields = [
            'is_emergency',
            'is_overdue',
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

        if ($this->has('per_page')) {
            $data['per_page'] = (int) $this->input('per_page');
        }

        if ($this->has('page')) {
            $data['page'] = (int) $this->input('page');
        }

        if (!empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Search
            |--------------------------------------------------------------------------
            */

            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Date Filters
            |--------------------------------------------------------------------------
            */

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
            | Maintenance Category Filters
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
            | Status and Priority Filters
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
            | Special Filters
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
            | Pagination
            |--------------------------------------------------------------------------
            */

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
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

            'page.integer' => 'The page must be a valid integer.',
            'page.min' => 'The page must be at least 1.',

            'per_page.integer' => 'The page size must be a valid integer.',
            'per_page.min' => 'The page size must be at least 1.',
            'per_page.max' => 'The page size cannot exceed 100.',
        ];
    }

    /**
     * Return validated report filters.
     */
    public function filters(): array
    {
        return $this->validated();
    }

    /**
     * Return the validated date range.
     */
    public function dateRange(): array
    {
        return [
            'date_from' => $this->validated('date_from'),
            'date_to' => $this->validated('date_to'),
        ];
    }

    /**
     * Return validated pagination options.
     */
    public function pagination(): array
    {
        return [
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ];
    }

    /**
     * Return validated sorting options.
     */
    public function sorting(): array
    {
        return [
            'sort_by' => $this->validated('sort_by', 'created_at'),
            'sort_direction' => $this->validated('sort_direction', 'desc'),
        ];
    }

    /**
     * Check whether the report should include emergency requests only.
     */
    public function emergencyOnly(): bool
    {
        return (bool) $this->validated('is_emergency', false);
    }

    /**
     * Check whether the report should include overdue requests only.
     */
    public function overdueOnly(): bool
    {
        return (bool) $this->validated('is_overdue', false);
    }
}
