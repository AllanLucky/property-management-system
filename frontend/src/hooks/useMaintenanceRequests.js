
import { useState, useCallback } from "react";
import maintenanceApi from "../api/maintenance-requests-api";

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUESTS HOOK
|--------------------------------------------------------------------------
|
| Centralizes state management and API operations for the
| Maintenance Requests module.
|
| Features:
| - Fetch maintenance requests
| - Fetch statistics
| - Search and filter requests
| - Pagination
| - Create maintenance request
| - Update maintenance request
| - Delete maintenance request
| - Update request status
| - Filter requests by status
| - Filter requests by relationships
| - Normalize Laravel API responses
|
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

/**
 * Extracts the Laravel API response payload.
 *
 * Supports:
 * Axios response:
 * response.data.data
 *
 * Already unwrapped response:
 * response.data
 *
 * Direct payload:
 * response
 */
const getResponseData = (response) => {
  if (response?.data?.data !== undefined) {
    return response.data.data;
  }

  if (response?.data !== undefined) {
    return response.data;
  }

  return response ?? null;
};

/**
 * Extracts an error message from Laravel or Axios errors.
 */
const getErrorMessage = (error) => {
  const errors = error?.response?.data?.errors;

  if (errors && typeof errors === "object") {
    const firstError = Object.values(errors)
      .flat()
      .find((message) => typeof message === "string");

    if (firstError) {
      return firstError;
    }
  }

  return (
    error?.response?.data?.message ||
    error?.message ||
    "Something went wrong. Please try again."
  );
};

/**
 * Extracts maintenance request records and pagination metadata.
 *
 * Your API response:
 *
 * {
 *   status: true,
 *   code: 200,
 *   message: "...",
 *   data: [...]
 * }
 */
const extractRequests = (response) => {
  const payload = getResponseData(response);

  let requests = [];

  if (Array.isArray(payload)) {
    requests = payload;
  } else if (Array.isArray(payload?.data)) {
    requests = payload.data;
  } else if (Array.isArray(payload?.requests)) {
    requests = payload.requests;
  }

  const pagination =
    response?.data?.meta ??
    response?.meta ??
    payload?.meta ??
    null;

  return {
    requests,
    pagination,
  };
};

/**
 * Extracts a single maintenance request.
 */
const extractSingleRequest = (response) => {
  const payload = getResponseData(response);

  if (Array.isArray(payload)) {
    return payload[0] ?? null;
  }

  if (payload?.request && typeof payload.request === "object") {
    return payload.request;
  }

  return payload;
};

/**
 * Compares IDs safely because API IDs can be numbers
 * while route parameters can be strings.
 */
const sameId = (first, second) => {
  return String(first) === String(second);
};

/**
 * Merges an updated request without losing existing
 * relationship data when the update response is partial.
 */
const mergeRequest = (previous, updated) => {
  if (!previous) return updated;
  if (!updated) return previous;

  return {
    ...previous,
    ...updated,
    property: updated.property ?? previous.property,
    apartment: updated.apartment ?? previous.apartment,
    unit: updated.unit ?? previous.unit,
    tenant: updated.tenant ?? previous.tenant,
    category: updated.category ?? previous.category,
  };
};

/*
|--------------------------------------------------------------------------
| CUSTOM HOOK
|--------------------------------------------------------------------------
*/

