<?php

namespace App\Exports\Maintenance;

use Illuminate\Contracts\Arrayable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Http\Resources\Json\JsonResource;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MaintenanceAssignmentsExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * Assignment records.
     */
    protected array $assignments = [];

    /**
     * Whether detailed information should be included.
     */
    protected bool $includeDetails;

    /**
     * Whether financial information should be included.
     */
    protected bool $includeFinancial;

    /**
     * Create a new export instance.
     */
    public function __construct(
        mixed $assignments = [],
        bool $includeDetails = true,
        bool $includeFinancial = false
    ) {
        $this->assignments = $this->normalizeRecords($assignments);
        $this->includeDetails = $includeDetails;
        $this->includeFinancial = $includeFinancial;
    }

    /**
     * Return spreadsheet rows.
     */
    public function array(): array
    {
        return array_map(
            fn (array $assignment): array => $this->mapAssignment($assignment),
            $this->assignments
        );
    }

    /**
     * Define spreadsheet headings.
     */
    public function headings(): array
    {
        $headings = [
            'Assignment ID',
            'Maintenance Request Reference',
            'Maintenance Request Title',
            'Request Priority',
            'Request Status',
            'Property',
            'Apartment',
            'Unit',
            'Tenant',
            'Technician',
            'Technician Email',
            'Assigned By',
            'Assignment Status',
            'Assigned At',
            'Scheduled At',
            'Started At',
            'Completed At',
        ];

        if ($this->includeDetails) {
            $headings[] = 'Assignment Notes';
            $headings[] = 'Completion Notes';
            $headings[] = 'Reassignment Reason';
            $headings[] = 'Created At';
            $headings[] = 'Updated At';
        }

        if ($this->includeFinancial) {
            $headings[] = 'Estimated Cost';
            $headings[] = 'Actual Cost';
        }

        return $headings;
    }

    /**
     * Map one assignment into a spreadsheet row.
     */
    protected function mapAssignment(array $assignment): array
    {
        $request = $this->normalizeRecord(
            $assignment['maintenance_request'] ?? []
        );

        $technician = $this->normalizeRecord(
            $assignment['technician'] ?? []
        );

        $assigner = $this->normalizeRecord(
            $assignment['assigner'] ?? []
        );

        $row = [
            $this->value($assignment, 'id'),
            $this->value($request, 'reference'),
            $this->value($request, 'title'),
            $this->formatLabel($this->value($request, 'priority')),
            $this->formatLabel($this->value($request, 'status')),
            $this->relationName($request, 'property'),
            $this->relationName($request, 'apartment'),
            $this->relationName($request, 'unit'),
            $this->personName($request, 'tenant'),
            $this->personDisplayName($technician),
            $this->value($technician, 'email'),
            $this->personDisplayName($assigner),
            $this->formatLabel($this->value($assignment, 'status')),
            $this->formatDate(
                $this->value($assignment, 'assigned_at')
            ),
            $this->formatDate(
                $this->value($assignment, 'scheduled_at')
            ),
            $this->formatDate(
                $this->value($assignment, 'started_at')
            ),
            $this->formatDate(
                $this->value($assignment, 'completed_at')
            ),
        ];

        if ($this->includeDetails) {
            $row[] = $this->value($assignment, 'notes');
            $row[] = $this->value($assignment, 'completion_notes');
            $row[] = $this->value($assignment, 'reassignment_reason');
            $row[] = $this->formatDate(
                $this->value($assignment, 'created_at')
            );
            $row[] = $this->formatDate(
                $this->value($assignment, 'updated_at')
            );
        }

        if ($this->includeFinancial) {
            $row[] = $this->value($assignment, 'estimated_cost', 0);
            $row[] = $this->value($assignment, 'actual_cost', 0);
        }

        return $row;
    }

    /**
     * Normalize paginator, collection, resource or array into records.
     */
    protected function normalizeRecords(mixed $records): array
    {
        if ($records instanceof JsonResource) {
            $records = $records->resolve();
        }

        if ($records instanceof LengthAwarePaginator ||
            $records instanceof Paginator) {
            $records = $records->items();
        } elseif ($records instanceof Collection) {
            $records = $records->all();
        } elseif ($records instanceof Model) {
            $records = [$records];
        } elseif ($records instanceof Arrayable) {
            $records = $records->toArray();
        }

        if (is_object($records)) {
            $records = method_exists($records, 'toArray')
                ? $records->toArray()
                : (array) $records;
        }

        if (! is_array($records)) {
            return [];
        }

        /*
         * Support report responses such as:
         * [
         *     'data' => [...],
         *     'summary' => [...],
         *     'pagination' => [...]
         * ]
         */
        if (isset($records['data']) && is_array($records['data'])) {
            $records = $records['data'];
        }

        return array_values(array_filter(
            array_map(
                fn ($record): array => $this->normalizeRecord($record),
                $records
            ),
            fn (array $record): bool => ! empty($record)
        ));
    }

    /**
     * Normalize an individual record.
     */
    protected function normalizeRecord(mixed $record): array
    {
        if ($record instanceof Model || $record instanceof Arrayable) {
            return $record->toArray();
        }

        if (is_object($record)) {
            return method_exists($record, 'toArray')
                ? $record->toArray()
                : (array) $record;
        }

        return is_array($record) ? $record : [];
    }

    /**
     * Retrieve a value from a record.
     */
    protected function value(
        array $record,
        string $key,
        mixed $default = ''
    ): mixed {
        return data_get($record, $key, $default) ?? $default;
    }

    /**
     * Resolve a relationship display name.
     */
    protected function relationName(
        array $record,
        string $relation
    ): string {
        $related = $this->normalizeRecord(
            data_get($record, $relation, [])
        );

        return (string) (
            $related['name']
            ?? $related['title']
            ?? $related['reference']
            ?? ''
        );
    }

    /**
     * Resolve a person's name from a relationship.
     */
    protected function personName(
        array $record,
        string $relation
    ): string {
        $person = $this->normalizeRecord(
            data_get($record, $relation, [])
        );

        return $this->personDisplayName($person);
    }

    /**
     * Resolve a person's display name.
     */
    protected function personDisplayName(array $person): string
    {
        if (! empty($person['name'])) {
            return (string) $person['name'];
        }

        $name = trim(
            (string) ($person['first_name'] ?? '')
            . ' '
            . (string) ($person['last_name'] ?? '')
        );

        return $name !== ''
            ? $name
            : (string) ($person['email'] ?? '');
    }

    /**
     * Format date values.
     */
    protected function formatDate(mixed $date): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            return Carbon::parse($date)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    /**
     * Format labels for readability.
     */
    protected function formatLabel(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return ucfirst(
            str_replace(
                ['_', '-'],
                ' ',
                strtolower((string) $value)
            )
        );
    }
}