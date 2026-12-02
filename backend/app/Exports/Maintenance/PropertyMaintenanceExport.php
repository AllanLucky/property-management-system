<?php

namespace App\Exports\Maintenance;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PropertyMaintenanceExport implements
    FromArray,
    WithHeadings,
    WithColumnWidths,
    WithColumnFormatting,
    WithStyles,
    WithEvents
{
    protected array $properties = [];

    protected bool $includeDetails;

    protected bool $includeFinancial;

    public function __construct(
        mixed $properties = [],
        bool $includeDetails = true,
        bool $includeFinancial = false
    ) {
        $this->properties = $this->normalizeRecords($properties);
        $this->includeDetails = $includeDetails;
        $this->includeFinancial = $includeFinancial;
    }

    /**
     * Export property maintenance records.
     */
    public function array(): array
    {
        return array_map(
            fn (array $property): array => $this->mapProperty($property),
            $this->properties
        );
    }

    /**
     * Spreadsheet headings.
     */
    public function headings(): array
    {
        $headings = [
            'Property ID',
            'Property Name',
            'Property Code',
            'Property Type',
            'Location',
            'Total Maintenance Requests',
            'Pending Requests',
            'Approved Requests',
            'Assigned Requests',
            'In Progress Requests',
            'On Hold Requests',
            'Completed Requests',
            'Rejected Requests',
            'Cancelled Requests',
            'Emergency Requests',
            'Overdue Requests',
            'Completion Rate (%)',
            'Average Resolution Time (Hours)',
        ];

        if ($this->includeFinancial) {
            $headings = array_merge($headings, [
                'Estimated Maintenance Cost',
                'Actual Maintenance Cost',
                'Total Expenses',
                'Outstanding Expenses',
                'Currency',
            ]);
        }

        if ($this->includeDetails) {
            $headings = array_merge($headings, [
                'Total Apartments',
                'Total Units',
                'Last Maintenance Request',
                'Last Completed Maintenance',
            ]);
        }

        return $headings;
    }

    /**
     * Configure readable column widths.
     */
    public function columnWidths(): array
    {
        $widths = [
            'A' => 13,
            'B' => 32,
            'C' => 20,
            'D' => 19,
            'E' => 45,
        ];

        foreach ($this->headings() as $index => $heading) {
            $columnNumber = $index + 1;

            if ($columnNumber <= 5) {
                continue;
            }

            $column = Coordinate::stringFromColumnIndex($columnNumber);
            $heading = strtolower($heading);

            if (
                str_contains($heading, 'average resolution') ||
                str_contains($heading, 'total maintenance requests')
            ) {
                $widths[$column] = 24;
            } elseif (
                str_contains($heading, 'requests')
            ) {
                $widths[$column] = 18;
            } elseif (
                str_contains($heading, 'apartments') ||
                str_contains($heading, 'units') ||
                str_contains($heading, 'expenses')
            ) {
                $widths[$column] = 20;
            } elseif (
                str_contains($heading, 'currency') ||
                str_contains($heading, 'completion rate')
            ) {
                $widths[$column] = 17;
            } elseif (str_contains($heading, 'last ')) {
                $widths[$column] = 25;
            } elseif (str_contains($heading, 'cost')) {
                $widths[$column] = 22;
            } else {
                $widths[$column] = 18;
            }
        }

        return $widths;
    }

    /**
     * Apply proper number formats to numeric columns.
     */
    public function columnFormats(): array
    {
        $formats = [];

        foreach ($this->headings() as $index => $heading) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $heading = strtolower($heading);

            if (
                str_contains($heading, 'total maintenance requests') ||
                str_contains($heading, 'pending requests') ||
                str_contains($heading, 'approved requests') ||
                str_contains($heading, 'assigned requests') ||
                str_contains($heading, 'in progress requests') ||
                str_contains($heading, 'on hold requests') ||
                str_contains($heading, 'completed requests') ||
                str_contains($heading, 'rejected requests') ||
                str_contains($heading, 'cancelled requests') ||
                str_contains($heading, 'emergency requests') ||
                str_contains($heading, 'overdue requests') ||
                str_contains($heading, 'total apartments') ||
                str_contains($heading, 'total units')
            ) {
                $formats[$column] = '#,##0';
            } elseif (
                str_contains($heading, 'cost') ||
                str_contains($heading, 'expenses') ||
                str_contains($heading, 'average resolution')
            ) {
                $formats[$column] = '#,##0.00';
            } elseif (str_contains($heading, 'completion rate')) {
                $formats[$column] = '0.00"%"';
            }
        }

        return $formats;
    }

    /**
     * Apply readable heading styles.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => [
                        'rgb' => '17365D',
                    ],
                    'size' => 10,
                    'name' => 'Arial',
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => 'DCEAF7',
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                    'shrinkToFit' => false,
                ],
            ],
        ];
    }

    /**
     * Configure professional page layout and formatting.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                $headings = $this->headings();

                $lastColumn = Coordinate::stringFromColumnIndex(
                    count($headings)
                );

                $lastRow = max(1, $sheet->getHighestRow());

                /*
                |--------------------------------------------------------------------------
                | Page Setup
                |--------------------------------------------------------------------------
                */

                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(PageSetup::PAPERSIZE_A3)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setFitToPage(true)
                    ->setHorizontalCentered(false)
                    ->setRowsToRepeatAtTopByStartAndEnd(1, 1);

                $sheet->getPageMargins()
                    ->setTop(0.30)
                    ->setRight(0.20)
                    ->setLeft(0.20)
                    ->setBottom(0.30)
                    ->setHeader(0.10)
                    ->setFooter(0.10);

                /*
                |--------------------------------------------------------------------------
                | Default Font and Alignment
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle(
                    "A1:{$lastColumn}{$lastRow}"
                )->getFont()
                    ->setName('Arial')
                    ->setSize(9)
                    ->getColor()
                    ->setRGB('263238');

                $sheet->getStyle(
                    "A1:{$lastColumn}{$lastRow}"
                )->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);

                /*
                |--------------------------------------------------------------------------
                | Header Styling
                |--------------------------------------------------------------------------
                |
                | Light blue background and dark text improve contrast.
                | Increased row height allows long headings to wrap.
                |--------------------------------------------------------------------------
                */

                $headerRange = "A1:{$lastColumn}1";

                $sheet->getStyle($headerRange)->applyFromArray([
                    'font' => [
                        'name' => 'Arial',
                        'bold' => true,
                        'size' => 10,
                        'color' => [
                            'rgb' => '#17365D',
                        ],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => [
                            'rgb' => '#FFFFFF',
                        ],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                        'shrinkToFit' => false,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => [
                                'rgb' => 'A9BED3',
                            ],
                        ],
                        'bottom' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color' => [
                                'rgb' => '527DA5',
                            ],
                        ],
                    ],
                ]);

                // More vertical space for multi-line headings.
                $sheet->getRowDimension(1)->setRowHeight(65);

                /*
                |--------------------------------------------------------------------------
                | Data Rows
                |--------------------------------------------------------------------------
                */

                if ($lastRow > 1) {
                    $sheet->getStyle(
                        "A2:{$lastColumn}{$lastRow}"
                    )->getAlignment()
                        ->setWrapText(true)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    for ($row = 2; $row <= $lastRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(32);

                        // Alternating row backgrounds.
                        if ($row % 2 === 0) {
                            $sheet->getStyle(
                                "A{$row}:{$lastColumn}{$row}"
                            )->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('F3F6FA');
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Column Alignment
                |--------------------------------------------------------------------------
                */

                foreach ($headings as $index => $heading) {
                    $column = Coordinate::stringFromColumnIndex($index + 1);
                    $normalizedHeading = strtolower($heading);

                    $isNumericCount =
                        str_contains($normalizedHeading, 'requests') ||
                        str_contains($normalizedHeading, 'apartments') ||
                        str_contains($normalizedHeading, 'units') ||
                        str_contains($normalizedHeading, 'completion rate') ||
                        str_contains($normalizedHeading, 'resolution time');

                    $isFinancial =
                        str_contains($normalizedHeading, 'cost') ||
                        str_contains($normalizedHeading, 'expenses');

                    if ($lastRow < 2) {
                        continue;
                    }

                    if ($index === 0 || $isNumericCount) {
                        $sheet->getStyle(
                            "{$column}2:{$column}{$lastRow}"
                        )->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    } elseif ($isFinancial) {
                        $sheet->getStyle(
                            "{$column}2:{$column}{$lastRow}"
                        )->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    } else {
                        $sheet->getStyle(
                            "{$column}2:{$column}{$lastRow}"
                        )->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Table Borders
                |--------------------------------------------------------------------------
                */

                $sheet->getStyle(
                    "A1:{$lastColumn}{$lastRow}"
                )->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_HAIR)
                    ->getColor()
                    ->setRGB('D5DEE8');

                /*
                |--------------------------------------------------------------------------
                | Freeze Header and Add Filters
                |--------------------------------------------------------------------------
                */

                $sheet->freezePane('A2');

                if ($lastRow > 1) {
                    $sheet->setAutoFilter(
                        "A1:{$lastColumn}{$lastRow}"
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Print Settings
                |--------------------------------------------------------------------------
                */

                $sheet->getPageSetup()
                    ->setPrintArea("A1:{$lastColumn}{$lastRow}");

                $sheet->getHeaderFooter()
                    ->setOddHeader('&C&B PROPERTY MAINTENANCE REPORT');

                $sheet->getHeaderFooter()
                    ->setOddFooter(
                        '&L EstateKenya Property Management' .
                        '&RPage &P of &N'
                    );

                $sheet->setSelectedCell('A1');
            },
        ];
    }

    /**
     * Map one property report record to spreadsheet columns.
     */
    protected function mapProperty(array $record): array
    {
        $property = $this->normalizeRecord(
            $record['property'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Property Information
        |--------------------------------------------------------------------------
        */

        $propertyId = $this->firstValue($record, [
            'property_id',
            'property.id',
            'id',
        ], $property['id'] ?? '');

        $propertyName = $this->firstValue($record, [
            'property_name',
            'property.title',
            'property.name',
            'title',
            'name',
        ], '');

        if ($propertyName === '') {
            $propertyName = $this->firstValue($property, [
                'title',
                'name',
            ], '');
        }

        $propertyCode = $this->firstValue($record, [
            'property_code',
            'property.property_code',
            'property.code',
            'property.code_number',
        ], '');

        if ($propertyCode === '') {
            $propertyCode = $this->firstValue($property, [
                'property_code',
                'code',
                'code_number',
            ], '');
        }

        $propertyType = $this->firstValue($record, [
            'property_type.name',
            'property_type.title',
            'property.property_type.name',
            'property.property_type.title',
            'property.propertyType.name',
            'property.propertyType.title',
            'property.type.name',
            'property.type.title',
            'property_type',
            'property.type',
            'type.name',
            'type',
        ], '');

        if ($propertyType === '') {
            $propertyType = $this->firstValue($property, [
                'property_type.name',
                'property_type.title',
                'propertyType.name',
                'propertyType.title',
                'type.name',
                'type.title',
                'property_type',
                'type',
            ], '');
        }

        /*
        |--------------------------------------------------------------------------
        | Maintenance Statistics
        |--------------------------------------------------------------------------
        */

        $total = (int) $this->firstValue($record, [
            'total',
            'total_requests',
            'total_maintenance_requests',
            'requests_count',
            'maintenance_requests_count',
        ], 0);

        $pending = $this->statusCount($record, 'pending');
        $approved = $this->statusCount($record, 'approved');
        $assigned = $this->statusCount($record, 'assigned');
        $inProgress = $this->statusCount($record, 'in_progress');
        $onHold = $this->statusCount($record, 'on_hold');
        $completed = $this->statusCount($record, 'completed');
        $rejected = $this->statusCount($record, 'rejected');
        $cancelled = $this->statusCount($record, 'cancelled');

        $emergency = $this->firstValue($record, [
            'emergency_requests',
            'emergencies_count',
            'emergency_count',
            'counts.emergency',
            'statistics.emergency',
        ], 0);

        $overdue = $this->firstValue($record, [
            'overdue_requests',
            'overdue',
            'overdue_count',
            'counts.overdue',
            'statistics.overdue',
        ], 0);

        $completionRate = $this->firstValue($record, [
            'completion_rate',
            'completion_percentage',
        ]);

        if ($completionRate === '') {
            $completionRate = $total > 0
                ? round(($completed / $total) * 100, 2)
                : 0;
        }

        /*
        |--------------------------------------------------------------------------
        | Main Export Row
        |--------------------------------------------------------------------------
        */

        $row = [
            $propertyId,
            $this->resolveText($propertyName),
            $this->resolveText($propertyCode),
            $this->resolveText($propertyType),
            $this->resolveLocation($record, $property),

            $total,
            $pending,
            $approved,
            $assigned,
            $inProgress,
            $onHold,
            $completed,
            $rejected,
            $cancelled,
            (int) $emergency,
            (int) $overdue,

            $this->formatNumber($completionRate),

            $this->formatNumber($this->firstValue($record, [
                'average_resolution_hours',
                'average_resolution_time_hours',
                'average_resolution_time',
                'statistics.average_resolution_hours',
            ], 0)),
        ];

        /*
        |--------------------------------------------------------------------------
        | Financial Information
        |--------------------------------------------------------------------------
        */

        if ($this->includeFinancial) {
            $row[] = $this->formatNumber($this->firstValue($record, [
                'estimated_cost',
                'total_estimated_cost',
                'financial.estimated_cost',
            ], 0));

            $row[] = $this->formatNumber($this->firstValue($record, [
                'actual_cost',
                'total_actual_cost',
                'maintenance_cost',
                'total_cost',
                'financial.actual_cost',
                'financial.total_cost',
            ], 0));

            $row[] = $this->formatNumber($this->firstValue($record, [
                'total_expenses',
                'expenses_total',
                'financial.total_expenses',
            ], 0));

            $row[] = $this->formatNumber($this->firstValue($record, [
                'outstanding_expenses',
                'unpaid_expenses',
                'financial.outstanding_expenses',
            ], 0));

            $row[] = $this->resolveText(
                $this->firstValue($record, [
                    'currency',
                    'financial.currency',
                ], 'KES')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Additional Property Details
        |--------------------------------------------------------------------------
        */

        if ($this->includeDetails) {
            $row[] = $this->firstValue($record, [
                'apartments_count',
                'total_apartments',
                'property.apartments_count',
            ], '');

            $row[] = $this->firstValue($record, [
                'units_count',
                'total_units',
                'property.units_count',
            ], '');

            $row[] = $this->formatDate($this->firstValue($record, [
                'last_request_at',
                'last_maintenance_request_at',
            ]));

            $row[] = $this->formatDate($this->firstValue($record, [
                'last_completed_at',
                'last_maintenance_completed_at',
            ]));
        }

        return $row;
    }

    /**
     * Resolve a maintenance request status count.
     */
    protected function statusCount(array $record, string $status): int
    {
        $keys = [
            "{$status}_requests",
            "{$status}_count",
            "counts.{$status}",
            "status_counts.{$status}",
            "requests_by_status.{$status}",
            "status_breakdown.{$status}",
            "statistics.{$status}",
            $status,
        ];

        $value = $this->firstValue($record, $keys, null);

        if ($value !== null) {
            return (int) $value;
        }

        $requests = $this->normalizeRecords(
            $record['requests'] ?? []
        );

        if ($requests !== []) {
            return count(array_filter(
                $requests,
                fn (array $request): bool =>
                    strtolower((string) ($request['status'] ?? '')) === $status
            ));
        }

        return 0;
    }

    /**
     * Normalize report data into a list of property records.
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

        if (
            array_key_exists('data', $records) &&
            (
                is_array($records['data']) ||
                $records['data'] instanceof Collection ||
                $records['data'] instanceof Arrayable
            )
        ) {
            $records = $records['data'];
        }

        if (
            isset($records['property_id']) ||
            isset($records['property'])
        ) {
            $records = [$records];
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
     * Normalize one record.
     */
    protected function normalizeRecord(mixed $record): array
    {
        if ($record instanceof JsonResource) {
            $record = $record->resolve();
        }

        if (
            $record instanceof Model ||
            $record instanceof Arrayable
        ) {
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
     * Return the first non-empty value from a set of keys.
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
     * Convert a scalar or related model value into readable text.
     */
    protected function resolveText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if ($value instanceof Model || $value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif (is_object($value)) {
            $value = method_exists($value, 'toArray')
                ? $value->toArray()
                : (array) $value;
        }

        if (is_array($value)) {
            foreach ([
                'name',
                'title',
                'label',
                'code',
                'value',
            ] as $key) {
                if (
                    isset($value[$key]) &&
                    is_scalar($value[$key])
                ) {
                    return (string) $value[$key];
                }
            }
        }

        return '';
    }

    /**
     * Resolve the complete property location.
     */
    protected function resolveLocation(
        array $record,
        array $property
    ): string {
        $fullLocation = $this->firstValue($record, [
            'property.location.full_location',
            'property.location.fullLocation',
            'property.full_location',
            'full_location',
        ], '');

        if ($fullLocation === '') {
            $fullLocation = $this->firstValue($property, [
                'location.full_location',
                'location.fullLocation',
                'full_location',
            ], '');
        }

        if ($fullLocation !== '') {
            return $this->resolveText($fullLocation);
        }

        $address = $this->firstValue($record, [
            'property.location.street_address',
            'property.location.address',
            'property.street_address',
            'property.address',
            'address',
        ], '');

        if ($address === '') {
            $address = $this->firstValue($property, [
                'location.street_address',
                'location.address',
                'street_address',
                'address',
            ], '');
        }

        $parts = [];

        if ($address !== '') {
            $parts[] = $this->resolveText($address);
        }

        $locationParts = [
            'area.name',
            'city.name',
            'county.name',
            'region.name',
            'country.name',
        ];

        foreach ($locationParts as $path) {
            $value = $this->firstValue($property, [
                "location.{$path}",
                $path,
            ], '');

            if ($value !== '') {
                $text = $this->resolveText($value);

                if ($text !== '' && ! in_array($text, $parts, true)) {
                    $parts[] = $text;
                }
            }
        }

        if ($parts === []) {
            foreach ([
                'area_name',
                'city_name',
                'county_name',
                'region_name',
                'country_name',
            ] as $field) {
                $value = $this->firstValue($property, [
                    "location.{$field}",
                    $field,
                ], '');

                if ($value !== '') {
                    $parts[] = $this->resolveText($value);
                }
            }
        }

        return implode(', ', array_unique($parts));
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
     * Format dates safely.
     */
    protected function formatDate(mixed $date): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            return Carbon::parse($date)->format('d M Y, H:i');
        } catch (\Throwable) {
            return (string) $date;
        }
    }
}
