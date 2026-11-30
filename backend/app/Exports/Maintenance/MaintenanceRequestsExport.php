<?php

namespace App\Exports\Maintenance;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MaintenanceRequestsExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * Normalized maintenance request records.
     */
    protected array $requests = [];

    /**
     * Whether financial information should be included.
     */
    protected bool $includeFinancial;

    /**
     * Whether additional request details should be included.
     */
    protected bool $includeDetails;

    /**
     * Create a new export instance.
     */
    public function __construct(
        mixed $requests = [],
        bool $includeFinancial = false,
        bool $includeDetails = true
    ) {
        $this->requests = $this->normalizeRecords($requests);

        $this->includeFinancial = $includeFinancial;
        $this->includeDetails = $includeDetails;
    }

    /**
     * Return spreadsheet rows.
     */
    public function array(): array
    {
        return array_map(
            fn (array $request): array => $this->mapRequest($request),
            $this->requests
        );
    }

    /**
     * Return spreadsheet headings.
     */
    public function headings(): array
    {
        $headings = [
            'Reference',
            'Title',
            'Description',
            'Category',
            'Priority',
            'Status',
            'Emergency',
            'Property',
            'Apartment',
            'Unit',
            'Tenant',
            'Reported By',
            'Approved By',
            'Assigned By',
            'Technician(s)',
            'Scheduled At',
            'Started At',
            'Completed At',
            'Created At',
        ];

        if ($this->includeDetails) {
            $headings = array_merge($headings, [
                'Rejection Reason',
                'Cancellation Reason',
                'Notes',
            ]);
        }

        if ($this->includeFinancial) {
            $headings = array_merge($headings, [
                'Estimated Cost',
                'Total Cost',
            ]);
        }

        return $headings;
    }

    /**
     * Map one maintenance request into an export row.
     */
    protected function mapRequest(array $request): array
    {
        $row = [
            $this->value($request, 'reference'),
            $this->value($request, 'title'),
            $this->value($request, 'description'),

            $this->relationName($request, 'category'),

            $this->formatLabel(
                $this->value($request, 'priority')
            ),

            $this->formatLabel(
                $this->value($request, 'status')
            ),

            $this->yesNo(
                $this->value($request, 'is_emergency')
            ),

            $this->relationName($request, 'property'),
            $this->relationName($request, 'apartment'),
            $this->relationName($request, 'unit'),

            $this->personName($request, 'tenant'),
            $this->personName($request, 'reporter'),
            $this->personName($request, 'approver'),
            $this->personName($request, 'assigner'),

            $this->technicians($request),

            $this->formatDate(
                $this->value($request, 'scheduled_at')
            ),

            $this->formatDate(
                $this->value($request, 'started_at')
            ),

            $this->formatDate(
                $this->value($request, 'completed_at')
            ),

            $this->formatDate(
                $this->value($request, 'created_at')
            ),
        ];

        if ($this->includeDetails) {
            $row[] = $this->value(
                $request,
                'rejection_reason'
            );

            $row[] = $this->value(
                $request,
                'cancellation_reason'
            );

            $row[] = $this->value(
                $request,
                'notes'
            );
        }

        if ($this->includeFinancial) {
            $row[] = $this->value(
                $request,
                'estimated_cost',
                0
            );

            $row[] = $this->value(
                $request,
                'total_cost',
                0
            );
        }

        return $row;
    }

    /**
     * Normalize supported data structures into an array of records.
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
         * Support report response structures:
         *
         * [
         *     'data' => [...],
         *     'summary' => [...],
         *     'pagination' => [...]
         * ]
         */
        if (
            isset($records['data']) &&
            is_array($records['data'])
        ) {
            $records = $records['data'];
        }

        $normalized = [];

        foreach ($records as $record) {
            $item = $this->normalizeRecord($record);

            if ($item !== []) {
                $normalized[] = $item;
            }
        }

        return array_values($normalized);
    }

    /**
     * Normalize an individual record.
     */
    protected function normalizeRecord(mixed $record): array
    {
        if ($record instanceof JsonResource) {
            $record = $record->resolve();
        }

        if ($record instanceof Model ||
            $record instanceof Arrayable) {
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
     * Retrieve a field value.
     */
    protected function value(
        array $record,
        string $key,
        mixed $default = ''
    ): mixed {
        return data_get($record, $key, $default) ?? $default;
    }

    /**
     * Resolve a related model's display name.
     */
    protected function relationName(
        array $record,
        string $relation
    ): string {
        $value = data_get($record, $relation);

        if (is_string($value) || is_numeric($value)) {
            return (string) $value;
        }

        if ($value instanceof Model ||
            $value instanceof Arrayable) {
            $value = $value->toArray();
        }

        if (is_object($value)) {
            $value = (array) $value;
        }

        if (! is_array($value)) {
            return '';
        }

        return (string) (
            $value['name']
            ?? $value['title']
            ?? $value['reference']
            ?? ''
        );
    }

    /**
     * Resolve a person's display name.
     */
    protected function personName(
        array $record,
        string $relation
    ): string {
        $person = data_get($record, $relation);

        if ($person instanceof Model ||
            $person instanceof Arrayable) {
            $person = $person->toArray();
        }

        if (is_object($person)) {
            $person = (array) $person;
        }

        if (! is_array($person)) {
            return '';
        }

        if (! empty($person['name'])) {
            return (string) $person['name'];
        }

        return trim(
            (string) ($person['first_name'] ?? '')
            . ' '
            . (string) ($person['last_name'] ?? '')
        );
    }

    /**
     * Resolve assigned technicians.
     */
    protected function technicians(array $request): string
    {
        $assignments = data_get(
            $request,
            'assignments',
            []
        );

        if ($assignments instanceof Collection) {
            $assignments = $assignments->all();
        }

        if (! is_array($assignments)) {
            return '';
        }

        $names = [];

        foreach ($assignments as $assignment) {
            if ($assignment instanceof Model ||
                $assignment instanceof Arrayable) {
                $assignment = $assignment->toArray();
            }

            if (is_object($assignment)) {
                $assignment = (array) $assignment;
            }

            if (! is_array($assignment)) {
                continue;
            }

            $technician = $assignment['technician'] ?? null;

            if ($technician instanceof Model ||
                $technician instanceof Arrayable) {
                $technician = $technician->toArray();
            }

            if (is_object($technician)) {
                $technician = (array) $technician;
            }

            if (! is_array($technician)) {
                continue;
            }

            $name = $technician['name'] ?? trim(
                (string) ($technician['first_name'] ?? '')
                . ' '
                . (string) ($technician['last_name'] ?? '')
            );

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return implode(', ', array_unique($names));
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
            return Carbon::parse($date)
                ->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    /**
     * Convert boolean values into Yes/No.
     */
    protected function yesNo(mixed $value): string
    {
        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        ) ? 'Yes' : 'No';
    }

    /**
     * Format status and priority labels.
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
