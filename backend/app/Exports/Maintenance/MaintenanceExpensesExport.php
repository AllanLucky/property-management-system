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

class MaintenanceExpensesExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * Expense records.
     */
    protected array $expenses = [];

    /**
     * Whether detailed information should be included.
     */
    protected bool $includeDetails;

    /**
     * Whether approval information should be included.
     */
    protected bool $includeApproval;

    /**
     * Create a new export instance.
     */
    public function __construct(
        mixed $expenses = [],
        bool $includeDetails = true,
        bool $includeApproval = true
    ) {
        $this->expenses = $this->normalizeRecords($expenses);
        $this->includeDetails = $includeDetails;
        $this->includeApproval = $includeApproval;
    }

    /**
     * Return spreadsheet rows.
     */
    public function array(): array
    {
        return array_map(
            fn (array $expense): array => $this->mapExpense($expense),
            $this->expenses
        );
    }

    /**
     * Define spreadsheet headings.
     */
    public function headings(): array
    {
        $headings = [
            'Expense ID',
            'Expense Reference',
            'Maintenance Request Reference',
            'Maintenance Request Title',
            'Property',
            'Apartment',
            'Unit',
            'Category',
            'Expense Description',
            'Amount',
            'Currency',
            'Payment Status',
            'Expense Date',
            'Recorded By',
        ];

        if ($this->includeApproval) {
            $headings[] = 'Approval Status';
            $headings[] = 'Approved By';
            $headings[] = 'Approved At';
        }

        if ($this->includeDetails) {
            $headings[] = 'Supplier';
            $headings[] = 'Invoice Number';
            $headings[] = 'Payment Reference';
            $headings[] = 'Payment Date';
            $headings[] = 'Notes';
            $headings[] = 'Created At';
            $headings[] = 'Updated At';
        }

        return $headings;
    }

    /**
     * Map one expense into a spreadsheet row.
     */
    protected function mapExpense(array $expense): array
    {
        $request = $this->normalizeRecord(
            $expense['maintenance_request'] ?? []
        );

        $recordedBy = $this->normalizeRecord(
            $expense['recorded_by'] ?? $expense['creator'] ?? []
        );

        $approvedBy = $this->normalizeRecord(
            $expense['approved_by'] ?? []
        );

        $row = [
            $this->value($expense, 'id'),
            $this->value($expense, 'reference'),
            $this->value($request, 'reference'),
            $this->value($request, 'title'),
            $this->relationName($expense, 'property', $request),
            $this->relationName($expense, 'apartment', $request),
            $this->relationName($expense, 'unit', $request),
            $this->relationName($expense, 'category'),
            $this->value($expense, 'description'),
            $this->value($expense, 'amount', 0),
            $this->value($expense, 'currency', 'KES'),
            $this->formatLabel(
                $this->value($expense, 'payment_status')
            ),
            $this->formatDate(
                $this->value($expense, 'expense_date')
            ),
            $this->personDisplayName($recordedBy),
        ];

        if ($this->includeApproval) {
            $row[] = $this->approvalStatus($expense);
            $row[] = $this->personDisplayName($approvedBy);
            $row[] = $this->formatDate(
                $this->value($expense, 'approved_at')
            );
        }

        if ($this->includeDetails) {
            $row[] = $this->value($expense, 'supplier');
            $row[] = $this->value($expense, 'invoice_number');
            $row[] = $this->value($expense, 'payment_reference');
            $row[] = $this->formatDate(
                $this->value($expense, 'payment_date')
            );
            $row[] = $this->value($expense, 'notes');
            $row[] = $this->formatDate(
                $this->value($expense, 'created_at')
            );
            $row[] = $this->formatDate(
                $this->value($expense, 'updated_at')
            );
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
         * Support report service response structures:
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
     * Resolve a relationship display name.
     *
     * Expense-level relationships take precedence. If they are absent,
     * the related maintenance request is checked.
     */
    protected function relationName(
        array $expense,
        string $relation,
        array $request = []
    ): string {
        $related = data_get($expense, $relation);

        if (empty($related)) {
            $related = data_get($request, $relation);
        }

        $related = $this->normalizeRecord($related ?? []);

        return (string) (
            $related['name']
            ?? $related['title']
            ?? $related['reference']
            ?? ''
        );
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
     * Resolve approval status.
     */
    protected function approvalStatus(array $expense): string
    {
        if (array_key_exists('is_approved', $expense)) {
            return filter_var(
                $expense['is_approved'],
                FILTER_VALIDATE_BOOLEAN
            ) ? 'Approved' : 'Pending';
        }

        if (! empty($expense['approved_at'])) {
            return 'Approved';
        }

        return $this->formatLabel(
            $this->value($expense, 'approval_status', 'Pending')
        );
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
     * Format labels for spreadsheet readability.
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