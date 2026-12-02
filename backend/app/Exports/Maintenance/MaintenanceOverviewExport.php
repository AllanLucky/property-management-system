<?php

namespace App\Exports\Maintenance;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MaintenanceOverviewExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * Report data.
     *
     * @var array<string, mixed>
     */
    protected array $report;

    /**
     * Create a new export instance.
     *
     * @param array<string, mixed>|Arrayable $report
     */
    public function __construct(array|Arrayable $report = [])
    {
        $this->report = $this->normalize($report);
    }

    /**
     * Return export rows.
     */
    public function array(): array
    {
        $rows = [];

        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'GENERAL SUMMARY',
            $this->report['summary'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Assignment Summary
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'ASSIGNMENT SUMMARY',
            $this->report['assignments'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Emergency Summary
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'EMERGENCY SUMMARY',
            $this->report['emergencies'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Financial Summary
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'FINANCIAL SUMMARY',
            $this->report['financial'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Priority Distribution
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'PRIORITY DISTRIBUTION',
            $this->report['priority_distribution'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Status Distribution
        |--------------------------------------------------------------------------
        */

        $this->appendSection(
            $rows,
            'STATUS DISTRIBUTION',
            $this->report['status_distribution'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Category Breakdown
        |--------------------------------------------------------------------------
        */

        $this->appendRecords(
            $rows,
            'CATEGORY BREAKDOWN',
            $this->report['categories'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Recent Maintenance Requests
        |--------------------------------------------------------------------------
        */

        $this->appendRecords(
            $rows,
            'RECENT MAINTENANCE REQUESTS',
            $this->report['recent_requests'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Top Properties
        |--------------------------------------------------------------------------
        */

        $this->appendRecords(
            $rows,
            'TOP PROPERTIES',
            $this->report['top_properties'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Monthly Trends
        |--------------------------------------------------------------------------
        */

        $this->appendRecords(
            $rows,
            'MONTHLY TRENDS',
            $this->report['monthly_trends'] ?? []
        );

        return $rows;
    }

    /**
     * Define spreadsheet headings.
     */
    public function headings(): array
    {
        return [
            'Section',
            'Metric',
            'Value',
            'Additional Information',
        ];
    }

    /**
     * Append a summary section.
     *
     * @param array<int, array<int, mixed>> $rows
     * @param array<string, mixed>|Collection $data
     */
    protected function appendSection(
        array &$rows,
        string $section,
        mixed $data
    ): void {
        $data = $this->normalize($data);

        if (empty($data)) {
            return;
        }

        foreach ($data as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $rows[] = [
                    $section,
                    $this->formatLabel((string) $key),
                    $this->extractValue($value),
                    $this->extractAdditionalInformation($value),
                ];

                continue;
            }

            $rows[] = [
                $section,
                $this->formatLabel((string) $key),
                $this->formatValue($value),
                '',
            ];
        }
    }

    /**
     * Append a collection of report records.
     *
     * @param array<int, array<int, mixed>> $rows
     */
    protected function appendRecords(
        array &$rows,
        string $section,
        mixed $records
    ): void {
        $records = $this->normalize($records);

        if (empty($records)) {
            return;
        }

        foreach ($records as $index => $record) {
            $record = $this->normalize($record);

            if (empty($record)) {
                continue;
            }

            $firstColumn = $record['name']
                ?? $record['title']
                ?? $record['reference']
                ?? $record['label']
                ?? (is_numeric($index) ? 'Record ' . ($index + 1) : $index);

            $value = $record['total']
                ?? $record['count']
                ?? $record['requests_count']
                ?? $record['total_requests']
                ?? $record['amount']
                ?? $record['value']
                ?? '';

            $additional = $this->formatAdditionalInformation($record, [
                'name',
                'title',
                'reference',
                'label',
                'total',
                'count',
                'requests_count',
                'total_requests',
                'amount',
                'value',
            ]);

            $rows[] = [
                $section,
                $this->formatLabel((string) $firstColumn),
                $this->formatValue($value),
                $additional,
            ];
        }
    }

    /**
     * Normalize supported data types into an array.
     */
    protected function normalize(mixed $data): array
    {
        if ($data instanceof Collection) {
            return $data->toArray();
        }

        if ($data instanceof Arrayable) {
            return $data->toArray();
        }

        if (is_object($data)) {
            return method_exists($data, 'toArray')
                ? $data->toArray()
                : (array) $data;
        }

        if (! is_array($data)) {
            return [];
        }

        return $data;
    }

    /**
     * Extract a displayable value from a nested record.
     */
    protected function extractValue(mixed $value): string|int|float
    {
        $value = $this->normalize($value);

        foreach (['total', 'count', 'amount', 'value', 'percentage'] as $key) {
            if (isset($value[$key]) && is_scalar($value[$key])) {
                return $value[$key];
            }
        }

        return '';
    }

    /**
     * Extract additional information from a nested record.
     */
    protected function extractAdditionalInformation(mixed $value): string
    {
        $value = $this->normalize($value);

        return $this->formatAdditionalInformation($value, [
            'total',
            'count',
            'amount',
            'value',
            'percentage',
        ]);
    }

    /**
     * Format remaining record fields.
     */
    protected function formatAdditionalInformation(
        array $record,
        array $excluded = []
    ): string {
        $details = [];

        foreach ($record as $key => $value) {
            if (in_array($key, $excluded, true)) {
                continue;
            }

            if (is_array($value) || is_object($value)) {
                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $details[] = $this->formatLabel((string) $key)
                . ': '
                . $this->formatValue($value);
        }

        return implode(' | ', $details);
    }

    /**
     * Format spreadsheet labels.
     */
    protected function formatLabel(string $label): string
    {
        return ucfirst(
            str_replace(
                ['_', '-'],
                ' ',
                $label
            )
        );
    }

    /**
     * Format spreadsheet values.
     */
    protected function formatValue(mixed $value): string|int|float
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if ($value === null) {
            return '';
        }

        if (is_scalar($value)) {
            return $value;
        }

        return '';
    }
}