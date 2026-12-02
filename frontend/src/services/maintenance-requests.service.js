
import maintenanceApi from "../api/maintenance-requests-api";

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUEST SERVICE
|--------------------------------------------------------------------------
|
| Handles business-level maintenance request operations.
|
| Responsibilities:
| - Communicate with maintenance API
| - Normalize API responses
| - Handle API errors consistently
| - Validate required parameters
| - Validate maintenance request payloads
| - Expose methods to useMaintenanceRequests.js
|
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| ERROR HANDLER
|--------------------------------------------------------------------------
*/

const handleServiceError = (error) => {
  const response = error?.response?.data;

  const message =
    response?.message ||
    error?.message ||
    "An unexpected error occurred. Please try again.";

  const validationErrors = response?.errors || {};

  const statusCode =
    response?.code ||
    error?.response?.status ||
    500;

  const serviceError = new Error(message);

  serviceError.message = message;
  serviceError.status = statusCode;
  serviceError.errors = validationErrors;
  serviceError.response = error?.response;

  throw serviceError;
};

/*
|--------------------------------------------------------------------------
| VALIDATE MAINTENANCE REQUEST ID
|--------------------------------------------------------------------------
*/

const validateMaintenanceRequestId = (id) => {
  if (
    id === null ||
    id === undefined ||
    id === ""
  ) {
    throw new Error("A valid maintenance request ID is required.");
  }

  return id;
};

/*
|--------------------------------------------------------------------------
| VALIDATE RELATIONSHIP ID
|--------------------------------------------------------------------------
*/

const validateRelationshipId = (id, fieldName = "ID") => {
  if (
    id === null ||
    id === undefined ||
    id === ""
  ) {
    throw new Error(`A valid ${fieldName} is required.`);
  }

  return id;
};

/*
|--------------------------------------------------------------------------
| VALIDATE REQUEST PAYLOAD
|--------------------------------------------------------------------------
*/

const validateMaintenanceRequestPayload = (payload) => {
  if (
    !payload ||
    typeof payload !== "object" ||
    Array.isArray(payload)
  ) {
    throw new Error("Valid maintenance request information is required.");
  }

  return payload;
};

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUEST SERVICE
|--------------------------------------------------------------------------
*/

const maintenanceService = {

  /*
  |--------------------------------------------------------------------------
  | GET ALL MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  | Supports:
  | - Search
  | - Status filtering
  | - Priority filtering
  | - Property filtering
  | - Tenant filtering
  | - Technician filtering
  | - Category filtering
  | - Pagination
  */

  getMaintenanceRequests: async (params = {}) => {
    try {
      return await maintenanceApi.getMaintenanceRequests(params);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE STATISTICS
  |--------------------------------------------------------------------------
  */

  getMaintenanceStatistics: async (params = {}) => {
    try {
      return await maintenanceApi.getMaintenanceStatistics(params);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUEST BY ID
  |--------------------------------------------------------------------------
  */

  getMaintenanceRequestById: async (id) => {
    try {
      const requestId = validateMaintenanceRequestId(id);

      return await maintenanceApi.getMaintenanceRequest(requestId);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  createMaintenanceRequest: async (payload) => {
    try {
      validateMaintenanceRequestPayload(payload);

      return await maintenanceApi.createMaintenanceRequest(payload);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  updateMaintenanceRequest: async (id, payload) => {
    try {
      const requestId = validateMaintenanceRequestId(id);

      validateMaintenanceRequestPayload(payload);

      return await maintenanceApi.updateMaintenanceRequest(
        requestId,
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | PARTIAL UPDATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  patchMaintenanceRequest: async (id, payload) => {
    try {
      const requestId = validateMaintenanceRequestId(id);

      validateMaintenanceRequestPayload(payload);

      return await maintenanceApi.patchMaintenanceRequest(
        requestId,
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | DELETE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  deleteMaintenanceRequest: async (id) => {
    try {
      const requestId = validateMaintenanceRequestId(id);

      return await maintenanceApi.deleteMaintenanceRequest(requestId);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST STATUS
  |--------------------------------------------------------------------------
  */

  updateMaintenanceRequestStatus: async (id, payload) => {
    try {
      const requestId = validateMaintenanceRequestId(id);

      validateMaintenanceRequestPayload(payload);

      return await maintenanceApi.updateMaintenanceRequestStatus(
        requestId,
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY STATUS
  |--------------------------------------------------------------------------
  */

  getRequestsByStatus: async (status) => {
    try {
      if (!status || typeof status !== "string") {
        throw new Error("A valid maintenance request status is required.");
      }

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

      if (!method) {
        throw new Error(`Unsupported maintenance status: ${status}`);
      }

      return await method();
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY PROPERTY
  |--------------------------------------------------------------------------
  */

  getRequestsByProperty: async (propertyId) => {
    try {
      const id = validateRelationshipId(propertyId, "property ID");

      return await maintenanceApi.getRequestsByProperty(id);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY UNIT
  |--------------------------------------------------------------------------
  */

  getRequestsByUnit: async (unitId) => {
    try {
      const id = validateRelationshipId(unitId, "unit ID");

      return await maintenanceApi.getRequestsByUnit(id);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY TENANT
  |--------------------------------------------------------------------------
  */

  getRequestsByTenant: async (tenantId) => {
    try {
      const id = validateRelationshipId(tenantId, "tenant ID");

      return await maintenanceApi.getRequestsByTenant(id);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY TECHNICIAN
  |--------------------------------------------------------------------------
  */

  getRequestsByTechnician: async (technicianId) => {
    try {
      const id = validateRelationshipId(technicianId, "technician ID");

      return await maintenanceApi.getRequestsByTechnician(id);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET REQUESTS BY CATEGORY
  |--------------------------------------------------------------------------
  */

  getRequestsByCategory: async (categoryId) => {
    try {
      const id = validateRelationshipId(categoryId, "category ID");

      return await maintenanceApi.getRequestsByCategory(id);
    } catch (error) {
      handleServiceError(error);
    }
  },

};

export default maintenanceService;