const useMaintenanceRequests = () => {
  /*
  |--------------------------------------------------------------------------
  | STATE
  |--------------------------------------------------------------------------
  */

  const [requests, setRequests] = useState([]);
  const [statistics, setStatistics] = useState(null);
  const [selectedRequest, setSelectedRequest] = useState(null);
  const [pagination, setPagination] = useState(null);

  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState(null);

  const [filters, setFilters] = useState({});

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceRequests = useCallback(
    async (params = {}) => {
      setLoading(true);
      setError(null);

      try {
        const response =
          await maintenanceApi.getMaintenanceRequests(params);

        const result = extractRequests(response);

        setRequests(result.requests);
        setPagination(result.pagination);
        setFilters({ ...params });

        return result.requests;
      } catch (err) {
        const message = getErrorMessage(err);

        setRequests([]);
        setPagination(null);
        setError(message);

        throw err;
      } finally {
        setLoading(false);
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | REFRESH MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  const refreshMaintenanceRequests = useCallback(async () => {
    return fetchMaintenanceRequests(filters);
  }, [fetchMaintenanceRequests, filters]);

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE STATISTICS
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceStatistics = useCallback(
    async (params = {}) => {
      setError(null);

      try {
        const response =
          await maintenanceApi.getMaintenanceStatistics(params);

        const data = getResponseData(response);

        setStatistics(data);

        return data;
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | GET SINGLE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceRequest = useCallback(async (id) => {
    if (id === null || id === undefined || id === "") {
      throw new Error("Maintenance request ID is required.");
    }

    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.getMaintenanceRequest(id);

      const data = extractSingleRequest(response);

      setSelectedRequest(data);

      return data;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  const createMaintenanceRequest = useCallback(
    async (payload) => {
      setSubmitting(true);
      setError(null);

      try {
        const response =
          await maintenanceApi.createMaintenanceRequest(payload);

        const newRequest = extractSingleRequest(response);

        if (newRequest && typeof newRequest === "object") {
          setRequests((previous) => [
            newRequest,
            ...previous.filter(
              (request) => !sameId(request.id, newRequest.id)
            ),
          ]);
        }

        return newRequest ?? getResponseData(response);
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      } finally {
        setSubmitting(false);
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  const updateMaintenanceRequest = useCallback(
    async (id, payload) => {
      setSubmitting(true);
      setError(null);

      try {
        const response =
          await maintenanceApi.updateMaintenanceRequest(id, payload);

        const updatedRequest = extractSingleRequest(response);

        if (updatedRequest && typeof updatedRequest === "object") {
          setRequests((previous) =>
            previous.map((request) =>
              sameId(request.id, id)
                ? mergeRequest(request, updatedRequest)
                : request
            )
          );

          setSelectedRequest((previous) =>
            sameId(previous?.id, id)
              ? mergeRequest(previous, updatedRequest)
              : previous
          );
        }

        return updatedRequest ?? getResponseData(response);
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      } finally {
        setSubmitting(false);
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | DELETE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  const deleteMaintenanceRequest = useCallback(async (id) => {
    setSubmitting(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.deleteMaintenanceRequest(id);

      setRequests((previous) =>
        previous.filter(
          (request) => !sameId(request.id, id)
        )
      );

      setSelectedRequest((previous) =>
        sameId(previous?.id, id) ? null : previous
      );

      return getResponseData(response);
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setSubmitting(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST STATUS
  |--------------------------------------------------------------------------
  */

  const updateMaintenanceRequestStatus = useCallback(
    async (id, payload) => {
      setSubmitting(true);
      setError(null);

      try {
        const response =
          await maintenanceApi.updateMaintenanceRequestStatus(
            id,
            payload
          );

        const updatedRequest = extractSingleRequest(response);

        if (updatedRequest && typeof updatedRequest === "object") {
          setRequests((previous) =>
            previous.map((request) =>
              sameId(request.id, id)
                ? mergeRequest(request, updatedRequest)
                : request
            )
          );

          setSelectedRequest((previous) =>
            sameId(previous?.id, id)
              ? mergeRequest(previous, updatedRequest)
              : previous
          );
        }

        return updatedRequest ?? getResponseData(response);
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      } finally {
        setSubmitting(false);
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY STATUS
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByStatus = useCallback(async (status) => {
    setLoading(true);
    setError(null);

    try {
      const statusMethods = {
        pending: maintenanceApi.getPendingRequests,
        approved: maintenanceApi.getApprovedRequests,
        rejected: maintenanceApi.getRejectedRequests,
        assigned: maintenanceApi.getAssignedRequests,
        in_progress: maintenanceApi.getInProgressRequests,
        on_hold: maintenanceApi.getOnHoldRequests,
        completed: maintenanceApi.getCompletedRequests,
        cancelled: maintenanceApi.getCancelledRequests,
        overdue: maintenanceApi.getOverdueRequests,
      };

      const method = statusMethods[status];

      if (typeof method !== "function") {
        throw new Error(`Invalid maintenance status: ${status}`);
      }

      const response = await method();
      const result = extractRequests(response);

      setRequests(result.requests);
      setPagination(result.pagination);
      setFilters({ status });

      return result.requests;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY PROPERTY
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByProperty = useCallback(async (propertyId) => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.getRequestsByProperty(propertyId);

      const result = extractRequests(response);

      setRequests(result.requests);
      setPagination(result.pagination);
      setFilters({ property_id: propertyId });

      return result.requests;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY UNIT
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByUnit = useCallback(async (unitId) => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.getRequestsByUnit(unitId);

      const result = extractRequests(response);

      setRequests(result.requests);
      setPagination(result.pagination);
      setFilters({ unit_id: unitId });

      return result.requests;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY TENANT
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByTenant = useCallback(async (tenantId) => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.getRequestsByTenant(tenantId);

      const result = extractRequests(response);

      setRequests(result.requests);
      setPagination(result.pagination);
      setFilters({ tenant_id: tenantId });

      return result.requests;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY TECHNICIAN
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByTechnician = useCallback(
    async (technicianId) => {
      setLoading(true);
      setError(null);

      try {
        const response =
          await maintenanceApi.getRequestsByTechnician(technicianId);

        const result = extractRequests(response);

        setRequests(result.requests);
        setPagination(result.pagination);
        setFilters({ technician_id: technicianId });

        return result.requests;
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      } finally {
        setLoading(false);
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY CATEGORY
  |--------------------------------------------------------------------------
  */

  const fetchRequestsByCategory = useCallback(async (categoryId) => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceApi.getRequestsByCategory(categoryId);

      const result = extractRequests(response);

      setRequests(result.requests);
      setPagination(result.pagination);
      setFilters({ category_id: categoryId });

      return result.requests;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | CLEAR ERROR
  |--------------------------------------------------------------------------
  */

  const clearError = useCallback(() => {
    setError(null);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | CLEAR SELECTED REQUEST
  |--------------------------------------------------------------------------
  */

  const clearSelectedRequest = useCallback(() => {
    setSelectedRequest(null);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | RESET STATE
  |--------------------------------------------------------------------------
  */

  const resetMaintenanceState = useCallback(() => {
    setRequests([]);
    setStatistics(null);
    setSelectedRequest(null);
    setPagination(null);
    setFilters({});
    setLoading(false);
    setSubmitting(false);
    setError(null);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | RETURN
  |--------------------------------------------------------------------------
  */

  return {
    // State
    requests,
    statistics,
    selectedRequest,
    pagination,
    filters,

    // Loading states
    loading,
    submitting,
    error,

    // Main operations
    fetchMaintenanceRequests,
    refreshMaintenanceRequests,
    fetchMaintenanceStatistics,
    fetchMaintenanceRequest,

    // CRUD operations
    createMaintenanceRequest,
    updateMaintenanceRequest,
    deleteMaintenanceRequest,

    // Status operations
    updateMaintenanceRequestStatus,
    fetchRequestsByStatus,

    // Relationship filters
    fetchRequestsByProperty,
    fetchRequestsByUnit,
    fetchRequestsByTenant,
    fetchRequestsByTechnician,
    fetchRequestsByCategory,

    // Utilities
    clearError,
    clearSelectedRequest,
    resetMaintenanceState,
  };
};

export default useMaintenanceRequests;
