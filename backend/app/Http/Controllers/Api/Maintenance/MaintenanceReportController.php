<?php

namespace App\Http\Controllers\Api\Maintenance;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\MaintenanceReport\MaintenanceReportFilterRequest;
use App\Http\Requests\MaintenanceReport\MaintenanceReportExportRequest;
use App\Services\MaintenanceReportExportService;
use App\Services\MaintenanceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MaintenanceReportController extends Controller
{
    public function __construct(
        protected MaintenanceReportService $reportService,
        protected MaintenanceReportExportService $exportService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE OVERVIEW
    |--------------------------------------------------------------------------
    */

    public function overview(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getOverviewReport(
                $request->validated()
            ),
            'Maintenance overview report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE STATISTICS
    |--------------------------------------------------------------------------
    |
    | Provides the overview statistics through the existing overview service.
    | This avoids requiring a separate statistics service method.
    |
    */

    public function statistics(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getOverviewReport(
                $request->validated()
            ),
            'Maintenance statistics retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE REQUESTS
    |--------------------------------------------------------------------------
    */

    public function requests(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getRequestsReport(
                $request->validated()
            ),
            'Maintenance requests report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE ASSIGNMENTS
    |--------------------------------------------------------------------------
    */

    public function assignments(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getAssignmentsReport(
                $request->validated()
            ),
            'Maintenance assignments report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE EXPENSES
    |--------------------------------------------------------------------------
    */

    public function expenses(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getExpensesReport(
                $request->validated()
            ),
            'Maintenance expenses report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TECHNICIAN PERFORMANCE
    |--------------------------------------------------------------------------
    */

    public function technicians(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getTechniciansReport(
                $request->validated()
            ),
            'Technician performance report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROPERTY MAINTENANCE
    |--------------------------------------------------------------------------
    */

    public function properties(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getPropertiesReport(
                $request->validated()
            ),
            'Property maintenance report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | OVERDUE MAINTENANCE
    |--------------------------------------------------------------------------
    */

    public function overdue(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getOverdueReport(
                $request->validated()
            ),
            'Overdue maintenance report retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MAINTENANCE ANALYTICS
    |--------------------------------------------------------------------------
    */

    public function analytics(
        MaintenanceReportFilterRequest $request
    ): JsonResponse {
        return $this->handleReport(
            fn () => $this->reportService->getAnalyticsReport(
                $request->validated()
            ),
            'Maintenance analytics retrieved successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT MAINTENANCE REPORTS
    |--------------------------------------------------------------------------
    */

    public function export(
        MaintenanceReportExportRequest $request
    ): BinaryFileResponse|JsonResponse {
        try {
            return $this->exportService->export(
                $request->validated()
            );
        } catch (ValidationException $exception) {
            return ApiResponse::validation(
                $exception->errors(),
                'Please check the export details.'
            );
        } catch (Throwable $exception) {
            $this->logReportException(
                $exception,
                'Maintenance report export failed.'
            );

            return ApiResponse::serverError(
                'Unable to export the maintenance report.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED REPORT RESPONSE HANDLER
    |--------------------------------------------------------------------------
    */

    protected function handleReport(
        callable $callback,
        string $message
    ): JsonResponse {
        try {
            $data = $callback();

            return ApiResponse::success(
                data: $data,
                message: $message,
                code: 200
            );
        } catch (ValidationException $exception) {
            return ApiResponse::validation(
                $exception->errors(),
                'Please check the maintenance report filters.'
            );
        } catch (Throwable $exception) {
            $this->logReportException(
                $exception,
                'Maintenance report retrieval failed.'
            );

            return ApiResponse::serverError(
                'Unable to retrieve the maintenance report.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REPORT EXCEPTION LOGGING
    |--------------------------------------------------------------------------
    */

    protected function logReportException(
        Throwable $exception,
        string $message
    ): void {
        Log::error($message, [
            'exception_message' => $exception->getMessage(),
            'exception_class' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),

            'request_id' => request()->header('X-Request-ID'),
            'url' => request()->fullUrl(),
            'method' => request()->method(),
            'user_id' => request()->user()?->id,
        ]);
    }
}
