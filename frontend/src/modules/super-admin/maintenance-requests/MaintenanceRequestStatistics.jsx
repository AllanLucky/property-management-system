
import {
  ClipboardList,
  Clock3,
  Siren,
  Banknote,
  CheckCircle2,
  BadgeCheck,
  XCircle,
  UserCheck,
  PlayCircle,
  PauseCircle,
  CheckCheck,
  Ban,
  Activity,
  Wrench,
} from "lucide-react";

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

/**
 * Check whether a value is a plain object.
 */
const isObject = (value) =>
  value !== null &&
  typeof value === "object" &&
  !Array.isArray(value);

/**
 * Safely convert a value to a number.
 */
const toNumber = (value) => {
  const number = Number(value);

  return Number.isFinite(number) ? number : 0;
};

/**
 * Format numbers.
 */
const formatNumber = (value) =>
  new Intl.NumberFormat("en-KE").format(toNumber(value));

/**
 * Format maintenance costs in Kenyan Shillings.
 */
const formatCurrency = (value) =>
  `KES ${formatNumber(value)}`;

/**
 * Get the actual statistics source.
 *
 * Supports:
 * - Direct statistics object
 * - Laravel API response
 * - Axios response
 * - Nested data objects
 * - Nested statistics objects
 */
const getStatisticsSource = (statistics) => {
  let source = statistics;

  for (let index = 0; index < 6; index += 1) {
    if (!isObject(source)) {
      return {};
    }

    if (isObject(source.data)) {
      source = source.data;
      continue;
    }

    if (isObject(source.statistics)) {
      source = source.statistics;
      continue;
    }

    break;
  }

  return isObject(source) ? source : {};
};

/**
 * Safely extract a statistic value.
 */
const getStatisticValue = (
  statistics,
  keys = [],
  fallback = 0
) => {
  const source = getStatisticsSource(statistics);

  for (const key of keys) {
    const value = source?.[key];

    if (
      value === undefined ||
      value === null ||
      value === ""
    ) {
      continue;
    }

    if (isObject(value)) {
      const nested =
        value.count ??
        value.total ??
        value.value;

      if (
        nested !== undefined &&
        nested !== null &&
        nested !== ""
      ) {
        return nested;
      }

      continue;
    }

    return value;
  }

  return fallback;
};

/**
 * Calculate percentage.
 */
const getPercentage = (value, total) => {
  const numericValue = toNumber(value);
  const numericTotal = toNumber(total);

  if (numericTotal <= 0) return 0;

  return Math.min(
    100,
    Math.max(0, (numericValue / numericTotal) * 100)
  );
};

/**
 * Format percentage.
 */
const formatPercentage = (value) =>
  `${toNumber(value).toFixed(1)}%`;

/*
|--------------------------------------------------------------------------
| REUSABLE STATISTIC CARD
|--------------------------------------------------------------------------
*/

