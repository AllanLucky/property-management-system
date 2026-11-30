<?php

namespace App\Services;

use App\Exports\Maintenance\MaintenanceOverviewExport;
use App\Exports\Maintenance\MaintenanceRequestsExport;
use App\Exports\Maintenance\MaintenanceAssignmentsExport;
use App\Exports\Maintenance\MaintenanceExpensesExport;
use App\Exports\Maintenance\TechnicianPerformanceExport;
use App\Exports\Maintenance\PropertyMaintenanceExport;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MaintenanceReportExportService
{
    protected MaintenanceReportService $reportService;

    private const REPORT_TYPES = [
        'overview',
        'requests',
        'assignments',
        'expenses',
        'technicians',
        'properties',
    ];

    private const EXPORT_FORMATS = [
        'xlsx',
        'csv',
        'pdf',
    ];

    public function __construct(
        MaintenanceReportService $reportService
    ) {
        $this->reportService = $reportService;
    }

    /*
    |--------------------------------------------------------------------------
    | MAIN EXPORT
    |--------------------------------------------------------------------------
    */

    /**
     * Generate and download a maintenance report.
     *
     * @param array<string, mixed> $options
     */
    public function export(array $options): Response
    {
        $reportType = strtolower(
            trim((string) ($options['report_type'] ?? ''))
        );

        $format = strtolower(
            trim((string) ($options['format'] ?? ''))
        );

        $this->validateExportOptions(
            $reportType,
            $format
        );

        $this->authorizeFinancialExport(
            $options,
            $reportType
        );

        $filters = $this->extractFilters($options);

        try {
            /*
            |--------------------------------------------------------------------------
            | Retrieve Report Data
            |--------------------------------------------------------------------------
            */

            $reportData = $this->resolveReportData(
                $reportType,
                $filters,
                $options
            );

            /*
            |--------------------------------------------------------------------------
            | Normalize Report Data
            |--------------------------------------------------------------------------
            */

            $normalizedData = $this->normalizeData(
                $reportData
            );

            /*
            |--------------------------------------------------------------------------
            | Validate Retrieved Data
            |--------------------------------------------------------------------------
            */

            $this->validateReportData(
                $normalizedData,
                $reportType
            );

            /*
            |--------------------------------------------------------------------------
            | Resolve Export Class
            |--------------------------------------------------------------------------
            */

            $export = $this->resolveExport(
                $reportType,
                $normalizedData,
                $options
            );

            /*
            |--------------------------------------------------------------------------
            | Generate Filename
            |--------------------------------------------------------------------------
            */

            $filename = $this->generateFilename(
                $reportType,
                $format
            );

            /*
            |--------------------------------------------------------------------------
            | Resolve Writer
            |--------------------------------------------------------------------------
            */

            $writerType = $this->resolveWriterType(
                $format
            );

            /*
            |--------------------------------------------------------------------------
            | Log Export Preparation
            |--------------------------------------------------------------------------
            */

            $records = $this->extractRecords(
                $normalizedData
            );

            Log::info('Maintenance export data prepared.', [
                'report_type' => $reportType,
                'format' => $format,
                'writer_type' => $writerType,
                'filename' => $filename,
                'export_class' => get_class($export),
                'record_count' => count($records),
                'user_id' => Auth::id(),
                'filters' => $filters,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Generate Download
            |--------------------------------------------------------------------------
            */

            return Excel::download(
                $export,
                $filename,
                $writerType
            );

        } catch (ValidationException $exception) {
            throw $exception;

        } catch (Throwable $exception) {

            Log::error('Maintenance report export failed.', [
                'report_type' => $reportType,
                'format' => $format,
                'user_id' => Auth::id(),
                'filters' => $filters,

                'exception' => $exception->getMessage(),
                'exception_class' => get_class($exception),

                'file' => $exception->getFile(),
                'line' => $exception->getLine(),

                'trace' => $exception->getTraceAsString(),
            ]);

            throw ValidationException::withMessages([
                'export' => [
                    'Unable to generate the maintenance report. Please check the server log for details.',
                ],
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORT DATA
    |--------------------------------------------------------------------------
    */

    /**
     * Retrieve the requested report data.
     *
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $options
     */
    protected function resolveReportData(
        string $reportType,
        array $filters,
        array $options = []
    ): mixed {
        return match ($reportType) {

            'overview' => $this->reportService
                ->getOverviewReport($filters),

            'requests' => $this->reportService
                ->getRequestsReport($filters),

            'assignments' => $this->reportService
                ->getAssignmentsReport($filters),

            'expenses' => $this->reportService
                ->getExpensesReport($filters),

            'technicians' => $this->reportService
                ->getTechniciansReport($filters),

            'properties' => $this->reportService
                ->getPropertiesReport($filters),

            default => throw ValidationException::withMessages([
                'report_type' => [
                    'The selected maintenance report type is not supported.',
                ],
            ]),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT RESOLUTION
    |--------------------------------------------------------------------------
    */

    /**
     * Resolve the dedicated export class.
     *
     * @param array<string, mixed> $options
     */
    protected function resolveExport(
        string $reportType,
        mixed $reportData,
        array $options = []
    ): object {
        $includeDetails = (bool) (
            $options['include_details'] ?? true
        );

        $includeFinancial = (bool) (
            $options['include_financial'] ?? false
        );

        /*
        |--------------------------------------------------------------------------
        | Overview Export
        |--------------------------------------------------------------------------
        */

        if ($reportType === 'overview') {

            $overviewData = is_array($reportData)
                ? $reportData
                : [];

            if (!$includeFinancial) {
                unset($overviewData['financial']);
            }

            return new MaintenanceOverviewExport(
                $overviewData
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Dedicated Report Exports
        |--------------------------------------------------------------------------
        */

        return match ($reportType) {

            'requests' => new MaintenanceRequestsExport(
                $reportData,
                $includeFinancial,
                $includeDetails
            ),

            'assignments' => new MaintenanceAssignmentsExport(
                $reportData,
                $includeDetails,
                $includeFinancial
            ),

            'expenses' => new MaintenanceExpensesExport(
                $reportData,
                $includeDetails,
                (bool) ($options['include_approval'] ?? true)
            ),

            'technicians' => new TechnicianPerformanceExport(
                $reportData,
                $includeDetails
            ),

            'properties' => new PropertyMaintenanceExport(
                $reportData,
                $includeDetails,
                $includeFinancial
            ),

            default => throw ValidationException::withMessages([
                'report_type' => [
                    'The selected maintenance report type is not supported.',
                ],
            ]),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | DATA VALIDATION
    |--------------------------------------------------------------------------
    */

    protected function validateReportData(
        mixed $data,
        string $reportType
    ): void {
        if ($data === null) {
            throw new \RuntimeException(
                "The {$reportType} report returned null data."
            );
        }

        if (!is_array($data)) {
            throw new \RuntimeException(
                "The {$reportType} report data could not be normalized."
            );
        }

        if ($data === []) {
            Log::warning('Maintenance report returned empty data.', [
                'report_type' => $reportType,
                'user_id' => Auth::id(),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DATA NORMALIZATION
    |--------------------------------------------------------------------------
    */

    /**
     * Normalize resources, models, collections, paginators and arrays.
     *
     * Keeps structured report keys such as:
     * report, summary, financial, data, filters and pagination.
     */
    protected function normalizeData(mixed $data): mixed
    {
        /*
        |--------------------------------------------------------------------------
        | JSON Resources
        |--------------------------------------------------------------------------
        */

        if ($data instanceof JsonResource) {
            return $this->normalizeData(
                $data->resolve()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Paginated Results
        |--------------------------------------------------------------------------
        */

        if ($data instanceof AbstractPaginator) {
            return [
                'data' => $this->normalizeData(
                    $data->items()
                ),

                'pagination' => [
                    'current_page' => $data->currentPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                    'last_page' => $data->lastPage(),
                    'from' => $data->firstItem(),
                    'to' => $data->lastItem(),
                ],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Laravel Collections
        |--------------------------------------------------------------------------
        */

        if ($data instanceof Collection) {
            return $data
                ->map(
                    fn ($item) => $this->normalizeData($item)
                )
                ->all();
        }

        /*
        |--------------------------------------------------------------------------
        | Eloquent Models
        |--------------------------------------------------------------------------
        */

        if ($data instanceof Model) {
            return $this->normalizeData(
                $data->toArray()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Arrayable Objects
        |--------------------------------------------------------------------------
        */

        if ($data instanceof Arrayable) {
            return $this->normalizeData(
                $data->toArray()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Generic Objects
        |--------------------------------------------------------------------------
        */

        if (is_object($data)) {
            return $this->normalizeData(
                (array) $data
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Arrays
        |--------------------------------------------------------------------------
        */

        if (is_array($data)) {
            $normalized = [];

            foreach ($data as $key => $value) {
                $normalized[$key] = $this->normalizeData(
                    $value
                );
            }

            return $normalized;
        }

        return $data;
    }

    /**
     * Extract report records for diagnostics.
     *
     * Does not modify the original report structure.
     */
    protected function extractRecords(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        if (isset($data['records']) && is_array($data['records'])) {
            return $data['records'];
        }

        if (isset($data['items']) && is_array($data['items'])) {
            return $data['items'];
        }

        return array_is_list($data) ? $data : [];
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT FORMATS
    |--------------------------------------------------------------------------
    */

    protected function resolveWriterType(string $format): string
    {
        return match ($format) {

            'xlsx' => ExcelWriter::XLSX,

            'csv' => ExcelWriter::CSV,

            'pdf' => ExcelWriter::DOMPDF,

            default => throw ValidationException::withMessages([
                'format' => [
                    'The selected export format is not supported.',
                ],
            ]),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | FINANCIAL AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    protected function authorizeFinancialExport(
        array $options,
        string $reportType
    ): void {
        $user = Auth::user();

        if (!$user) {
            abort(
                401,
                'Authentication is required to export maintenance reports.'
            );
        }

        $isSuperAdmin = $user->hasRole('super-admin');

        $requiresFinancialPermission =
            $reportType === 'expenses'
            || (bool) ($options['include_financial'] ?? false);

        if (!$requiresFinancialPermission) {
            return;
        }

        if (
            !$isSuperAdmin
            && !$user->hasPermissionTo(
                'maintenance.reports.export-financial'
            )
        ) {
            abort(
                403,
                'You are not authorized to export maintenance financial information.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FILTERS
    |--------------------------------------------------------------------------
    */

    /**
     * Extract report filters from export options.
     *
     * @return array<string, mixed>
     */
    protected function extractFilters(array $options): array
    {
        return Arr::except($options, [
            'format',
            'report_type',
            'include_details',
            'include_financial',
            'include_attachments',
            'include_updates',
            'include_approval',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    protected function validateExportOptions(
        string $reportType,
        string $format
    ): void {
        if (!in_array($reportType, self::REPORT_TYPES, true)) {
            throw ValidationException::withMessages([
                'report_type' => [
                    'The selected maintenance report type is invalid.',
                ],
            ]);
        }

        if (!in_array($format, self::EXPORT_FORMATS, true)) {
            throw ValidationException::withMessages([
                'format' => [
                    'The selected export format is invalid.',
                ],
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FILE NAMING
    |--------------------------------------------------------------------------
    */

    protected function generateFilename(
        string $reportType,
        string $format
    ): string {
        return sprintf(
            'maintenance-%s-report-%s.%s',
            $reportType,
            now()->format('Y-m-d-His'),
            $format
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REPORT TYPE INFORMATION
    |--------------------------------------------------------------------------
    */

    public function getSupportedReportTypes(): array
    {
        return self::REPORT_TYPES;
    }

    public function supportsReportType(string $reportType): bool
    {
        return in_array(
            strtolower($reportType),
            self::REPORT_TYPES,
            true
        );
    }

    public function getSupportedFormats(): array
    {
        return self::EXPORT_FORMATS;
    }

    public function supportsFormat(string $format): bool
    {
        return in_array(
            strtolower($format),
            self::EXPORT_FORMATS,
            true
        );
    }
}
