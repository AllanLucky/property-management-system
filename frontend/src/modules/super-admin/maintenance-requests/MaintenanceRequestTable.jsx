
import {
  AlertTriangle,
  Banknote,
  CalendarDays,
  ClipboardList,
  Eye,
  FileText,
  Home,
  Pencil,
  Tag,
  UserRound,
  Wrench,
} from "lucide-react";

import { useMemo } from "react";
import { Link } from "react-router-dom";

import MaintenanceRequestStatusBadge from "./MaintenanceRequestStatusBadge";

const MAINTENANCE_INDEX_PATH = "/super-admin/maintenance";

/*
|--------------------------------------------------------------------------
| BASIC HELPERS
|--------------------------------------------------------------------------
*/

const isObject = (value) =>
  value !== null &&
  typeof value === "object" &&
  !Array.isArray(value);

const hasValue = (value) =>
  value !== null &&
  value !== undefined &&
  value !== "";

const formatDate = (value) => {
  if (!value) return "—";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) return "—";

  return new Intl.DateTimeFormat("en-KE", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
};

const formatCurrency = (value) => {
  const amount = Number(value ?? 0);

  return new Intl.NumberFormat("en-KE", {
    style: "currency",
    currency: "KES",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number.isFinite(amount) ? amount : 0);
};

const formatLabel = (value) => {
  if (!hasValue(value)) return "Unknown";

  return String(value)
    .replace(/[_-]/g, " ")
    .replace(/\b\w/g, (character) => character.toUpperCase());
};

const toBoolean = (value) => {
  if (typeof value === "boolean") return value;
  if (typeof value === "number") return value === 1;

  if (typeof value === "string") {
    return ["1", "true", "yes", "on"].includes(
      value.toLowerCase().trim()
    );
  }

  return false;
};

/*
|--------------------------------------------------------------------------
| API RESPONSE NORMALIZATION
|--------------------------------------------------------------------------
|
| Supports:
|
| 1. Axios:
|    { data: { status: true, data: [...] } }
|
| 2. Laravel response:
|    { status: true, data: [...] }
|
| 3. Direct array:
|    [...]
|
| 4. Paginated Laravel response:
|    { data: { data: [...], meta: {...} } }
|
|--------------------------------------------------------------------------
*/

const extractMaintenanceRows = (input) => {
  if (Array.isArray(input)) {
    return input;
  }

  if (!isObject(input)) {
    return [];
  }

  // Axios response containing Laravel response.
  if (isObject(input.data) && !Array.isArray(input.data)) {
    return extractMaintenanceRows(input.data);
  }

  // Laravel response with direct array.
  if (Array.isArray(input.data)) {
    return input.data;
  }

  // Paginated response.
  if (isObject(input.data)) {
    return extractMaintenanceRows(input.data);
  }

  // Alternative response structures.
  if (Array.isArray(input.requests)) {
    return input.requests;
  }

  if (Array.isArray(input.results)) {
    return input.results;
  }

  return [];
};

/*
|--------------------------------------------------------------------------
| RELATIONSHIP HELPERS
|--------------------------------------------------------------------------
*/

const getPropertyName = (property, propertyId) => {
  if (isObject(property)) {
    return (
      property.title ||
      property.name ||
      property.property_name ||
      (property.id ? `Property #${property.id}` : "—")
    );
  }

  return property || (propertyId ? `Property #${propertyId}` : "—");
};

const getApartmentName = (apartment, apartmentId) => {
  if (isObject(apartment)) {
    return (
      apartment.name ||
      apartment.title ||
      apartment.full_name ||
      (apartment.id ? `Apartment #${apartment.id}` : "—")
    );
  }

  return apartment || (apartmentId ? `Apartment #${apartmentId}` : "—");
};

const getUnitName = (unit, unitId) => {
  if (isObject(unit)) {
    return (
      unit.unit_number ||
      unit.unit_name ||
      unit.name ||
      unit.title ||
      (unit.id ? `Unit #${unit.id}` : "—")
    );
  }

  return unit || (unitId ? `Unit #${unitId}` : "—");
};

const getTenantName = (tenant, tenantId) => {
  if (isObject(tenant)) {
    const user = tenant.user || tenant.tenant_user || {};

    return (
      tenant.full_name ||
      tenant.name ||
      user.full_name ||
      [user.first_name, user.last_name]
        .filter(hasValue)
        .join(" ") ||
      [tenant.first_name, tenant.last_name]
        .filter(hasValue)
        .join(" ") ||
      tenant.email ||
      user.email ||
      (tenant.id ? `Tenant #${tenant.id}` : "—")
    );
  }

  return tenant || (tenantId ? `Tenant #${tenantId}` : "—");
};

const getCategoryName = (category, categoryId) => {
  if (isObject(category)) {
    return (
      category.name ||
      category.title ||
      category.label ||
      (category.id ? `Category #${category.id}` : "—")
    );
  }

  return category || (categoryId ? `Category #${categoryId}` : "—");
};

/*
|--------------------------------------------------------------------------
| REQUEST NORMALIZATION
|--------------------------------------------------------------------------
*/

const normalizeMaintenanceRequest = (request, index) => {
  const source = isObject(request?.data) &&
    !hasValue(request.id) &&
    !hasValue(request.reference)
    ? request.data
    : request;

  const requestId = source.id ?? source.request_id ?? null;

  return {
    key: requestId ?? source.reference ?? `request-${index}`,

    requestId,

    source,

    reference:
      source.reference ||
      source.request_reference ||
      "No reference",

    title:
      source.title ||
      source.subject ||
      "Untitled maintenance request",

    description:
      source.description ||
      "No description provided",

    property: getPropertyName(
      source.property,
      source.property_id
    ),

    apartment: getApartmentName(
      source.apartment,
      source.apartment_id
    ),

    unit: getUnitName(
      source.unit,
      source.unit_id
    ),

    tenant: getTenantName(
      source.tenant,
      source.tenant_id
    ),

    category: getCategoryName(
      source.category,
      source.category_id
    ),

    priority: formatLabel(source.priority),

    status: source.status || "unknown",

    isEmergency: toBoolean(source.is_emergency),

    estimatedCost: source.estimated_cost ?? 0,

    totalCost: source.total_cost ?? 0,

    createdAt:
      source.reported_at ||
      source.created_at ||
      source.createdAt,

    scheduledAt:
      source.scheduled_at ||
      source.scheduledAt,
  };
};

/*
|--------------------------------------------------------------------------
| PRIORITY BADGE
|--------------------------------------------------------------------------
*/

const MaintenancePriorityBadge = ({ priority }) => {
  const styles = {
    Low: "bg-gray-100 text-gray-600 ring-gray-500/20",
    Medium: "bg-blue-50 text-blue-700 ring-blue-600/20",
    High: "bg-orange-50 text-orange-700 ring-orange-600/20",
    Urgent: "bg-red-50 text-red-700 ring-red-600/20",
    Unknown: "bg-gray-100 text-gray-600 ring-gray-500/20",
  };

  return (
    <span
      className={`inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset ${styles[priority] || styles.Unknown
        }`}
    >
      {priority}
    </span>
  );
};

/*
|--------------------------------------------------------------------------
| EMERGENCY BADGE
|--------------------------------------------------------------------------
*/

const EmergencyBadge = () => (
  <span className="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-red-50 px-2 py-1 text-[10px] font-bold text-red-700 ring-1 ring-inset ring-red-600/20">
    <AlertTriangle className="h-3 w-3" />
    Emergency
  </span>
);

/*
|--------------------------------------------------------------------------
| REQUEST IDENTITY
|--------------------------------------------------------------------------
*/

const MaintenanceRequestIdentity = ({
  title,
  reference,
  mobile = false,
}) => (
  <div className="flex min-w-0 items-center gap-3">
    <div
      className={`flex shrink-0 items-center justify-center rounded-xl bg-indigo-50 ${mobile ? "h-11 w-11" : "h-10 w-10"
        }`}
    >
      <Wrench
        className={`text-indigo-600 ${mobile ? "h-5 w-5" : "h-4 w-4"
          }`}
      />
    </div>

    <div className="min-w-0">
      <div
        className="truncate text-sm font-bold text-gray-900"
        title={title}
      >
        {title}
      </div>

      <div
        className="mt-0.5 truncate text-[11px] font-medium text-gray-500"
        title={reference}
      >
        {reference}
      </div>
    </div>
  </div>
);

/*
|--------------------------------------------------------------------------
| TABLE SKELETON
|--------------------------------------------------------------------------
*/

const MaintenanceRequestTableSkeleton = () => (
  <div className="min-w-0">
    <div className="hidden overflow-x-auto lg:block">
      <table className="min-w-[1200px] w-full table-auto">
        <thead className="bg-gray-50/70">
          <tr>
            {[
              "Maintenance Request",
              "Property / Unit",
              "Tenant",
              "Priority",
              "Status",
              "Cost",
              "Reported Date",
              "Actions",
            ].map((heading) => (
              <th
                key={heading}
                className="whitespace-nowrap px-5 py-4 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500"
              >
                {heading}
              </th>
            ))}
          </tr>
        </thead>

        <tbody className="divide-y divide-gray-100">
          {Array.from({ length: 6 }).map((_, index) => (
            <tr key={index} className="animate-pulse">
              <td className="px-5 py-5">
                <div className="flex items-center gap-3">
                  <div className="h-10 w-10 rounded-xl bg-gray-200" />
                  <div className="flex-1 space-y-2">
                    <div className="h-3.5 w-36 rounded bg-gray-200" />
                    <div className="h-2.5 w-28 rounded bg-gray-100" />
                  </div>
                </div>
              </td>

              {Array.from({ length: 7 }).map((__, cellIndex) => (
                <td key={cellIndex} className="px-5 py-5">
                  <div className="h-4 w-20 rounded bg-gray-200" />
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>

    <div className="space-y-3 p-4 lg:hidden">
      {Array.from({ length: 4 }).map((_, index) => (
        <div
          key={index}
          className="animate-pulse rounded-xl border border-gray-100 p-4"
        >
          <div className="flex items-center gap-3">
            <div className="h-11 w-11 rounded-xl bg-gray-200" />
            <div className="flex-1 space-y-2">
              <div className="h-4 w-1/2 rounded bg-gray-200" />
              <div className="h-3 w-3/4 rounded bg-gray-100" />
            </div>
          </div>
          <div className="mt-5 grid grid-cols-2 gap-4">
            {Array.from({ length: 4 }).map((__, cellIndex) => (
              <div key={cellIndex} className="space-y-2">
                <div className="h-2.5 w-16 rounded bg-gray-100" />
                <div className="h-4 w-20 rounded bg-gray-200" />
              </div>
            ))}
          </div>
        </div>
      ))}
    </div>
  </div>
);

/*
|--------------------------------------------------------------------------
| MAIN COMPONENT
|--------------------------------------------------------------------------
*/

const MaintenanceRequestTable = ({
  requests = [],
  loading = false,
  onView,
  onEdit,
}) => {
  /*
  |--------------------------------------------------------------------------
  | NORMALIZE DATA
  |--------------------------------------------------------------------------
  */

  const normalizedRequests = useMemo(() => {
    const rows = extractMaintenanceRows(requests);

    return rows
      .filter((request) => isObject(request))
      .map(normalizeMaintenanceRequest);
  }, [requests]);

  /*
  |--------------------------------------------------------------------------
  | DEBUGGING
  |--------------------------------------------------------------------------
  |
  | Check the browser console to confirm the data reaching
  | this component.
  |
  */

  console.log("MaintenanceRequestTable received:", requests);
  console.log("Normalized maintenance rows:", normalizedRequests);

  /*
  |--------------------------------------------------------------------------
  | ACTIONS
  |--------------------------------------------------------------------------
  */

  const renderActions = (request, mobile = false) => {
    if (!request.requestId) {
      return (
        <span className="text-xs text-gray-400">
          No request ID
        </span>
      );
    }

    const requestUrl = `${MAINTENANCE_INDEX_PATH}/${encodeURIComponent(
      request.requestId
    )}`;

    const editUrl = `${requestUrl}/edit`;

    const viewClass = mobile
      ? "inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-gray-50 px-3 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100"
      : "inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white text-gray-500 hover:bg-gray-100 hover:text-gray-700";

    const editClass = mobile
      ? "inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-gray-50 px-3 py-2.5 text-sm font-semibold text-gray-700 hover:bg-blue-50 hover:text-blue-600"
      : "inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white text-gray-500 hover:bg-blue-50 hover:text-blue-600";

    return (
      <div
        className={`flex items-center ${mobile ? "gap-2" : "justify-end gap-1.5"
          }`}
      >
        <Link
          to={requestUrl}
          onClick={(event) => {
            if (typeof onView === "function") {
              event.preventDefault();
              onView(request.requestId, request.source);
            }
          }}
          className={viewClass}
          title="View maintenance request"
        >
          <Eye className={mobile ? "h-4 w-4" : "h-3.5 w-3.5"} />
          {mobile && "View"}
        </Link>

        <Link
          to={editUrl}
          onClick={(event) => {
            if (typeof onEdit === "function") {
              event.preventDefault();
              onEdit(request.requestId, request.source);
            }
          }}
          className={editClass}
          title="Edit maintenance request"
        >
          <Pencil className={mobile ? "h-4 w-4" : "h-3.5 w-3.5"} />
          {mobile && "Edit"}
        </Link>
      </div>
    );
  };

  /*
  |--------------------------------------------------------------------------
  | LOADING
  |--------------------------------------------------------------------------
  */

  if (loading && normalizedRequests.length === 0) {
    return <MaintenanceRequestTableSkeleton />;
  }

  /*
  |--------------------------------------------------------------------------
  | EMPTY STATE
  |--------------------------------------------------------------------------
  */

  if (normalizedRequests.length === 0) {
    return (
      <div className="px-6 py-16 text-center">
        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100">
          <ClipboardList className="h-7 w-7 text-gray-400" />
        </div>

        <h3 className="mt-4 text-sm font-semibold text-gray-900">
          No maintenance requests found
        </h3>

        <p className="mx-auto mt-1 max-w-md text-sm text-gray-500">
          There are no maintenance requests available to display.
          Try adjusting your filters or create a new request.
        </p>

        <Link
          to={`${MAINTENANCE_INDEX_PATH}/create`}
          className="mt-5 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
        >
          <Wrench className="h-4 w-4" />
          Create Request
        </Link>
      </div>
    );
  }

  /*
  |--------------------------------------------------------------------------
  | DESKTOP TABLE AND MOBILE CARDS
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0">
      {/* DESKTOP TABLE */}

      <div className="hidden overflow-x-auto lg:block">
        <table className="min-w-[1200px] w-full table-auto">
          <thead className="bg-gray-50/70">
            <tr>
              {[
                "Maintenance Request",
                "Property / Unit",
                "Tenant",
                "Priority",
                "Status",
                "Cost",
                "Reported Date",
                "Actions",
              ].map((heading) => (
                <th
                  key={heading}
                  className={`min-w-[130px] whitespace-nowrap px-5 py-4 text-[10px] font-bold uppercase tracking-wider text-gray-500 ${heading === "Actions" ? "text-right" : "text-left"
                    }`}
                >
                  {heading}
                </th>
              ))}
            </tr>
          </thead>

          <tbody className="divide-y divide-gray-100 bg-white">
            {normalizedRequests.map((request) => (
              <tr
                key={request.key}
                className="group transition-colors hover:bg-gray-50/60"
              >
                {/* REQUEST */}

                <td className="px-5 py-5 align-middle">
                  <div className="min-w-[220px]">
                    <MaintenanceRequestIdentity
                      title={request.title}
                      reference={request.reference}
                    />

                    {request.isEmergency && (
                      <div className="mt-2 pl-[52px]">
                        <EmergencyBadge />
                      </div>
                    )}
                  </div>
                </td>

                {/* PROPERTY / UNIT */}

                <td className="px-5 py-5 align-middle">
                  <div className="flex items-start gap-2">
                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50">
                      <Home className="h-3.5 w-3.5 text-blue-600" />
                    </div>

                    <div className="min-w-0">
                      <div className="max-w-[180px] truncate text-sm font-bold text-gray-800">
                        {request.property}
                      </div>

                      <div className="mt-0.5 max-w-[180px] truncate text-[11px] text-gray-500">
                        {request.apartment} · {request.unit}
                      </div>
                    </div>
                  </div>
                </td>

                {/* TENANT / CATEGORY */}

                <td className="px-5 py-5 align-middle">
                  <div className="flex items-center gap-2">
                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50">
                      <UserRound className="h-3.5 w-3.5 text-indigo-600" />
                    </div>

                    <div className="min-w-0">
                      <div className="max-w-[140px] truncate text-sm font-semibold text-gray-700">
                        {request.tenant}
                      </div>

                      <div className="mt-0.5 max-w-[140px] truncate text-[11px] text-gray-500">
                        {request.category}
                      </div>
                    </div>
                  </div>
                </td>

                {/* PRIORITY */}

                <td className="px-5 py-5 align-middle">
                  <MaintenancePriorityBadge priority={request.priority} />
                </td>

                {/* STATUS */}

                <td className="px-5 py-5 align-middle">
                  <MaintenanceRequestStatusBadge
                    status={request.status}
                    size="sm"
                  />
                </td>

                {/* COST */}

                <td className="px-5 py-5 align-middle">
                  <div className="flex items-center gap-2">
                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50">
                      <Banknote className="h-3.5 w-3.5 text-emerald-600" />
                    </div>

                    <div>
                      <div className="whitespace-nowrap text-sm font-bold text-gray-800">
                        {formatCurrency(request.estimatedCost)}
                      </div>

                      <div className="mt-0.5 whitespace-nowrap text-[11px] text-gray-500">
                        Actual: {formatCurrency(request.totalCost)}
                      </div>
                    </div>
                  </div>
                </td>

                {/* REPORTED DATE */}

                <td className="px-5 py-5 align-middle">
                  <div className="flex items-center gap-2">
                    <CalendarDays className="h-3.5 w-3.5 shrink-0 text-gray-400" />

                    <div>
                      <span className="whitespace-nowrap text-sm font-medium text-gray-700">
                        {formatDate(request.createdAt)}
                      </span>

                      {request.scheduledAt && (
                        <div className="mt-0.5 whitespace-nowrap text-[11px] text-gray-500">
                          Scheduled: {formatDate(request.scheduledAt)}
                        </div>
                      )}
                    </div>
                  </div>
                </td>

                {/* ACTIONS */}

                <td className="px-5 py-5 align-middle">
                  {renderActions(request)}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* MOBILE CARDS */}

      <div className="divide-y divide-gray-100 lg:hidden">
        {normalizedRequests.map((request) => (
          <div key={request.key} className="p-4 hover:bg-gray-50/60">
            <div className="flex items-start justify-between gap-3">
              <div className="min-w-0 flex-1">
                <MaintenanceRequestIdentity
                  title={request.title}
                  reference={request.reference}
                  mobile
                />

                {request.isEmergency && (
                  <div className="mt-2 pl-14">
                    <EmergencyBadge />
                  </div>
                )}
              </div>

              <MaintenanceRequestStatusBadge
                status={request.status}
                size="sm"
              />
            </div>

            <div className="mt-5 grid grid-cols-2 gap-x-4 gap-y-5 rounded-xl bg-gray-50/70 p-3">
              <div className="min-w-0">
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <Home className="h-3 w-3" />
                  Property
                </div>
                <div className="mt-1.5 truncate text-sm font-bold text-gray-800">
                  {request.property}
                </div>
                <div className="mt-0.5 truncate text-xs text-gray-500">
                  {request.apartment}
                </div>
              </div>

              <div className="min-w-0">
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <Home className="h-3 w-3" />
                  Unit
                </div>
                <div className="mt-1.5 truncate text-sm font-semibold text-gray-800">
                  {request.unit}
                </div>
              </div>

              <div className="min-w-0">
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <UserRound className="h-3 w-3" />
                  Tenant
                </div>
                <div className="mt-1.5 truncate text-sm font-semibold text-gray-800">
                  {request.tenant}
                </div>
              </div>

              <div className="min-w-0">
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <Tag className="h-3 w-3" />
                  Category
                </div>
                <div className="mt-1.5 truncate text-sm font-semibold text-gray-800">
                  {request.category}
                </div>
              </div>

              <div>
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <AlertTriangle className="h-3 w-3" />
                  Priority
                </div>
                <div className="mt-1.5">
                  <MaintenancePriorityBadge priority={request.priority} />
                </div>
              </div>

              <div>
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <Banknote className="h-3 w-3" />
                  Estimated Cost
                </div>
                <div className="mt-1.5 truncate text-sm font-bold text-gray-800">
                  {formatCurrency(request.estimatedCost)}
                </div>
              </div>

              <div>
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <Banknote className="h-3 w-3" />
                  Actual Cost
                </div>
                <div className="mt-1.5 truncate text-sm font-bold text-gray-800">
                  {formatCurrency(request.totalCost)}
                </div>
              </div>

              <div>
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <CalendarDays className="h-3 w-3" />
                  Reported Date
                </div>
                <div className="mt-1.5 truncate text-sm font-medium text-gray-800">
                  {formatDate(request.createdAt)}
                </div>
              </div>

              <div>
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <CalendarDays className="h-3 w-3" />
                  Scheduled Date
                </div>
                <div className="mt-1.5 truncate text-sm font-medium text-gray-800">
                  {formatDate(request.scheduledAt)}
                </div>
              </div>
            </div>

            {request.description !== "No description provided" && (
              <div className="mt-3 rounded-lg border border-gray-100 p-3">
                <div className="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                  <FileText className="h-3 w-3" />
                  Description
                </div>
                <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-gray-600">
                  {request.description}
                </p>
              </div>
            )}

            <div className="mt-4">
              {renderActions(request, true)}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};

export default MaintenanceRequestTable;