const StatisticCard = ({
  label,
  value,
  icon: Icon,
  iconWrapperClass,
  iconClass,
  description,
  progress = 0,
  progressClass,
}) => {
  const safeProgress = Math.min(
    100,
    Math.max(0, toNumber(progress))
  );

  return (
    <div className="group relative min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-lg">

      {/* Accent Line */}

      <div
        className={`absolute inset-x-0 top-0 h-0.5 ${progressClass}`}
      />

      <div className="flex min-w-0 items-start justify-between gap-4">

        <div className="min-w-0 flex-1">

          <p className="truncate text-xs font-semibold uppercase tracking-wide text-gray-500">
            {label}
          </p>

          <p className="mt-2 truncate text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">
            {value}
          </p>

        </div>

        <div
          className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ${iconWrapperClass}`}
        >
          <Icon
            className={`h-5 w-5 ${iconClass}`}
            strokeWidth={2}
            aria-hidden="true"
          />
        </div>

      </div>

      {/* Progress */}

      <div className="mt-5">

        <div className="h-1.5 overflow-hidden rounded-full bg-gray-100">

          <div
            className={`h-full rounded-full transition-all duration-700 ease-out ${progressClass}`}
            style={{
              width: `${safeProgress}%`,
            }}
          />

        </div>

        <div className="mt-2 flex items-center justify-between gap-2">

          <p className="min-w-0 truncate text-xs text-gray-500">
            {description}
          </p>

          {safeProgress > 0 && (
            <span className="shrink-0 text-[11px] font-semibold text-gray-500">
              {formatPercentage(safeProgress)}
            </span>
          )}

        </div>

      </div>

    </div>
  );
};

/*
|--------------------------------------------------------------------------
| REUSABLE BREAKDOWN CARD
|--------------------------------------------------------------------------
*/

const BreakdownCard = ({
  label,
  value,
  icon: Icon,
  iconClass,
  backgroundClass,
  progressClass,
  total,
}) => {
  const percentage = getPercentage(value, total);

  return (
    <div className="group min-w-0 rounded-xl border border-gray-100 bg-gray-50/60 p-4 transition-all duration-200 hover:border-gray-200 hover:bg-white hover:shadow-sm">

      <div className="flex min-w-0 items-center justify-between gap-3">

        <div
          className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${backgroundClass}`}
        >
          <Icon
            className={`h-4 w-4 ${iconClass}`}
            strokeWidth={2}
            aria-hidden="true"
          />
        </div>

        <span className="truncate text-xl font-bold tracking-tight text-gray-900">
          {formatNumber(value)}
        </span>

      </div>

      <div className="mt-3 flex items-center justify-between gap-2">

        <p className="truncate text-xs font-semibold text-gray-600">
          {label}
        </p>

        <span className="shrink-0 text-[10px] font-medium text-gray-400">
          {formatPercentage(percentage)}
        </span>

      </div>

      <div className="mt-2 h-1 overflow-hidden rounded-full bg-gray-200">

        <div
          className={`h-full rounded-full transition-all duration-500 ${progressClass}`}
          style={{
            width: `${percentage}%`,
          }}
        />

      </div>

    </div>
  );
};

/*
|--------------------------------------------------------------------------
| LOADING SKELETON
|--------------------------------------------------------------------------
*/

const MaintenanceRequestStatisticsSkeleton = () => (
  <section
    aria-label="Maintenance request statistics loading"
    className="min-w-0 space-y-5"
  >

    {/* Primary Statistics */}

    <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

      {Array.from({ length: 4 }).map((_, index) => (
        <div
          key={index}
          className="animate-pulse rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"
        >

          <div className="flex items-start justify-between gap-4">

            <div className="flex-1 space-y-3">
              <div className="h-3 w-28 rounded bg-gray-200" />
              <div className="h-8 w-24 rounded bg-gray-200" />
            </div>

            <div className="h-11 w-11 rounded-xl bg-gray-200" />

          </div>

          <div className="mt-5 h-1.5 rounded-full bg-gray-200" />

          <div className="mt-2 h-3 w-32 rounded bg-gray-200" />

        </div>
      ))}

    </div>

    {/* Status Breakdown */}

    <div className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm animate-pulse">

      <div className="h-4 w-48 rounded bg-gray-200" />

      <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">

        {Array.from({ length: 8 }).map((_, index) => (
          <div
            key={index}
            className="rounded-xl bg-gray-100 p-4"
          >
            <div className="h-9 w-9 rounded-lg bg-gray-200" />

            <div className="mt-3 h-3 w-20 rounded bg-gray-200" />

            <div className="mt-2 h-1 rounded bg-gray-200" />
          </div>
        ))}

      </div>

    </div>

  </section>
);

/*
|--------------------------------------------------------------------------
| MAIN COMPONENT
|--------------------------------------------------------------------------
*/

