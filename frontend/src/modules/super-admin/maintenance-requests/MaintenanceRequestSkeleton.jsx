
const DEFAULT_ROWS = 8;

/*
|--------------------------------------------------------------------------
| SKELETON PRIMITIVE
|--------------------------------------------------------------------------
*/

function SkeletonBlock({ className = "" }) {
  return (
    <div
      aria-hidden="true"
      className={`animate-pulse rounded bg-slate-200 ${className}`}
    />
  );
}

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUEST TABLE ROW SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestRowSkeleton() {
  return (
    <tr className="border-b border-slate-100 last:border-b-0">
      {/* Request Reference & Title */}
      <td className="px-6 py-4">
        <div className="flex items-center gap-3">
          <SkeletonBlock className="h-10 w-10 shrink-0 rounded-xl" />

          <div className="min-w-0 flex-1 space-y-2">
            <SkeletonBlock className="h-4 w-32" />
            <SkeletonBlock className="h-3 w-40" />
          </div>
        </div>
      </td>

      {/* Property / Unit */}
      <td className="px-6 py-4">
        <div className="space-y-2">
          <SkeletonBlock className="h-4 w-32" />
          <SkeletonBlock className="h-3 w-24" />
        </div>
      </td>

      {/* Tenant */}
      <td className="px-6 py-4">
        <div className="flex items-center gap-2">
          <SkeletonBlock className="h-8 w-8 shrink-0 rounded-full" />

          <div className="space-y-2">
            <SkeletonBlock className="h-3 w-24" />
            <SkeletonBlock className="h-3 w-16" />
          </div>
        </div>
      </td>

      {/* Priority */}
      <td className="px-6 py-4">
        <SkeletonBlock className="h-6 w-20 rounded-full" />
      </td>

      {/* Status */}
      <td className="px-6 py-4">
        <SkeletonBlock className="h-6 w-24 rounded-full" />
      </td>

      {/* Cost */}
      <td className="px-6 py-4">
        <div className="space-y-2">
          <SkeletonBlock className="h-4 w-24" />
          <SkeletonBlock className="h-3 w-20" />
        </div>
      </td>

      {/* Reported Date */}
      <td className="px-6 py-4">
        <div className="space-y-2">
          <SkeletonBlock className="h-4 w-24" />
          <SkeletonBlock className="h-3 w-16" />
        </div>
      </td>

      {/* Actions */}
      <td className="px-6 py-4">
        <div className="flex items-center justify-end gap-2">
          <SkeletonBlock className="h-8 w-8 rounded-lg" />
          <SkeletonBlock className="h-8 w-8 rounded-lg" />
        </div>
      </td>
    </tr>
  );
}

