
import {
  Search,
  Filter,
  RotateCcw,
  X,
  ClipboardList,
  AlertTriangle,
  CheckCircle2,
  Siren,
  Flag,
} from "lucide-react";

/*
|--------------------------------------------------------------------------
| Maintenance Request Filters
|--------------------------------------------------------------------------
*/

const MaintenanceRequestFilters = ({
  filters = {},
  onFilterChange,
  onReset,
  loading = false,
}) => {
  /*
  |--------------------------------------------------------------------------
  | Filter Options
  |--------------------------------------------------------------------------
  */

  const statuses = [
    { value: "pending", label: "Pending" },
    { value: "approved", label: "Approved" },
    { value: "rejected", label: "Rejected" },
    { value: "assigned", label: "Assigned" },
    { value: "in_progress", label: "In Progress" },
    { value: "on_hold", label: "On Hold" },
    { value: "completed", label: "Completed" },
    { value: "cancelled", label: "Cancelled" },
  ];

  const priorities = [
    { value: "low", label: "Low" },
    { value: "medium", label: "Medium" },
    { value: "high", label: "High" },
    { value: "urgent", label: "Urgent" },
  ];

  /*
  |--------------------------------------------------------------------------
  | Handlers
  |--------------------------------------------------------------------------
  */

  const handleChange = (name, value) => {
    onFilterChange?.({
      ...filters,
      [name]: value,
    });
  };

  const handleReset = () => {
    onReset?.();
  };

  /*
  |--------------------------------------------------------------------------
  | Active Filters
  |--------------------------------------------------------------------------
  */

  const activeFilters = [
    filters.search,
    filters.status,
    filters.priority,
    filters.is_emergency,
  ].filter((value) => value !== undefined && value !== null && value !== "")
    .length;

  const hasFilters = activeFilters > 0;

  const getStatusLabel = (value) =>
    statuses.find((status) => status.value === value)?.label || value;

  const getPriorityLabel = (value) =>
    priorities.find((priority) => priority.value === value)?.label || value;

  const getEmergencyLabel = (value) => {
    if (value === true || value === "1" || value === 1) return "Emergency";
    if (value === false || value === "0" || value === 0) return "Non-Emergency";
    return value;
  };

  return (
    <div className="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
      {/* Header */}

      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-3">
          <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50">
            <Filter className="h-5 w-5 text-indigo-600" />
          </div>

          <div>
            <div className="flex items-center gap-2">
              <h3 className="text-sm font-bold text-gray-900">
                Filter Maintenance Requests
              </h3>

              {hasFilters && (
                <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-600">
                  {activeFilters} Active
                </span>
              )}
            </div>

            <p className="mt-1 text-xs text-gray-500">
              Search and filter maintenance requests by status, priority, and
              emergency level
            </p>
          </div>
        </div>

        {hasFilters && (
          <button
            type="button"
            onClick={handleReset}
            disabled={loading}
            className="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <RotateCcw className="h-3.5 w-3.5" />
            Clear Filters
          </button>
        )}
      </div>

      {/* Filters */}

      <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        {/* Search */}

        <div className="min-w-0">
          <label className="mb-2 block text-xs font-semibold text-gray-600">
            Search Requests
          </label>

          <div className="relative">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />

            <input
              type="text"
              value={filters.search || ""}
              onChange={(e) => handleChange("search", e.target.value)}
              placeholder="Reference, title, property..."
              disabled={loading}
              className="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-10 text-sm text-gray-700 outline-none transition placeholder:text-gray-400 focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
            />

            {filters.search && (
              <button
                type="button"
                onClick={() => handleChange("search", "")}
                disabled={loading}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 transition hover:text-gray-700 disabled:cursor-not-allowed"
                aria-label="Clear search"
              >
                <X className="h-4 w-4" />
              </button>
            )}
          </div>
        </div>

        {/* Status */}

        <div className="min-w-0">
          <label className="mb-2 block text-xs font-semibold text-gray-600">
            Request Status
          </label>

          <div className="relative">
            <CheckCircle2 className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />

            <select
              value={filters.status || ""}
              onChange={(e) => handleChange("status", e.target.value)}
              disabled={loading}
              className="h-11 w-full appearance-none rounded-xl border border-gray-200 bg-gray-50/50 px-10 pr-9 text-sm text-gray-700 outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <option value="">All Statuses</option>

              {statuses.map((status) => (
                <option key={status.value} value={status.value}>
                  {status.label}
                </option>
              ))}
            </select>

            <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">
              ▼
            </span>
          </div>
        </div>

        {/* Priority */}

        <div className="min-w-0">
          <label className="mb-2 block text-xs font-semibold text-gray-600">
            Priority
          </label>

          <div className="relative">
            <Flag className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />

            <select
              value={filters.priority || ""}
              onChange={(e) => handleChange("priority", e.target.value)}
              disabled={loading}
              className="h-11 w-full appearance-none rounded-xl border border-gray-200 bg-gray-50/50 px-10 pr-9 text-sm text-gray-700 outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <option value="">All Priorities</option>

              {priorities.map((priority) => (
                <option key={priority.value} value={priority.value}>
                  {priority.label}
                </option>
              ))}
            </select>

            <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">
              ▼
            </span>
          </div>
        </div>

        {/* Emergency */}

        <div className="min-w-0">
          <label className="mb-2 block text-xs font-semibold text-gray-600">
            Emergency Level
          </label>

          <div className="relative">
            <Siren className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />

            <select
              value={
                filters.is_emergency === true ||
                  filters.is_emergency === 1
                  ? "1"
                  : filters.is_emergency === false ||
                    filters.is_emergency === 0
                    ? "0"
                    : filters.is_emergency || ""
              }
              onChange={(e) =>
                handleChange(
                  "is_emergency",
                  e.target.value === "" ? "" : e.target.value
                )
              }
              disabled={loading}
              className="h-11 w-full appearance-none rounded-xl border border-gray-200 bg-gray-50/50 px-10 pr-9 text-sm text-gray-700 outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <option value="">All Requests</option>
              <option value="1">Emergency Only</option>
              <option value="0">Non-Emergency</option>
            </select>

            <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">
              ▼
            </span>
          </div>
        </div>
      </div>

      {/* Active Filter Summary */}

      {hasFilters && (
        <div className="mt-5 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4">
          <span className="text-xs font-semibold text-gray-500">
            Active filters:
          </span>

          {filters.search && (
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-700">
              <Search className="h-3 w-3" />
              <span className="max-w-48 truncate">
                Search: {filters.search}
              </span>

              <button
                type="button"
                onClick={() => handleChange("search", "")}
                disabled={loading}
                aria-label="Remove search filter"
              >
                <X className="h-3 w-3" />
              </button>
            </span>
          )}

          {filters.status && (
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-medium text-emerald-700">
              <ClipboardList className="h-3 w-3" />
              {getStatusLabel(filters.status)}

              <button
                type="button"
                onClick={() => handleChange("status", "")}
                disabled={loading}
                aria-label="Remove status filter"
              >
                <X className="h-3 w-3" />
              </button>
            </span>
          )}

          {filters.priority && (
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-violet-50 px-2.5 py-1.5 text-xs font-medium capitalize text-violet-700">
              <Flag className="h-3 w-3" />
              {getPriorityLabel(filters.priority)} Priority

              <button
                type="button"
                onClick={() => handleChange("priority", "")}
                disabled={loading}
                aria-label="Remove priority filter"
              >
                <X className="h-3 w-3" />
              </button>
            </span>
          )}

          {filters.is_emergency !== undefined &&
            filters.is_emergency !== null &&
            filters.is_emergency !== "" && (
              <span className="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700">
                <AlertTriangle className="h-3 w-3" />
                {getEmergencyLabel(filters.is_emergency)}

                <button
                  type="button"
                  onClick={() => handleChange("is_emergency", "")}
                  disabled={loading}
                  aria-label="Remove emergency filter"
                >
                  <X className="h-3 w-3" />
                </button>
              </span>
            )}
        </div>
      )}
    </div>
  );
};

export default MaintenanceRequestFilters;