const MaintenanceRequestStatistics = ({
  statistics = {},
  loading = false,
}) => {

  /*
  |--------------------------------------------------------------------------
  | EXTRACT STATISTICS
  |--------------------------------------------------------------------------
  */

  const total = toNumber(
    getStatisticValue(statistics, [
      "total",
      "total_requests",
      "total_maintenance_requests",
      "requests_count",
    ])
  );

  const pending = toNumber(
    getStatisticValue(statistics, ["pending"])
  );

  const approved = toNumber(
    getStatisticValue(statistics, ["approved"])
  );

  const rejected = toNumber(
    getStatisticValue(statistics, ["rejected"])
  );

  const assigned = toNumber(
    getStatisticValue(statistics, ["assigned"])
  );

  const inProgress = toNumber(
    getStatisticValue(statistics, [
      "in_progress",
      "inProgress",
    ])
  );

  const onHold = toNumber(
    getStatisticValue(statistics, [
      "on_hold",
      "onHold",
    ])
  );

  const completed = toNumber(
    getStatisticValue(statistics, ["completed"])
  );

  const cancelled = toNumber(
    getStatisticValue(statistics, ["cancelled"])
  );

  const overdue = toNumber(
    getStatisticValue(statistics, ["overdue"])
  );

  const emergency = toNumber(
    getStatisticValue(statistics, ["emergency"])
  );

  const totalCost = toNumber(
    getStatisticValue(statistics, [
      "total_cost",
      "totalCost",
      "maintenance_cost",
    ])
  );

  /*
  |--------------------------------------------------------------------------
  | PERCENTAGES
  |--------------------------------------------------------------------------
  */

  const overdueRate = getPercentage(overdue, total);

  const emergencyRate = getPercentage(emergency, total);

  const completionRate = getPercentage(completed, total);

  const activeRequests =
    pending +
    approved +
    assigned +
    inProgress +
    onHold;

  const activeRate = getPercentage(activeRequests, total);

  /*
  |--------------------------------------------------------------------------
  | LOADING STATE
  |--------------------------------------------------------------------------
  */

  if (loading) {
    return <MaintenanceRequestStatisticsSkeleton />;
  }

  /*
  |--------------------------------------------------------------------------
  | PRIMARY STATISTICS
  |--------------------------------------------------------------------------
  */

  const primaryStatistics = [
    {
      label: "Total Requests",
      value: formatNumber(total),
      icon: ClipboardList,
      iconWrapperClass: "bg-indigo-50",
      iconClass: "text-indigo-600",
      progress: total > 0 ? 100 : 0,
      progressClass: "bg-indigo-500",
      description: "All registered maintenance requests",
    },
    {
      label: "Overdue Requests",
      value: formatNumber(overdue),
      icon: Clock3,
      iconWrapperClass: "bg-rose-50",
      iconClass: "text-rose-600",
      progress: overdueRate,
      progressClass: "bg-rose-500",
      description: "Requests past their scheduled deadline",
    },
    {
      label: "Emergency Requests",
      value: formatNumber(emergency),
      icon: Siren,
      iconWrapperClass: "bg-orange-50",
      iconClass: "text-orange-600",
      progress: emergencyRate,
      progressClass: "bg-orange-500",
      description: "High-priority emergency maintenance",
    },
    {
      label: "Total Maintenance Cost",
      value: formatCurrency(totalCost),
      icon: Banknote,
      iconWrapperClass: "bg-emerald-50",
      iconClass: "text-emerald-600",
      progress: totalCost > 0 ? 100 : 0,
      progressClass: "bg-emerald-500",
      description: "Total recorded maintenance costs",
    },
  ];

  /*
  |--------------------------------------------------------------------------
  | REQUEST STATUS BREAKDOWN
  |--------------------------------------------------------------------------
  */

  const statusStatistics = [
    {
      label: "Pending",
      value: pending,
      icon: Clock3,
      iconClass: "text-amber-600",
      backgroundClass: "bg-amber-50",
      progressClass: "bg-amber-500",
    },
    {
      label: "Approved",
      value: approved,
      icon: BadgeCheck,
      iconClass: "text-blue-600",
      backgroundClass: "bg-blue-50",
      progressClass: "bg-blue-500",
    },
    {
      label: "Rejected",
      value: rejected,
      icon: XCircle,
      iconClass: "text-rose-600",
      backgroundClass: "bg-rose-50",
      progressClass: "bg-rose-500",
    },
    {
      label: "Assigned",
      value: assigned,
      icon: UserCheck,
      iconClass: "text-violet-600",
      backgroundClass: "bg-violet-50",
      progressClass: "bg-violet-500",
    },
    {
      label: "In Progress",
      value: inProgress,
      icon: PlayCircle,
      iconClass: "text-indigo-600",
      backgroundClass: "bg-indigo-50",
      progressClass: "bg-indigo-500",
    },
    {
      label: "On Hold",
      value: onHold,
      icon: PauseCircle,
      iconClass: "text-orange-600",
      backgroundClass: "bg-orange-50",
      progressClass: "bg-orange-500",
    },
    {
      label: "Completed",
      value: completed,
      icon: CheckCheck,
      iconClass: "text-emerald-600",
      backgroundClass: "bg-emerald-50",
      progressClass: "bg-emerald-500",
    },
    {
      label: "Cancelled",
      value: cancelled,
      icon: Ban,
      iconClass: "text-gray-600",
      backgroundClass: "bg-gray-100",
      progressClass: "bg-gray-500",
    },
  ];

  /*
  |--------------------------------------------------------------------------
  | RENDER
  |--------------------------------------------------------------------------
  */

  return (
    <section
      aria-label="Maintenance request statistics"
      className="min-w-0 space-y-5"
    >

      {/* ================================================================
          PRIMARY STATISTICS
      ================================================================ */}

      <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        {primaryStatistics.map((item) => (
          <StatisticCard
            key={item.label}
            {...item}
          />
        ))}

      </div>

      {/* ================================================================
          REQUEST STATUS BREAKDOWN
      ================================================================ */}

      <div className="min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">

        {/* Header */}

        <div className="flex items-center justify-between gap-4">

          <div className="min-w-0">

            <h3 className="truncate text-sm font-bold text-gray-900">
              Maintenance Request Status
            </h3>

            <p className="mt-1 truncate text-xs text-gray-500">
              Overview of maintenance request workflow statuses
            </p>

          </div>

          <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50">
            <Activity
              className="h-4 w-4 text-indigo-600"
              aria-hidden="true"
            />
          </div>

        </div>

        {/* Status Cards */}

        <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">

          {statusStatistics.map((item) => (
            <BreakdownCard
              key={item.label}
              {...item}
              total={total}
            />
          ))}

        </div>

        {/* ============================================================
            REQUEST SUMMARY
        ============================================================ */}

        <div className="mt-5 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">

          {/* Completion Rate */}

          <div>

            <div className="flex items-center justify-between gap-3">

              <div className="flex items-center gap-2">

                <CheckCircle2
                  className="h-4 w-4 text-emerald-500"
                  aria-hidden="true"
                />

                <span className="text-xs font-semibold text-gray-600">
                  Completion Rate
                </span>

              </div>

              <span className="text-sm font-bold text-emerald-600">
                {formatPercentage(completionRate)}
              </span>

            </div>

            <div className="mt-2 h-2 overflow-hidden rounded-full bg-gray-100">

              <div
                className="h-full rounded-full bg-emerald-500 transition-all duration-700"
                style={{
                  width: `${completionRate}%`,
                }}
              />

            </div>

            <p className="mt-2 text-xs text-gray-400">
              {formatNumber(completed)} completed out of{" "}
              {formatNumber(total)} requests
            </p>

          </div>

          {/* Active Requests */}

          <div>

            <div className="flex items-center justify-between gap-3">

              <div className="flex items-center gap-2">

                <Wrench
                  className="h-4 w-4 text-indigo-500"
                  aria-hidden="true"
                />

                <span className="text-xs font-semibold text-gray-600">
                  Active Requests
                </span>

              </div>

              <span className="text-sm font-bold text-indigo-600">
                {formatNumber(activeRequests)}
              </span>

            </div>

            <div className="mt-2 h-2 overflow-hidden rounded-full bg-gray-100">

              <div
                className="h-full rounded-full bg-indigo-500 transition-all duration-700"
                style={{
                  width: `${activeRate}%`,
                }}
              />

            </div>

            <p className="mt-2 text-xs text-gray-400">
              {formatPercentage(activeRate)} of all maintenance requests
            </p>

          </div>

        </div>

      </div>

    </section>
  );
};

export default MaintenanceRequestStatistics;