/*
|--------------------------------------------------------------------------
| MOBILE MAINTENANCE REQUEST CARD SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestCardSkeleton() {
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
      {/* Request Header */}
      <div className="flex items-start justify-between gap-4">
        <div className="flex min-w-0 flex-1 items-center gap-3">
          <SkeletonBlock className="h-11 w-11 shrink-0 rounded-xl" />

          <div className="min-w-0 flex-1 space-y-2">
            <SkeletonBlock className="h-4 w-32" />
            <SkeletonBlock className="h-3 w-40" />
          </div>
        </div>

        <SkeletonBlock className="h-6 w-20 shrink-0 rounded-full" />
      </div>

      {/* Property Information */}
      <div className="mt-5 space-y-2">
        <SkeletonBlock className="h-3 w-24" />
        <SkeletonBlock className="h-4 w-40" />
        <SkeletonBlock className="h-3 w-28" />
      </div>

      {/* Tenant Information */}
      <div className="mt-4 flex items-center gap-3">
        <SkeletonBlock className="h-9 w-9 shrink-0 rounded-full" />

        <div className="space-y-2">
          <SkeletonBlock className="h-3 w-24" />
          <SkeletonBlock className="h-3 w-32" />
        </div>
      </div>

      {/* Request Information */}
      <div className="mt-5 grid grid-cols-2 gap-4">
        <div className="space-y-2">
          <SkeletonBlock className="h-3 w-16" />
          <SkeletonBlock className="h-6 w-20 rounded-full" />
        </div>

        <div className="space-y-2">
          <SkeletonBlock className="h-3 w-16" />
          <SkeletonBlock className="h-6 w-24 rounded-full" />
        </div>

        <div className="space-y-2">
          <SkeletonBlock className="h-3 w-20" />
          <SkeletonBlock className="h-4 w-24" />
        </div>

        <div className="space-y-2">
          <SkeletonBlock className="h-3 w-20" />
          <SkeletonBlock className="h-4 w-20" />
        </div>
      </div>

      {/* Description */}
      <div className="mt-5 space-y-2">
        <SkeletonBlock className="h-3 w-24" />
        <SkeletonBlock className="h-3 w-full" />
        <SkeletonBlock className="h-3 w-4/5" />
      </div>

      {/* Actions */}
      <div className="mt-5 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
      </div>
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| STATISTICS SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestStatsSkeleton() {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      {Array.from({ length: 4 }).map((_, index) => (
        <div
          key={index}
          className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
        >
          <div className="flex items-start justify-between gap-4">
            <div className="flex-1 space-y-3">
              <SkeletonBlock className="h-3 w-24" />
              <SkeletonBlock className="h-8 w-16" />
              <SkeletonBlock className="h-3 w-28" />
            </div>

            <SkeletonBlock className="h-11 w-11 rounded-xl" />
          </div>
        </div>
      ))}
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| HEADER SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestHeaderSkeleton() {
  return (
    <div className="mb-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div className="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
        <div className="flex items-start gap-4">
          <SkeletonBlock className="hidden h-12 w-12 shrink-0 rounded-xl sm:block" />

          <div className="space-y-3">
            <SkeletonBlock className="h-7 w-52" />
            <SkeletonBlock className="h-4 w-72 max-w-full" />
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <SkeletonBlock className="h-10 w-24 rounded-xl" />
          <SkeletonBlock className="h-10 w-36 rounded-xl" />
        </div>
      </div>

      {/* Breadcrumb */}
      <div className="border-t border-slate-100 bg-slate-50/70 px-5 py-3 sm:px-6">
        <div className="flex items-center gap-3">
          <SkeletonBlock className="h-3 w-20" />
          <SkeletonBlock className="h-3 w-2" />
          <SkeletonBlock className="h-3 w-36" />
        </div>
      </div>
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| FILTER SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestFiltersSkeleton() {
  return (
    <div className="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      {/* Filter Header */}
      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-3">
          <SkeletonBlock className="h-10 w-10 rounded-xl" />

          <div className="space-y-2">
            <SkeletonBlock className="h-4 w-48" />
            <SkeletonBlock className="h-3 w-64" />
          </div>
        </div>

        <SkeletonBlock className="h-9 w-28 rounded-lg" />
      </div>

      {/* Filter Fields */}
      <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        {Array.from({ length: 4 }).map((_, index) => (
          <div key={index} className="space-y-2">
            <SkeletonBlock className="h-3 w-24" />
            <SkeletonBlock className="h-11 w-full rounded-xl" />
          </div>
        ))}
      </div>
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| PAGINATION SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestPaginationSkeleton() {
  return (
    <div className="flex flex-col gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
      <SkeletonBlock className="h-4 w-44" />

      <div className="flex items-center gap-2">
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
        <SkeletonBlock className="h-8 w-8 rounded-lg" />
      </div>
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| DESKTOP TABLE SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestTableSkeleton({
  rows = DEFAULT_ROWS,
  showPagination = true,
}) {
  const safeRows =
    Number.isFinite(Number(rows)) && Number(rows) > 0
      ? Math.floor(Number(rows))
      : DEFAULT_ROWS;

  return (
    <div className="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:block">
      <div className="overflow-x-auto">
        <table className="min-w-full">
          <thead>
            <tr className="border-b border-slate-200 bg-slate-50">
              {/* Request */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-32" />
              </th>

              {/* Property / Unit */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-28" />
              </th>

              {/* Tenant */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-16" />
              </th>

              {/* Priority */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-16" />
              </th>

              {/* Status */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-16" />
              </th>

              {/* Cost */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-16" />
              </th>

              {/* Reported Date */}
              <th className="px-6 py-4 text-left">
                <SkeletonBlock className="h-3 w-24" />
              </th>

              {/* Actions */}
              <th className="px-6 py-4 text-right">
                <SkeletonBlock className="ml-auto h-3 w-16" />
              </th>
            </tr>
          </thead>

          <tbody>
            {Array.from({ length: safeRows }).map((_, index) => (
              <MaintenanceRequestRowSkeleton key={index} />
            ))}
          </tbody>
        </table>
      </div>

      {showPagination && (
        <MaintenanceRequestPaginationSkeleton />
      )}
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| MOBILE LIST SKELETON
|--------------------------------------------------------------------------
*/

function MaintenanceRequestMobileSkeleton({
  rows = 6,
}) {
  const safeRows =
    Number.isFinite(Number(rows)) && Number(rows) > 0
      ? Math.floor(Number(rows))
      : 6;

  return (
    <div className="grid grid-cols-1 gap-4 lg:hidden">
      {Array.from({ length: safeRows }).map((_, index) => (
        <MaintenanceRequestCardSkeleton key={index} />
      ))}
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| FULL MAINTENANCE REQUEST LIST SKELETON
|--------------------------------------------------------------------------
*/

export default function MaintenanceRequestSkeleton({
  rows = DEFAULT_ROWS,
  showHeader = true,
  showStats = true,
  showFilters = true,
  showPagination = true,
  className = "",
}) {
  return (
    <div
      className={`w-full ${className}`}
      aria-busy="true"
      aria-live="polite"
      aria-label="Loading maintenance requests"
      role="status"
    >
      {/* Header */}
      {showHeader && (
        <MaintenanceRequestHeaderSkeleton />
      )}

      {/* Statistics */}
      {showStats && (
        <div className="mb-6">
          <MaintenanceRequestStatsSkeleton />
        </div>
      )}

      {/* Filters */}
      {showFilters && (
        <MaintenanceRequestFiltersSkeleton />
      )}

      {/* Desktop Table */}
      <MaintenanceRequestTableSkeleton
        rows={rows}
        showPagination={showPagination}
      />

      {/* Mobile Cards */}
      <MaintenanceRequestMobileSkeleton rows={rows} />

      {/* Mobile Pagination */}
      {showPagination && (
        <div className="mt-4 lg:hidden">
          <div className="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <MaintenanceRequestPaginationSkeleton />
          </div>
        </div>
      )}
    </div>
  );
}

/*
|--------------------------------------------------------------------------
| NAMED SKELETON EXPORTS
|--------------------------------------------------------------------------
*/

export {
  SkeletonBlock,
  MaintenanceRequestRowSkeleton,
  MaintenanceRequestCardSkeleton,
  MaintenanceRequestStatsSkeleton,
  MaintenanceRequestHeaderSkeleton,
  MaintenanceRequestFiltersSkeleton,
  MaintenanceRequestPaginationSkeleton,
  MaintenanceRequestTableSkeleton,
  MaintenanceRequestMobileSkeleton,
};
