
import {
  useCallback,
  useEffect,
  useMemo,
  useState,
} from "react";

import { useNavigate } from "react-router-dom";

import {
  AlertCircle,
  Wrench,
  ChevronLeft,
  ChevronRight,
  Loader2,
  Plus,
  RotateCcw,
  Search,
  X,
} from "lucide-react";

// Maintenance Hook
import useMaintenanceRequests from "../../../hooks/useMaintenanceRequests";

// Maintenance Components
import MaintenanceRequestHeader from "./MaintenanceRequestHeader";
import MaintenanceRequestStatistics from "./MaintenanceRequestStatistics";
import MaintenanceRequestTable from "./MaintenanceRequestTable";
import MaintenanceRequestSkeleton from "./MaintenanceRequestSkeleton";
import FiltersMaintenanceRequest from "./MaintenanceRequestFilters";

/*
|--------------------------------------------------------------------------
| CONSTANTS
|--------------------------------------------------------------------------
*/

const DEFAULT_PER_PAGE = 15;

const MAINTENANCE_ROUTES = {
  index: "/super-admin/maintenance",
  create: "/super-admin/maintenance/create",
};

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

/**
 * Normalize API responses.
 *
 * Supports:
 * - Axios response containing Laravel API envelope
 * - Already-unwrapped API response
 * - Direct arrays
 */
const getArray = (value) => {
  if (Array.isArray(value)) {
    return value;
  }

  if (Array.isArray(value?.data)) {
    return value.data;
  }

  if (Array.isArray(value?.data?.data)) {
    return value.data.data;
  }

  if (Array.isArray(value?.requests)) {
    return value.requests;
  }

  return [];
};

/**
 * Return the first valid numeric value.
 */
const getNumericValue = (...values) => {
  for (const value of values) {
    if (
      value !== null &&
      value !== undefined &&
      value !== "" &&
      Number.isFinite(Number(value))
    ) {
      return Number(value);
    }
  }

  return 0;
};

/**
 * Normalize Laravel pagination data.
 */
const normalizePagination = (pagination, requestCount) => {
  const source = pagination?.data || pagination || {};

  const perPage = Math.max(
    getNumericValue(
      source?.per_page,
      source?.perPage,
      source?.limit,
      DEFAULT_PER_PAGE
    ),
    1
  );

  const total = getNumericValue(
    source?.total,
    source?.total_items,
    source?.count,
    requestCount
  );

  const currentPage = Math.max(
    getNumericValue(
      source?.current_page,
      source?.currentPage,
      source?.page,
      1
    ),
    1
  );

  const calculatedLastPage = Math.ceil(total / perPage);

  const lastPage = Math.max(
    getNumericValue(
      source?.last_page,
      source?.lastPage,
      source?.total_pages,
      calculatedLastPage
    ),
    1
  );

  const from = total > 0
    ? (currentPage - 1) * perPage + 1
    : 0;

  const to = total > 0
    ? Math.min(currentPage * perPage, total)
    : 0;

  return {
    currentPage,
    perPage,
    total,
    lastPage,
    from,
    to,
  };
};

/**
 * Generate compact pagination page numbers.
 */
const buildPaginationPages = (currentPage, lastPage) => {
  if (lastPage <= 7) {
    return Array.from(
      { length: lastPage },
      (_, index) => index + 1
    );
  }

  const pages = [1];

  if (currentPage > 4) {
    pages.push("...");
  }

  const start = Math.max(2, currentPage - 1);
  const end = Math.min(lastPage - 1, currentPage + 1);

  for (let page = start; page <= end; page += 1) {
    pages.push(page);
  }

  if (currentPage < lastPage - 3) {
    pages.push("...");
  }

  pages.push(lastPage);

  return pages;
};

/**
 * Calculate maintenance request status statistics.
 *
 * These are page-level statistics. API statistics take priority
 * because the request list may be paginated.
 */
