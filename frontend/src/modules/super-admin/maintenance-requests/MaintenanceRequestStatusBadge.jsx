
import {
  Clock,
  CheckCircle2,
  XCircle,
  UserCheck,
  Wrench,
  PauseCircle,
  Ban,
  AlertCircle,
} from "lucide-react";

/*
|--------------------------------------------------------------------------
| Maintenance Request Status Configuration
|--------------------------------------------------------------------------
*/

const STATUS_CONFIG = {
  pending: {
    label: "Pending",
    color: "bg-amber-50 text-amber-700 ring-amber-600/20",
    icon: Clock,
  },

  approved: {
    label: "Approved",
    color: "bg-blue-50 text-blue-700 ring-blue-600/20",
    icon: CheckCircle2,
  },

  rejected: {
    label: "Rejected",
    color: "bg-red-50 text-red-700 ring-red-600/20",
    icon: XCircle,
  },

  assigned: {
    label: "Assigned",
    color: "bg-indigo-50 text-indigo-700 ring-indigo-600/20",
    icon: UserCheck,
  },

  in_progress: {
    label: "In Progress",
    color: "bg-cyan-50 text-cyan-700 ring-cyan-600/20",
    icon: Wrench,
  },

  on_hold: {
    label: "On Hold",
    color: "bg-orange-50 text-orange-700 ring-orange-600/20",
    icon: PauseCircle,
  },

  completed: {
    label: "Completed",
    color: "bg-emerald-50 text-emerald-700 ring-emerald-600/20",
    icon: CheckCircle2,
  },

  cancelled: {
    label: "Cancelled",
    color: "bg-gray-100 text-gray-600 ring-gray-500/20",
    icon: Ban,
  },
};

/*
|--------------------------------------------------------------------------
| Maintenance Request Status Badge
|--------------------------------------------------------------------------
*/

const MaintenanceRequestStatusBadge = ({
  status = "pending",
  showIcon = true,
  size = "md",
  className = "",
}) => {
  const normalizedStatus = String(status || "pending")
    .trim()
    .toLowerCase()
    .replace(/[\s-]+/g, "_");

  const config = STATUS_CONFIG[normalizedStatus] || {
    label: normalizedStatus
      .split("_")
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(" ") || "Unknown",
    color: "bg-gray-100 text-gray-600 ring-gray-500/20",
    icon: AlertCircle,
  };

  const Icon = config.icon;

  const sizeClasses = {
    sm: "gap-1 px-2 py-0.5 text-[10px]",
    md: "gap-1.5 px-2.5 py-1 text-xs",
    lg: "gap-2 px-3 py-1.5 text-sm",
  };

  const iconSizes = {
    sm: "h-3 w-3",
    md: "h-3.5 w-3.5",
    lg: "h-4 w-4",
  };

  return (
    <span
      title={`Maintenance request status: ${config.label}`}
      className={`inline-flex w-fit shrink-0 items-center rounded-full font-semibold capitalize ring-1 ring-inset ${config.color
        } ${sizeClasses[size] || sizeClasses.md} ${className}`}
    >
      {showIcon && <Icon className={iconSizes[size] || iconSizes.md} />}
      <span>{config.label}</span>
    </span>
  );
};

export default MaintenanceRequestStatusBadge;

/*
|--------------------------------------------------------------------------
| Named Exports
|--------------------------------------------------------------------------
*/

export { STATUS_CONFIG };
