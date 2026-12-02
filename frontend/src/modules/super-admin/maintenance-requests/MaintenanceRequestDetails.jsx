
import {
  useCallback,
  useEffect,
  useMemo,
} from "react";

import {
  AlertCircle,
  ArrowLeft,
  AlertTriangle,
  Banknote,
  CalendarDays,
  CheckCircle2,
  Clock,
  Edit,
  FileText,
  Hash,
  Home,
  Tag,
  UserRound,
  RefreshCw,
  ShieldCheck,
  Wrench,
  XCircle,
  Wallet,
  Building2,
  CircleDollarSign,
  CalendarCheck,
  UserCheck,
} from "lucide-react";

import {
  useNavigate,
  useParams,
} from "react-router-dom";

import useMaintenanceRequests from "../../../hooks/useMaintenanceRequests";

import MaintenanceRequestStatusBadge from "./MaintenanceRequestStatusBadge";

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

const MAINTENANCE_INDEX_PATH = "/super-admin/maintenance";

const MAINTENANCE_EDIT_PATH = (id) =>
  `${MAINTENANCE_INDEX_PATH}/${encodeURIComponent(id)}/edit`;

/*
|--------------------------------------------------------------------------
| General Helpers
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
| API Response Extraction
|--------------------------------------------------------------------------
*/

const isMaintenanceRequestRecord = (candidate) =>
  isObject(candidate) &&
  hasValue(candidate.id) &&
  (
    hasValue(candidate.reference) ||
    hasValue(candidate.title)
  );

const getMaintenanceRequestRecord = (response) => {
  if (!isObject(response)) {
    return null;
  }

  if (isMaintenanceRequestRecord(response)) {
    return response;
  }

  const candidates = [
    response.maintenance_request,
    response.maintenanceRequest,
    response.request,

    response.data?.maintenance_request,
    response.data?.maintenanceRequest,
    response.data?.request,

    response.data?.data?.maintenance_request,
    response.data?.data?.maintenanceRequest,
    response.data?.data?.request,
    response.data?.data,

    response.data,

    response.payload?.maintenance_request,
    response.payload?.maintenanceRequest,
    response.payload?.request,
    response.payload?.data,
    response.payload,
  ];

  for (const candidate of candidates) {
    if (isMaintenanceRequestRecord(candidate)) {
      return candidate;
    }
  }

  return null;
};

/*
|--------------------------------------------------------------------------
| Error Handling
|--------------------------------------------------------------------------
*/

const getErrorMessage = (error) => {
  if (typeof error === "string") {
    return error;
  }

  return (
    error?.response?.data?.message ||
    error?.response?.data?.errors?.request?.[0] ||
    error?.response?.data?.errors?.id?.[0] ||
    error?.data?.message ||
    error?.message ||
    "Unable to load maintenance request information. Please try again."
  );
};

/*
|--------------------------------------------------------------------------
| Formatting Helpers
|--------------------------------------------------------------------------
*/

