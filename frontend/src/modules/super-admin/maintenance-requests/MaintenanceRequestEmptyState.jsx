
import { Link } from "react-router-dom";
import {
  ClipboardList,
  Plus,
  Wrench,
  ArrowRight,
} from "lucide-react";

const MaintenanceRequestEmptyState = () => {
  return (
    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center shadow-sm dark:border-gray-700 dark:bg-gray-800">
      {/* Icon */}
      <div className="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-blue-50 dark:bg-blue-900/30">
        <div className="flex h-14 w-14 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/50">
          <Wrench
            size={30}
            className="text-blue-600 dark:text-blue-400"
          />
        </div>
      </div>

      {/* Heading */}
      <h3 className="text-lg font-semibold text-gray-900 dark:text-white">
        No Maintenance Requests Found
      </h3>

      {/* Description */}
      <p className="mt-2 max-w-md text-sm leading-6 text-gray-500 dark:text-gray-400">
        There are currently no maintenance requests to display. Create a
        maintenance request to start tracking repairs, maintenance issues,
        and service activities across your properties.
      </p>

      {/* Action */}
      <div className="mt-6 flex flex-col items-center gap-3 sm:flex-row">
        <Link
          to="/super-admin/maintenance/create"
          className="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition duration-200 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
        >
          <Plus size={18} />
          Create Maintenance Request
        </Link>

        <Link
          to="/super-admin/maintenance"
          className="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 transition duration-200 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
        >
          <ClipboardList size={18} />
          View Requests
          <ArrowRight size={16} />
        </Link>
      </div>

      {/* Supporting Information */}
      <div className="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-gray-400 dark:text-gray-500">
        <span className="flex items-center gap-1.5">
          <Wrench size={14} />
          Track repairs
        </span>

        <span className="flex items-center gap-1.5">
          <ClipboardList size={14} />
          Manage requests
        </span>
      </div>
    </div>
  );
};

export default MaintenanceRequestEmptyState;