const calculateRequestStatistics = (requests = []) => {
  const safeRequests = Array.isArray(requests)
    ? requests
    : [];

  return {
    pending: safeRequests.filter(
      (request) => request?.status === "pending"
    ).length,

    approved: safeRequests.filter(
      (request) => request?.status === "approved"
    ).length,

    assigned: safeRequests.filter(
      (request) => request?.status === "assigned"
    ).length,

    in_progress: safeRequests.filter(
      (request) => request?.status === "in_progress"
    ).length,

    on_hold: safeRequests.filter(
      (request) => request?.status === "on_hold"
    ).length,

    completed: safeRequests.filter(
      (request) => request?.status === "completed"
    ).length,

    rejected: safeRequests.filter(
      (request) => request?.status === "rejected"
    ).length,

    cancelled: safeRequests.filter(
      (request) => request?.status === "cancelled"
    ).length,

    overdue: 0,

    emergency: safeRequests.filter(
      (request) =>
        request?.is_emergency === true ||
        request?.is_emergency === 1 ||
        request?.is_emergency === "1"
    ).length,
  };
};

/**
 * Normalize filter values for API requests.
 */
const normalizeFilters = (filters = {}) => ({
  search: filters?.search || "",
  status: filters?.status ?? "",
  priority: filters?.priority ?? "",
  is_emergency: filters?.is_emergency ?? "",
});

/*
|--------------------------------------------------------------------------
| COMPONENT
|--------------------------------------------------------------------------
*/

