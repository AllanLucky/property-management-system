
import {
  ChevronLeft,
  ChevronRight,
  ChevronsLeft,
  ChevronsRight,
} from "lucide-react";

/*
|--------------------------------------------------------------------------
| Maintenance Request Pagination
|--------------------------------------------------------------------------
*/

const MaintenanceRequestPagination = ({
  pagination = {},
  onPageChange,
  onPerPageChange,
  loading = false,
  perPageOptions = [10, 15, 25, 50, 100],
}) => {
  /*
  |--------------------------------------------------------------------------
  | Pagination Values
  |--------------------------------------------------------------------------
  */

  const currentPage = Math.max(
    1,
    Number(pagination.current_page || pagination.currentPage || 1)
  );

  const lastPage = Math.max(
    1,
    Number(pagination.last_page || pagination.lastPage || 1)
  );

  const perPage = Math.max(
    1,
    Number(pagination.per_page || pagination.perPage || 10)
  );

  const total = Math.max(
    0,
    Number(pagination.total || 0)
  );

  const from =
    pagination.from ??
    (total === 0 ? 0 : (currentPage - 1) * perPage + 1);

  const to =
    pagination.to ??
    Math.min(currentPage * perPage, total);

  const hasPreviousPage = currentPage > 1;
  const hasNextPage = currentPage < lastPage;

  /*
  |--------------------------------------------------------------------------
  | Page Navigation
  |--------------------------------------------------------------------------
  */

  const handlePageChange = (page) => {
    const targetPage = Number(page);

    if (
      loading ||
      !Number.isFinite(targetPage) ||
      targetPage < 1 ||
      targetPage > lastPage ||
      targetPage === currentPage
    ) {
      return;
    }

    onPageChange?.(targetPage);
  };

  const handlePerPageChange = (event) => {
    const value = Number(event.target.value);

    if (!Number.isFinite(value) || value < 1 || loading) {
      return;
    }

    onPerPageChange?.(value);
  };

  /*
  |--------------------------------------------------------------------------
  | Page Number Generator
  |--------------------------------------------------------------------------
  */

  const getPageNumbers = () => {
    const pages = [];
    const maxVisiblePages = 5;

    let startPage = Math.max(
      1,
      currentPage - Math.floor(maxVisiblePages / 2)
    );

    let endPage = Math.min(
      lastPage,
      startPage + maxVisiblePages - 1
    );

    if (endPage - startPage + 1 < maxVisiblePages) {
      startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }

    for (let page = startPage; page <= endPage; page++) {
      pages.push(page);
    }

    return pages;
  };

  const pageNumbers = getPageNumbers();

  /*
  |--------------------------------------------------------------------------
  | Button Styles
  |--------------------------------------------------------------------------
  */

  const getButtonClass = (disabled = false, active = false) => {
    const base =
      "inline-flex h-9 min-w-9 items-center justify-center rounded-lg border text-sm font-medium transition";

    if (disabled) {
      return `${base} cursor-not-allowed border-gray-200 bg-gray-50 text-gray-300`;
    }

    if (active) {
      return `${base} border-indigo-600 bg-indigo-600 px-3 text-white shadow-sm`;
    }

    return `${base} border-gray-200 bg-white px-3 text-gray-600 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-600`;
  };

  /*
  |--------------------------------------------------------------------------
  | Empty State
  |--------------------------------------------------------------------------
  */

  if (total === 0) {
    return (
      <div className="flex flex-col gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
        <p className="text-xs text-gray-500">
          No maintenance requests to display.
        </p>

        <div className="flex items-center gap-2">
          <span className="text-xs text-gray-500">
            Rows per page
          </span>

          <select
            value={perPage}
            onChange={handlePerPageChange}
            disabled={loading}
            className="h-9 rounded-lg border border-gray-200 bg-white px-2 text-xs text-gray-600 outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {perPageOptions.map((option) => (
              <option key={option} value={option}>
                {option}
              </option>
            ))}
          </select>
        </div>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-4 border-t border-gray-100 px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
      {/* Results Information */}

      <div className="flex flex-wrap items-center gap-3">
        <p className="text-xs text-gray-500">
          Showing{" "}
          <span className="font-semibold text-gray-800">
            {from}
          </span>{" "}
          to{" "}
          <span className="font-semibold text-gray-800">
            {to}
          </span>{" "}
          of{" "}
          <span className="font-semibold text-gray-800">
            {total.toLocaleString("en-KE")}
          </span>{" "}
          maintenance requests
        </p>

        {/* Per Page */}

        <div className="flex items-center gap-2">
          <span className="whitespace-nowrap text-xs text-gray-500">
            Rows per page
          </span>

          <select
            value={perPage}
            onChange={handlePerPageChange}
            disabled={loading}
            className="h-9 rounded-lg border border-gray-200 bg-white px-2 text-xs text-gray-600 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {perPageOptions.map((option) => (
              <option key={option} value={option}>
                {option}
              </option>
            ))}
          </select>
        </div>
      </div>

      {/* Page Navigation */}

      <div className="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
        <p className="whitespace-nowrap text-xs text-gray-500">
          Page{" "}
          <span className="font-semibold text-gray-800">
            {currentPage}
          </span>{" "}
          of{" "}
          <span className="font-semibold text-gray-800">
            {lastPage}
          </span>
        </p>

        <div className="flex items-center gap-1.5">
          {/* First Page */}

          <button
            type="button"
            onClick={() => handlePageChange(1)}
            disabled={!hasPreviousPage || loading}
            className={getButtonClass(!hasPreviousPage || loading)}
            aria-label="Go to first page"
            title="First page"
          >
            <ChevronsLeft className="h-4 w-4" />
          </button>

          {/* Previous Page */}

          <button
            type="button"
            onClick={() => handlePageChange(currentPage - 1)}
            disabled={!hasPreviousPage || loading}
            className={getButtonClass(!hasPreviousPage || loading)}
            aria-label="Go to previous page"
            title="Previous page"
          >
            <ChevronLeft className="h-4 w-4" />
          </button>

          {/* Page Numbers */}

          <div className="flex items-center gap-1">
            {pageNumbers.map((page) => (
              <button
                key={page}
                type="button"
                onClick={() => handlePageChange(page)}
                disabled={loading}
                aria-label={`Go to page ${page}`}
                aria-current={
                  currentPage === page ? "page" : undefined
                }
                className={getButtonClass(
                  loading,
                  currentPage === page
                )}
              >
                {page}
              </button>
            ))}
          </div>

          {/* Next Page */}

          <button
            type="button"
            onClick={() => handlePageChange(currentPage + 1)}
            disabled={!hasNextPage || loading}
            className={getButtonClass(!hasNextPage || loading)}
            aria-label="Go to next page"
            title="Next page"
          >
            <ChevronRight className="h-4 w-4" />
          </button>

          {/* Last Page */}

          <button
            type="button"
            onClick={() => handlePageChange(lastPage)}
            disabled={!hasNextPage || loading}
            className={getButtonClass(!hasNextPage || loading)}
            aria-label="Go to last page"
            title="Last page"
          >
            <ChevronsRight className="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>
  );
};

export default MaintenanceRequestPagination;
