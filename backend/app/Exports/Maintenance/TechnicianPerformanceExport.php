<?php

namespace App\Exports\Maintenance;

use Illuminate\Contracts\Arrayable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TechnicianPerformanceExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * Technician performance records.
     */
    protected array $technicians = [];

    /**
     * Include additional technician details.
     */
    protected bool $includeDetails;

    /**
     * Create a new export instance.
     */
    public function __construct(
        mixed $technicians = [],
        bool $includeDetails = true
    ) {
        $this->technicians = $this->normalizeRecords($technicians);
        $this->includeDetails = $includeDetails;
    }

    /**
     * Return spreadsheet rows.
     */
    public function array(): array
    {
        return array_map(
            fn (array $technician): array => $this->mapTechnician($technician),
            $this->technicians
        );
    }

    /**
     * Define spreadsheet headings.
     */
    public function headings(): array
    {
        $headings = [
            'Technician ID',
            'Technician Name',
            'Email',
            'Phone',
            'Total Assignments',
            'Pending Assignments',
            'Assigned Assignments',
            'In Progress Assignments',
            'Completed Assignments',
            'On Hold Assignments',
            'Cancelled Assignments',
            'Overdue Assignments',
            'Completion Rate (%)',
            'Average Resolution Time (Hours)',
        ];

        if ($this->includeDetails) {
            $headings[] = 'Total Maintenance Requests';
            $headings[] = 'Last Assignment Date';
            $headings[] = 'Last Completion Date';
            $headings[] = 'Performance Rating';
        }

        return $headings;
    }

    /**
     * Map one technician performance record.
     */
    protected function mapTechnician(array $record): array
    {
        $technician = $this->normalizeRecord(
            $record['technician'] ?? []
        );

        $total = (int) $this->firstValue($record, [
            'total_assignments',
            'assignments_count',
            'total',
        ], 0);

        $completed = (int) $this->firstValue($record, [
            'completed_assignments',
            'completed',
        ], 0);

        $completionRate = $this->firstValue($record, [
            'completion_rate',
            'completion_percentage',
        ], $total > 0 ? round(($completed / $total) * 100, 2) : 0);

        $row = [
            $this->firstValue($record, ['technician_id', 'id'], $technician['id'] ?? ''),
            $this->personName($technician, $record),
            $technician['email'] ?? $record['email'] ?? '',
            $technician['phone'] ?? $record['phone'] ?? '',
            $total,
            $this->firstValue($record, ['pending_assignments', 'pending'], 0),
            $this->firstValue($record, ['assigned_assignments', 'assigned'], 0),
            $this->firstValue($record, ['in_progress_assignments', 'in_progress'], 0),
            $completed,
            $this->firstValue($record, ['on_hold_assignments', 'on_hold'], 0),
            $this->firstValue($record, ['cancelled_assignments', 'cancelled'], 0),
            $this->firstValue($record, ['overdue_assignments', 'overdue'], 0),
            $this->formatNumber($completionRate),
            $this->formatNumber($this->firstValue($record, [
                'average_resolution_hours',
                'average_resolution_time_hours',
                'average_resolution_time',
            ], 0)),
        ];

        if ($this->includeDetails) {
            $row[] = $this->firstValue($record, [
                'total_maintenance_requests',
                'maintenance_requests_count',
            ], '');

            $row[] = $this->formatDate($this->firstValue($record, [
                'last_assignment_at',
                'last_assigned_at',
            ]));

            $row[] = $this->formatDate($this->firstValue($record, [
                'last_completed_at',
                'last_completion_at',
            ]));

            $row[] = $this->firstValue($record, [
                'performance_rating',
                'rating',
            ], '');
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

        if (
            $records instanceof LengthAwarePaginator ||
            $records instanceof Paginator
        ) {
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
     * Normalize one record.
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
     * Resolve the first available value from a list of keys.
     */
    protected function firstValue(
        array $record,
        array $keys,
        mixed $default = ''
    ): mixed {
        foreach ($keys as $key) {
            $value = data_get($record, $key);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    /**
     * Resolve technician's display name.
     */
    protected function personName(
        array $technician,
        array $record
    ): string {
        if (! empty($technician['name'])) {
            return (string) $technician['name'];
        }

        $name = trim(
            (string) ($technician['first_name'] ?? '')
            . ' '
            . (string) ($technician['last_name'] ?? '')
        );

        if ($name !== '') {
            return $name;
        }

        return (string) (
            $record['technician_name']
            ?? $record['name']
            ?? $technician['email']
            ?? ''
        );
    }

    /**
     * Format numeric values.
     */
    protected function formatNumber(mixed $value): float
    {
        return is_numeric($value)
            ? round((float) $value, 2)
            : 0.0;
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
}