const MaintenanceRequestList = () => {
  const navigate = useNavigate();

  /*
  |--------------------------------------------------------------------------
  | MAINTENANCE REQUEST HOOK
  |--------------------------------------------------------------------------
  |
  | These names match the useMaintenanceRequests hook shared earlier.
  |
  */

  const {
    requests,
    pagination,
    filters,
    statistics: apiStatistics,
    loading,
    error,
    fetchMaintenanceRequests,
    fetchMaintenanceStatistics,
    clearError,
  } = useMaintenanceRequests();

  /*
  |--------------------------------------------------------------------------
  | LOCAL STATE
  |--------------------------------------------------------------------------
  */

  const [searchValue, setSearchValue] = useState(
    filters?.search || ""
  );

  const [showFilters, setShowFilters] = useState(false);

  /*
  |--------------------------------------------------------------------------
  | MAINTENANCE REQUEST LIST
  |--------------------------------------------------------------------------
  */

  const requestList = useMemo(
    () => getArray(requests),
    [requests]
  );

  /*
  |--------------------------------------------------------------------------
  | PAGINATION
  |--------------------------------------------------------------------------
  */

  const paginationData = useMemo(
    () => normalizePagination(
      pagination,
      requestList.length
    ),
    [pagination, requestList.length]
  );

  const {
    currentPage,
    perPage,
    total,
    lastPage,
    from,
    to,
  } = paginationData;

  /*
  |--------------------------------------------------------------------------
  | STATISTICS
  |--------------------------------------------------------------------------
  */

  const statistics = useMemo(() => {
    const localStatistics = calculateRequestStatistics(
      requestList
    );

    const totalRequests = getNumericValue(
      apiStatistics?.total,
      apiStatistics?.total_requests,
      pagination?.total,
      requestList.length
    );

    const pending = getNumericValue(
      apiStatistics?.pending,
      apiStatistics?.pending_requests,
      localStatistics.pending
    );

    const approved = getNumericValue(
      apiStatistics?.approved,
      apiStatistics?.approved_requests,
      localStatistics.approved
    );

    const assigned = getNumericValue(
      apiStatistics?.assigned,
      apiStatistics?.assigned_requests,
      localStatistics.assigned
    );

    const inProgress = getNumericValue(
      apiStatistics?.in_progress,
      apiStatistics?.in_progress_requests,
      localStatistics.in_progress
    );

    const onHold = getNumericValue(
      apiStatistics?.on_hold,
      apiStatistics?.on_hold_requests,
      localStatistics.on_hold
    );

    const completed = getNumericValue(
      apiStatistics?.completed,
      apiStatistics?.completed_requests,
      localStatistics.completed
    );

    const rejected = getNumericValue(
      apiStatistics?.rejected,
      apiStatistics?.rejected_requests,
      localStatistics.rejected
    );

    const cancelled = getNumericValue(
      apiStatistics?.cancelled,
      apiStatistics?.cancelled_requests,
      localStatistics.cancelled
    );

    const overdue = getNumericValue(
      apiStatistics?.overdue,
      apiStatistics?.overdue_requests,
      localStatistics.overdue
    );

    const emergency = getNumericValue(
      apiStatistics?.emergency,
      apiStatistics?.emergency_requests,
      localStatistics.emergency
    );

    return {
      ...localStatistics,
      ...(apiStatistics || {}),

      total: totalRequests,
      total_requests: totalRequests,

      pending,
      pending_requests: pending,

      approved,
      approved_requests: approved,

      assigned,
      assigned_requests: assigned,

      in_progress: inProgress,
      in_progress_requests: inProgress,

      on_hold: onHold,
      on_hold_requests: onHold,

      completed,
      completed_requests: completed,

      rejected,
      rejected_requests: rejected,

      cancelled,
      cancelled_requests: cancelled,

      overdue,
      overdue_requests: overdue,

      emergency,
      emergency_requests: emergency,
    };
  }, [
    apiStatistics,
    pagination,
    requestList,
  ]);

  /*
  |--------------------------------------------------------------------------
  | FILTERS
  |--------------------------------------------------------------------------
  */

  const currentFilters = useMemo(
    () => normalizeFilters(filters),
    [filters]
  );

  const activeFilterCount = useMemo(
    () => [
      currentFilters.status,
      currentFilters.priority,
      currentFilters.is_emergency,
    ].filter(
      (value) => value !== "" && value !== null && value !== undefined
    ).length,
    [currentFilters]
  );

  /*
  |--------------------------------------------------------------------------
  | FETCH REQUESTS
  |--------------------------------------------------------------------------
  */

  /**
   * Initial data loading.
   */
  useEffect(() => {
    fetchMaintenanceRequests?.({
      page: 1,
      per_page: DEFAULT_PER_PAGE,
    });

    fetchMaintenanceStatistics?.();
  }, [
    fetchMaintenanceRequests,
    fetchMaintenanceStatistics,
  ]);

  /*
  |--------------------------------------------------------------------------
  | SEARCH
  |--------------------------------------------------------------------------
  */

  const handleSearchChange = useCallback((event) => {
    setSearchValue(event.target.value);
  }, []);

  const handleSearchSubmit = useCallback(
    (event) => {
      event.preventDefault();

      fetchMaintenanceRequests?.({
        ...currentFilters,
        search: searchValue.trim(),
        page: 1,
        per_page: perPage,
      });
    },
    [
      searchValue,
      currentFilters,
      perPage,
      fetchMaintenanceRequests,
    ]
  );

  /*
  |--------------------------------------------------------------------------
  | FILTER ACTIONS
  |--------------------------------------------------------------------------
  */

  const handleFilterChange = useCallback(
    (field, value) => {
      const updatedFilters = {
        ...currentFilters,
        [field]: value,
      };

      fetchMaintenanceRequests?.({
        ...updatedFilters,
        page: 1,
        per_page: perPage,
      });
    },
    [
      currentFilters,
      perPage,
      fetchMaintenanceRequests,
    ]
  );

  const handleClearFilters = useCallback(() => {
    setSearchValue("");
    setShowFilters(false);

    fetchMaintenanceRequests?.({
      search: "",
      status: "",
      priority: "",
      is_emergency: "",
      page: 1,
      per_page: perPage,
    });
  }, [
    fetchMaintenanceRequests,
    perPage,
  ]);

  /*
  |--------------------------------------------------------------------------
  | REFRESH
  |--------------------------------------------------------------------------
  */

  const handleRefresh = useCallback(async () => {
    clearError?.();

    await fetchMaintenanceRequests?.({
      ...currentFilters,
      page: currentPage,
      per_page: perPage,
    });

    await fetchMaintenanceStatistics?.();
  }, [
    clearError,
    fetchMaintenanceRequests,
    fetchMaintenanceStatistics,
    currentFilters,
    currentPage,
    perPage,
  ]);

  /*
  |--------------------------------------------------------------------------
  | PAGINATION ACTIONS
  |--------------------------------------------------------------------------
  */

  const handlePageChange = useCallback(
    (page) => {
      if (
        page < 1 ||
        page > lastPage ||
        loading
      ) {
        return;
      }

      fetchMaintenanceRequests?.({
        ...currentFilters,
        page,
        per_page: perPage,
      });
    },
    [
      lastPage,
      loading,
      currentFilters,
      perPage,
      fetchMaintenanceRequests,
    ]
  );

  const handlePreviousPage = useCallback(() => {
    handlePageChange(currentPage - 1);
  }, [
    handlePageChange,
    currentPage,
  ]);

  const handleNextPage = useCallback(() => {
    handlePageChange(currentPage + 1);
  }, [
    handlePageChange,
    currentPage,
  ]);

  const handlePerPageChange = useCallback(
    (event) => {
      const value = Number(event.target.value);

      if (
        !Number.isFinite(value) ||
        value <= 0
      ) {
        return;
      }

      fetchMaintenanceRequests?.({
        ...currentFilters,
        page: 1,
        per_page: value,
      });
    },
    [
      currentFilters,
      fetchMaintenanceRequests,
    ]
  );

  const paginationPages = useMemo(
    () => buildPaginationPages(
      currentPage,
      lastPage
    ),
    [
      currentPage,
      lastPage,
    ]
  );

  /*
  |--------------------------------------------------------------------------
  | ERROR DISMISSAL
  |--------------------------------------------------------------------------
  */

  const handleDismissError = useCallback(() => {
    clearError?.();
  }, [clearError]);

  /*
  |--------------------------------------------------------------------------
  | RENDER
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0 space-y-6">

      {/* ================================================================
          MAINTENANCE HEADER
      ================================================================ */}

      <MaintenanceRequestHeader
        onRefresh={handleRefresh}
        loading={loading}
        showRefresh
      />

      {/* ================================================================
          ERROR MESSAGE
      ================================================================ */}

      {error && (
        <div className="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">

          <AlertCircle className="mt-0.5 h-5 w-5 shrink-0" />

          <div className="min-w-0 flex-1">
            <p className="text-sm font-semibold">
              Unable to load maintenance requests
            </p>

            <p className="mt-0.5 text-sm text-red-700">
              {typeof error === "string"
                ? error
                : error?.message ||
                "Something went wrong while loading maintenance requests."}
            </p>
          </div>

          <button
            type="button"
            onClick={handleDismissError}
            className="rounded-lg p-1 text-red-500 transition hover:bg-red-100 hover:text-red-700"
            aria-label="Dismiss error"
          >
            <X className="h-4 w-4" />
          </button>
        </div>
      )}

      {/* ================================================================
          INITIAL LOADING SKELETON
      ================================================================ */}

      {loading && requestList.length === 0 ? (
        <MaintenanceRequestSkeleton
          showHeader={false}
          showStats
          showFilters
          showPagination
          rows={perPage}
        />
      ) : (
        <>
          {/* ============================================================
              MAINTENANCE STATISTICS
          ============================================================ */}

          <MaintenanceRequestStatistics
            statistics={statistics}
            loading={loading}
          />

          {/* ============================================================
              SEARCH AND FILTERS
          ============================================================ */}

          <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">

            <div className="flex min-w-0 flex-col gap-3 xl:flex-row xl:items-center">

              {/* Search Form */}

              <form
                onSubmit={handleSearchSubmit}
                className="flex min-w-0 flex-1 gap-2"
              >
                <div className="relative min-w-0 flex-1">

                  <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />

                  <input
                    type="text"
                    value={searchValue}
                    onChange={handleSearchChange}
                    placeholder="Search reference, title, property, tenant..."
                    className="h-11 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-slate-200"
                  />
                </div>

                <button
                  type="submit"
                  disabled={loading}
                  className="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {loading ? (
                    <Loader2 className="h-4 w-4 animate-spin" />
                  ) : (
                    <Search className="h-4 w-4" />
                  )}

                  <span className="hidden sm:inline">
                    Search
                  </span>
                </button>
              </form>

              {/* Filter Actions */}

              <div className="flex shrink-0 items-center gap-2">

                <button
                  type="button"
                  onClick={() => setShowFilters((value) => !value)}
                  className={`inline-flex h-11 items-center justify-center gap-2 rounded-xl border px-4 text-sm font-semibold transition ${showFilters || activeFilterCount > 0
                    ? "border-slate-300 bg-slate-100 text-slate-900"
                    : "border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    }`}
                >
                  <span>Filters</span>

                  {activeFilterCount > 0 && (
                    <span className="flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-900 px-1.5 text-[10px] font-bold text-white">
                      {activeFilterCount}
                    </span>
                  )}
                </button>

                {(activeFilterCount > 0 || searchValue) && (
                  <button
                    type="button"
                    onClick={handleClearFilters}
                    disabled={loading}
                    className="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
                  >
                    <RotateCcw className="h-4 w-4" />

                    <span className="hidden sm:inline">
                      Clear
                    </span>
                  </button>
                )}

              </div>
            </div>

            {/* FILTER OPTIONS */}

            {showFilters && (
              <div className="mt-4 border-t border-slate-100 pt-4">

                <FiltersMaintenanceRequest
                  filters={currentFilters}
                  onFilterChange={handleFilterChange}
                  onReset={handleClearFilters}
                  loading={loading}
                />

              </div>
            )}

          </div>

          {/* ============================================================
              MAINTENANCE REQUEST TABLE
          ============================================================ */}

          <div className="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {/* TABLE HEADER */}

            <div className="flex min-w-0 flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">

              <div className="min-w-0">
                <h2 className="text-base font-bold text-slate-900">
                  Maintenance Request Records
                </h2>

                <p className="mt-0.5 truncate text-xs text-slate-500">
                  {total > 0
                    ? `Showing ${from}–${to} of ${total} maintenance requests`
                    : "No maintenance requests found"}
                </p>
              </div>

              {/* PER PAGE */}

              <div className="flex shrink-0 items-center gap-2">

                <label
                  htmlFor="maintenance-per-page"
                  className="text-xs font-medium text-slate-500"
                >
                  Per page
                </label>

                <select
                  id="maintenance-per-page"
                  value={perPage}
                  onChange={handlePerPageChange}
                  disabled={loading}
                  className="h-9 rounded-lg border border-slate-200 bg-white px-2 text-sm text-slate-700 outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-200"
                >
                  {[10, 15, 25, 50, 100].map((size) => (
                    <option key={size} value={size}>
                      {size}
                    </option>
                  ))}
                </select>

              </div>
            </div>

            {/* EMPTY STATE */}

            {requestList.length === 0 ? (

              <div className="flex min-h-[360px] flex-col items-center justify-center px-6 py-12 text-center">

                <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                  <Wrench className="h-7 w-7" />
                </div>

                <h3 className="mt-4 text-base font-bold text-slate-900">
                  No maintenance requests found
                </h3>

                <p className="mt-1 max-w-md text-sm text-slate-500">
                  There are no maintenance requests matching your current search or filters.
                </p>

                <div className="mt-5 flex flex-col gap-2 sm:flex-row">

                  {(activeFilterCount > 0 || searchValue) && (
                    <button
                      type="button"
                      onClick={handleClearFilters}
                      className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                      <RotateCcw className="h-4 w-4" />
                      Clear Filters
                    </button>
                  )}

                  <button
                    type="button"
                    onClick={() => navigate(MAINTENANCE_ROUTES.create)}
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                  >
                    <Plus className="h-4 w-4" />
                    Create Maintenance Request
                  </button>

                </div>
              </div>

            ) : (

              <MaintenanceRequestTable
                requests={requestList}
                loading={loading}
                onView={(requestId) =>
                  navigate(
                    `${MAINTENANCE_ROUTES.index}/${requestId}`
                  )
                }
                onEdit={(requestId) =>
                  navigate(
                    `${MAINTENANCE_ROUTES.index}/${requestId}/edit`
                  )
                }
              />

            )}

            {/* ========================================================
                PAGINATION
            ======================================================== */}

            {requestList.length > 0 && lastPage > 1 && (

              <div className="flex flex-col gap-4 border-t border-slate-100 px-4 py-4 sm:px-5 md:flex-row md:items-center md:justify-between">

                {/* PAGINATION INFORMATION */}

                <div className="text-sm text-slate-500">
                  Showing{" "}
                  <span className="font-semibold text-slate-700">
                    {from}
                  </span>{" "}
                  to{" "}
                  <span className="font-semibold text-slate-700">
                    {to}
                  </span>{" "}
                  of{" "}
                  <span className="font-semibold text-slate-700">
                    {total}
                  </span>{" "}
                  maintenance requests
                </div>

                {/* PAGINATION CONTROLS */}

                <div className="flex items-center justify-between gap-2 sm:justify-end">

                  {/* PREVIOUS */}

                  <button
                    type="button"
                    onClick={handlePreviousPage}
                    disabled={currentPage <= 1 || loading}
                    className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                  >
                    <ChevronLeft className="h-4 w-4" />

                    <span className="hidden sm:inline">
                      Previous
                    </span>
                  </button>

                  {/* PAGE NUMBERS */}

                  <div className="flex items-center gap-1">
                    {paginationPages.map((page, index) => {

                      if (page === "...") {
                        return (
                          <span
                            key={`ellipsis-${index}`}
                            className="hidden h-9 w-9 items-center justify-center text-sm text-slate-400 sm:flex"
                          >
                            ...
                          </span>
                        );
                      }

                      const isCurrent = page === currentPage;

                      return (
                        <button
                          key={page}
                          type="button"
                          onClick={() => handlePageChange(page)}
                          disabled={loading}
                          aria-current={
                            isCurrent ? "page" : undefined
                          }
                          className={`hidden h-9 w-9 items-center justify-center rounded-lg text-sm font-semibold transition sm:flex ${isCurrent
                            ? "bg-slate-900 text-white"
                            : "text-slate-600 hover:bg-slate-100"
                            }`}
                        >
                          {page}
                        </button>
                      );
                    })}
                  </div>

                  {/* MOBILE PAGE INDICATOR */}

                  <div className="flex h-9 min-w-16 items-center justify-center rounded-lg bg-slate-100 px-2 text-xs font-semibold text-slate-600 sm:hidden">
                    {currentPage} / {lastPage}
                  </div>

                  {/* NEXT */}

                  <button
                    type="button"
                    onClick={handleNextPage}
                    disabled={currentPage >= lastPage || loading}
                    className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                  >
                    <span className="hidden sm:inline">
                      Next
                    </span>

                    <ChevronRight className="h-4 w-4" />
                  </button>

                </div>
              </div>
            )}

          </div>
        </>
      )}

    </div>
  );
};

export default MaintenanceRequestList;