const formatDate = (date) => {
  if (!date) {
    return "Not available";
  }

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return "Not available";
  }

  return new Intl.DateTimeFormat("en-KE", {
    day: "2-digit",
    month: "long",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(parsedDate);
};

const formatCurrency = (value) => {
  if (!hasValue(value)) {
    return "KES 0";
  }

  const amount = Number(value);

  if (!Number.isFinite(amount)) {
    return "KES 0";
  }

  return new Intl.NumberFormat("en-KE", {
    style: "currency",
    currency: "KES",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(amount);
};

const formatLabel = (value) => {
  if (!hasValue(value)) {
    return "Not available";
  }

  return String(value)
    .replace(/[_-]/g, " ")
    .replace(/\b\w/g, (character) =>
      character.toUpperCase()
    );
};

/*
|--------------------------------------------------------------------------
| Relationship Helpers
|--------------------------------------------------------------------------
*/

const getRelationshipName = (value, fallback = null) => {
  if (isObject(value)) {
    return (
      value.title ||
      value.full_name ||
      value.name ||
      value.unit_number ||
      value.unit_name ||
      value.reference ||
      value.label ||
      fallback ||
      "Not available"
    );
  }

  return hasValue(value)
    ? String(value)
    : fallback || "Not available";
};

const getUserName = (user, fallback = null) => {
  if (!isObject(user)) {
    return getRelationshipName(user, fallback);
  }

  return (
    user.full_name ||
    [user.first_name, user.last_name]
      .filter(hasValue)
      .join(" ") ||
    user.name ||
    user.email ||
    fallback ||
    "Not available"
  );
};

const getTenantName = (tenant, fallback = null) => {
  if (!isObject(tenant)) {
    return getRelationshipName(tenant, fallback);
  }

  const user = tenant.user || tenant.tenant_user || {};

  const userName = getUserName(user, null);

  return (
    tenant.full_name ||
    (
      userName !== "Not available"
        ? userName
        : null
    ) ||
    [tenant.first_name, tenant.last_name]
      .filter(hasValue)
      .join(" ") ||
    tenant.email ||
    fallback ||
    "Not available"
  );
};

const getPropertyName = (property, fallback = null) => {
  if (!isObject(property)) {
    return getRelationshipName(property, fallback);
  }

  return (
    property.title ||
    property.property_name ||
    property.name ||
    fallback ||
    "Not available"
  );
};

/*
|--------------------------------------------------------------------------
| Status Helpers
|--------------------------------------------------------------------------
*/

const getStatus = (request) => {
  return request?.status || "unknown";
};

const getPriority = (request) => {
  return formatLabel(request?.priority);
};

const getPriorityConfiguration = (priority) => {
  const configurations = {
    Low: "bg-gray-100 text-gray-600 ring-gray-500/20",
    Medium: "bg-blue-50 text-blue-700 ring-blue-600/20",
    High: "bg-orange-50 text-orange-700 ring-orange-600/20",
    Urgent: "bg-red-50 text-red-700 ring-red-600/20",
  };

  return (
    configurations[priority] ||
    "bg-gray-100 text-gray-600 ring-gray-500/20"
  );
};

/*
|--------------------------------------------------------------------------
| Detail Item Component
|--------------------------------------------------------------------------
*/

const DetailItem = ({
  icon: Icon,
  label,
  value,
  description,
}) => {
  return (
    <div className="flex min-w-0 gap-3 rounded-xl border border-slate-100 bg-white p-4 transition hover:border-slate-200 hover:shadow-sm">
      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-600">
        <Icon className="h-5 w-5" />
      </div>

      <div className="min-w-0 flex-1">
        <p className="text-xs font-medium uppercase tracking-wide text-slate-400">
          {label}
        </p>

        <p className="mt-1 break-words text-sm font-semibold text-slate-800">
          {hasValue(value) ? value : "Not available"}
        </p>

        {description && (
          <p className="mt-1 text-xs text-slate-400">
            {description}
          </p>
        )}
      </div>
    </div>
  );
};

/*
|--------------------------------------------------------------------------
| Section Header
|--------------------------------------------------------------------------
*/

const SectionHeader = ({ title, description }) => (
  <div className="mb-5">
    <h3 className="text-base font-bold text-slate-900">
      {title}
    </h3>

    {description && (
      <p className="mt-1 text-sm text-slate-500">
        {description}
      </p>
    )}
  </div>
);

/*
|--------------------------------------------------------------------------
| Information Panel
|--------------------------------------------------------------------------
*/

const InformationPanel = ({
  icon: Icon,
  title,
  children,
  variant = "default",
}) => {
  const variants = {
    default: "border-slate-200 bg-slate-50/70 text-slate-700",
    danger: "border-red-100 bg-red-50/50 text-red-700",
    success: "border-emerald-100 bg-emerald-50/50 text-emerald-700",
    warning: "border-amber-100 bg-amber-50/50 text-amber-700",
  };

  return (
    <div className={`mt-4 rounded-xl border p-4 ${variants[variant]}`}>
      <div className="flex items-center gap-2 text-sm font-bold">
        <Icon className="h-4 w-4" />
        {title}
      </div>

      <div className="mt-2 whitespace-pre-wrap text-sm leading-relaxed">
        {children}
      </div>
    </div>
  );
};

/*
|--------------------------------------------------------------------------
| Loading Skeleton
|--------------------------------------------------------------------------
*/

const MaintenanceRequestDetailsSkeleton = () => {
  return (
    <div
      className="min-w-0 animate-pulse space-y-6"
      role="status"
      aria-label="Loading maintenance request details"
    >
      <div className="flex flex-col justify-between gap-4 sm:flex-row">
        <div className="space-y-2">
          <div className="h-6 w-56 rounded bg-slate-200" />
          <div className="h-4 w-72 rounded bg-slate-100" />
        </div>

        <div className="h-10 w-36 rounded-xl bg-slate-200" />
      </div>

      <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div className="border-b border-slate-100 p-6">
          <div className="flex items-center gap-4">
            <div className="h-16 w-16 rounded-2xl bg-slate-200" />

            <div className="flex-1 space-y-3">
              <div className="h-5 w-48 rounded bg-slate-200" />
              <div className="h-4 w-32 rounded bg-slate-100" />
            </div>
          </div>
        </div>

        <div className="space-y-8 p-6">
          {Array.from({ length: 5 }).map((_, sectionIndex) => (
            <div key={sectionIndex}>
              <div className="mb-5 h-5 w-48 rounded bg-slate-200" />

              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {Array.from({ length: 3 }).map((__, index) => (
                  <div
                    key={index}
                    className="h-24 rounded-xl bg-slate-100"
                  />
                ))}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

/*
|--------------------------------------------------------------------------
| Maintenance Request Details Component
|--------------------------------------------------------------------------
*/

const MaintenanceRequestDetails = () => {
  const navigate = useNavigate();
  const { id } = useParams();

  /*
  |--------------------------------------------------------------------------
  | Maintenance Requests Hook
  |--------------------------------------------------------------------------
  */

  const {
    selectedRequest,
    fetchMaintenanceRequest,
    loading,
    error,
    clearError,
  } = useMaintenanceRequests();

  /*
  |--------------------------------------------------------------------------
  | Resolve Maintenance Request
  |--------------------------------------------------------------------------
  */

  const maintenanceRequest = useMemo(
    () => getMaintenanceRequestRecord(selectedRequest),
    [selectedRequest]
  );

  const isCorrectRequest = useMemo(
    () =>
      Boolean(
        maintenanceRequest &&
        String(maintenanceRequest.id) === String(id)
      ),
    [maintenanceRequest, id]
  );

  /*
  |--------------------------------------------------------------------------
  | Fetch Maintenance Request Details
  |--------------------------------------------------------------------------
  */

  const loadMaintenanceRequest = useCallback(async () => {
    if (!id) {
      return;
    }

    try {
      clearError?.();

      await fetchMaintenanceRequest(id);
    } catch (requestError) {
      console.error(
        "[MaintenanceRequestDetails] Failed to load maintenance request:",
        requestError
      );
    }
  }, [
    id,
    fetchMaintenanceRequest,
    clearError,
  ]);

  useEffect(() => {
    loadMaintenanceRequest();
  }, [loadMaintenanceRequest]);

  /*
  |--------------------------------------------------------------------------
  | Navigation
  |--------------------------------------------------------------------------
  */

  const handleBack = useCallback(() => {
    navigate(MAINTENANCE_INDEX_PATH);
  }, [navigate]);

  const handleEdit = useCallback(() => {
    if (!id) {
      return;
    }

    navigate(MAINTENANCE_EDIT_PATH(id));
  }, [id, navigate]);

  /*
  |--------------------------------------------------------------------------
  | Retry
  |--------------------------------------------------------------------------
  */

  const handleRetry = useCallback(() => {
    loadMaintenanceRequest();
  }, [loadMaintenanceRequest]);

  /*
  |--------------------------------------------------------------------------
  | Loading State
  |--------------------------------------------------------------------------
  */

  if (loading && !isCorrectRequest) {
    return <MaintenanceRequestDetailsSkeleton />;
  }

  /*
  |--------------------------------------------------------------------------
  | Request Not Found / Error State
  |--------------------------------------------------------------------------
  */

  if (!isCorrectRequest) {
    const errorMessage = id
      ? getErrorMessage(error)
      : "A maintenance request ID was not provided.";

    return (
      <div className="min-w-0 space-y-6">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 className="text-xl font-bold text-slate-900">
              Maintenance Request Details
            </h1>

            <p className="mt-1 text-sm text-slate-500">
              View maintenance request information.
            </p>
          </div>

          <button
            type="button"
            onClick={handleBack}
            className="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
          >
            <ArrowLeft className="h-4 w-4" />
            Back to Requests
          </button>
        </div>

        <div className="rounded-2xl border border-red-200 bg-white p-8 text-center shadow-sm">
          <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-red-600">
            <AlertCircle className="h-7 w-7" />
          </div>

          <h2 className="mt-4 text-lg font-bold text-slate-900">
            Unable to Load Maintenance Request
          </h2>

          <p className="mx-auto mt-2 max-w-md text-sm text-slate-500">
            {errorMessage}
          </p>

          <div className="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
            <button
              type="button"
              onClick={handleRetry}
              disabled={loading || !id}
              className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <RefreshCw className="h-4 w-4" />
              Try Again
            </button>

            <button
              type="button"
              onClick={handleBack}
              className="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
            >
              <ArrowLeft className="h-4 w-4" />
              Back to Requests
            </button>
          </div>
        </div>
      </div>
    );
  }

  /*
  |--------------------------------------------------------------------------
  | Maintenance Request Information
  |--------------------------------------------------------------------------
  */

  const request = maintenanceRequest;

  const status = getStatus(request);
  const priority = getPriority(request);
  const isEmergency = toBoolean(request.is_emergency);

  const property = getPropertyName(
    request.property,
    request.property_id
      ? `Property #${request.property_id}`
      : null
  );

  const apartment = getRelationshipName(
    request.apartment,
    request.apartment_id
      ? `Apartment #${request.apartment_id}`
      : null
  );

  const unit = getRelationshipName(
    request.unit,
    request.unit_id
      ? `Unit #${request.unit_id}`
      : null
  );

  const tenant = getTenantName(
    request.tenant,
    request.tenant_id
      ? `Tenant #${request.tenant_id}`
      : null
  );

  const category = getRelationshipName(
    request.category,
    request.category_id
      ? `Category #${request.category_id}`
      : null
  );

  const reporter = getUserName(
    request.reporter,
    request.reported_by
      ? `User #${request.reported_by}`
      : null
  );

  const approver = getUserName(
    request.approver,
    request.approved_by
      ? `User #${request.approved_by}`
      : null
  );

  const assigner = getUserName(
    request.assigner,
    request.assigned_by
      ? `User #${request.assigned_by}`
      : null
  );

  const reference =
    request.reference ||
    request.request_reference ||
    `#${request.id}`;

  const estimatedCost = Number(request.estimated_cost || 0);
  const totalCost = Number(request.total_cost || 0);

  const costDifference =
    Number.isFinite(totalCost - estimatedCost)
      ? totalCost - estimatedCost
      : 0;

  const progress = Number(
    request.progress_percentage ??
    request.progress ??
    0
  );

  const validProgress = Number.isFinite(progress)
    ? Math.min(100, Math.max(0, progress))
    : 0;

  /*
  |--------------------------------------------------------------------------
  | Main Render
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0 space-y-6">
      {/* PAGE HEADER */}

      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="text-xl font-bold text-slate-900">
              Maintenance Request Details
            </h1>

            <MaintenanceRequestStatusBadge
              status={status}
              size="sm"
            />

            {isEmergency && (
              <span className="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                <AlertTriangle className="h-3.5 w-3.5" />
                Emergency
              </span>
            )}
          </div>

          <p className="mt-1 text-sm text-slate-500">
            View complete information about this maintenance request.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={handleBack}
            className="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
          >
            <ArrowLeft className="h-4 w-4" />
            Back
          </button>

          <button
            type="button"
            onClick={handleEdit}
            className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-800"
          >
            <Edit className="h-4 w-4" />
            Edit Request
          </button>
        </div>
      </div>

      {/* REQUEST PROFILE */}

      <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div className="border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white p-6">
          <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div className="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-sm">
              <Wrench className="h-8 w-8" />
            </div>

            <div className="min-w-0 flex-1">
              <div className="flex flex-wrap items-center gap-3">
                <h2 className="text-2xl font-bold text-slate-900">
                  {request.title || "Untitled Maintenance Request"}
                </h2>

                <span className="rounded-lg border border-slate-200 bg-white px-3 py-1 text-sm font-bold tracking-wider text-slate-700">
                  {reference}
                </span>
              </div>

              <p className="mt-1 break-words text-sm text-slate-500">
                {request.description || "No description available."}
              </p>

              <p className="mt-2 text-xs text-slate-400">
                Request ID: #{request.id}
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <MaintenanceRequestStatusBadge
                status={status}
                size="md"
              />

              <span
                className={`inline-flex items-center rounded-xl px-3 py-2 text-xs font-semibold ring-1 ring-inset ${getPriorityConfiguration(
                  priority
                )}`}
              >
                {priority} Priority
              </span>
            </div>
          </div>

          {/* PROGRESS */}

          {hasValue(request.progress_percentage ?? request.progress) && (
            <div className="mt-6 rounded-xl border border-slate-200 bg-white p-4">
              <div className="mb-2 flex items-center justify-between">
                <span className="text-xs font-semibold text-slate-600">
                  Maintenance Progress
                </span>

                <span className="text-sm font-bold text-slate-900">
                  {validProgress}%
                </span>
              </div>

              <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                <div
                  className="h-full rounded-full bg-indigo-600 transition-all"
                  style={{ width: `${validProgress}%` }}
                />
              </div>
            </div>
          )}
        </div>

        {/* GENERAL INFORMATION */}

        <div className="p-6">
          <SectionHeader
            title="General Information"
            description="Maintenance request identification and classification."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem
              icon={Hash}
              label="Request Reference"
              value={reference}
              description="Unique maintenance request reference"
            />

            <DetailItem
              icon={FileText}
              label="Request Title"
              value={request.title}
              description="Maintenance issue reported"
            />

            <DetailItem
              icon={Tag}
              label="Maintenance Category"
              value={category}
              description="Request classification"
            />

            <DetailItem
              icon={AlertTriangle}
              label="Priority"
              value={priority}
              description="Maintenance urgency level"
            />

            <DetailItem
              icon={ShieldCheck}
              label="Request Status"
              value={formatLabel(status)}
              description="Current request workflow status"
            />

            <DetailItem
              icon={AlertCircle}
              label="Emergency Request"
              value={isEmergency ? "Yes — Emergency" : "No"}
              description="Emergency classification"
            />
          </div>
        </div>

        {/* PROPERTY AND TENANT */}

        <div className="border-t border-slate-100 p-6">
          <SectionHeader
            title="Property & Tenant Information"
            description="Property, apartment, unit, and tenant associated with this request."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem
              icon={Building2}
              label="Property"
              value={property}
              description={`Property ID: ${request.property_id ?? "Not available"}`}
            />

            <DetailItem
              icon={Home}
              label="Apartment"
              value={apartment}
              description={`Apartment ID: ${request.apartment_id ?? "Not available"}`}
            />

            <DetailItem
              icon={Home}
              label="Unit"
              value={unit}
              description={`Unit ID: ${request.unit_id ?? "Not available"}`}
            />

            <DetailItem
              icon={UserRound}
              label="Tenant"
              value={tenant}
              description={`Tenant ID: ${request.tenant_id ?? "Not available"}`}
            />

            <DetailItem
              icon={Tag}
              label="Category ID"
              value={request.category_id}
              description="Maintenance category record"
            />

            <DetailItem
              icon={UserCheck}
              label="Reported By"
              value={reporter}
              description={`User ID: ${request.reported_by ?? "Not available"}`}
            />
          </div>
        </div>

        {/* SCHEDULING AND PROGRESS */}

        <div className="border-t border-slate-100 p-6">
          <SectionHeader
            title="Scheduling & Progress"
            description="Important dates throughout the maintenance request lifecycle."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem
              icon={CalendarDays}
              label="Date Reported"
              value={formatDate(
                request.reported_at || request.created_at
              )}
              description="Request reporting date"
            />

            <DetailItem
              icon={CalendarCheck}
              label="Scheduled Date"
              value={formatDate(request.scheduled_at)}
              description="Planned maintenance date"
            />

            <DetailItem
              icon={Clock}
              label="Started Date"
              value={formatDate(request.started_at)}
              description="When maintenance work started"
            />

            <DetailItem
              icon={CheckCircle2}
              label="Completed Date"
              value={formatDate(request.completed_at)}
              description="When maintenance work was completed"
            />

            <DetailItem
              icon={CalendarDays}
              label="Rejected Date"
              value={formatDate(request.rejected_at)}
              description="When the request was rejected"
            />

            <DetailItem
              icon={CalendarDays}
              label="Cancelled Date"
              value={formatDate(request.cancelled_at)}
              description="When the request was cancelled"
            />
          </div>
        </div>

        {/* FINANCIAL INFORMATION */}

        <div className="border-t border-slate-100 p-6">
          <SectionHeader
            title="Financial Information"
            description="Estimated and recorded maintenance expenses."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem
              icon={Banknote}
              label="Estimated Cost"
              value={formatCurrency(request.estimated_cost)}
              description="Expected maintenance expenditure"
            />

            <DetailItem
              icon={Wallet}
              label="Total Cost"
              value={formatCurrency(request.total_cost)}
              description="Recorded total maintenance cost"
            />

            <DetailItem
              icon={CircleDollarSign}
              label="Cost Difference"
              value={formatCurrency(costDifference)}
              description={
                costDifference > 0
                  ? "Actual cost exceeds estimate"
                  : costDifference < 0
                    ? "Actual cost is below estimate"
                    : "Actual and estimated costs match"
              }
            />
          </div>
        </div>

        {/* REVIEW AND COMPLETION */}

        <div className="border-t border-slate-100 p-6">
          <SectionHeader
            title="Review & Completion Information"
            description="Administrative decisions and maintenance completion notes."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem
              icon={UserCheck}
              label="Approved By"
              value={approver}
              description={`User ID: ${request.approved_by ?? "Not available"}`}
            />

            <DetailItem
              icon={UserRound}
              label="Assigned By"
              value={assigner}
              description={`User ID: ${request.assigned_by ?? "Not available"}`}
            />

            <DetailItem
              icon={Clock}
              label="Last Updated"
              value={formatDate(request.updated_at)}
              description="Most recent request modification"
            />
          </div>

          {request.rejection_reason && (
            <InformationPanel
              icon={XCircle}
              title="Rejection Reason"
              variant="danger"
            >
              {request.rejection_reason}
            </InformationPanel>
          )}

          {request.cancellation_reason && (
            <InformationPanel
              icon={XCircle}
              title="Cancellation Reason"
              variant="warning"
            >
              {request.cancellation_reason}
            </InformationPanel>
          )}

          {request.completion_notes && (
            <InformationPanel
              icon={CheckCircle2}
              title="Completion Notes"
              variant="success"
            >
              {request.completion_notes}
            </InformationPanel>
          )}

          {request.approval_notes && (
            <InformationPanel
              icon={ShieldCheck}
              title="Approval Notes"
            >
              {request.approval_notes}
            </InformationPanel>
          )}
        </div>

        {/* DESCRIPTION */}

        <div className="border-t border-slate-100 bg-slate-50/70 p-6">
          <SectionHeader
            title="Request Description"
            description="Detailed description of the reported maintenance issue."
          />

          <div className="rounded-xl border border-slate-200 bg-white p-4">
            <p className="whitespace-pre-wrap text-sm leading-relaxed text-slate-700">
              {request.description || "No description provided."}
            </p>
          </div>
        </div>

        {/* RECORD INFORMATION */}

        <div className="border-t border-slate-100 bg-slate-50/70 p-6">
          <SectionHeader
            title="Record Information"
            description="Maintenance request record creation and modification details."
          />

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <DetailItem
              icon={CalendarDays}
              label="Date Created"
              value={formatDate(request.created_at)}
              description="Maintenance request registration date"
            />

            <DetailItem
              icon={Clock}
              label="Last Updated"
              value={formatDate(request.updated_at)}
              description="Most recent modification"
            />
          </div>
        </div>
      </div>

      {/* FOOTER ACTIONS */}

      <div className="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
        <div>
          <p className="text-sm font-semibold text-slate-800">
            Manage {reference}
          </p>

          <p className="mt-1 text-xs text-slate-500">
            You can update this maintenance request's information.
          </p>
        </div>

        <button
          type="button"
          onClick={handleEdit}
          className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700"
        >
          <Edit className="h-4 w-4" />
          Edit Request
        </button>
      </div>
    </div>
  );
};

export default MaintenanceRequestDetails;
