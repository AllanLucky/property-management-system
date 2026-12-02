
import api from "./axios";

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUEST API
|--------------------------------------------------------------------------
|
| Handles HTTP requests for the Maintenance Requests module.
|
| Base endpoint:
| /api/maintenance-requests
|
|--------------------------------------------------------------------------
*/

const BASE_URL = "/maintenance-requests";

const maintenanceApi = {
  /*
  |--------------------------------------------------------------------------
  | GET ALL MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getMaintenanceRequests: async (params = {}) => {
    const response = await api.get(BASE_URL, { params });
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUEST STATISTICS
  |--------------------------------------------------------------------------
  */

  getMaintenanceStatistics: async (params = {}) => {
    const response = await api.get(`${BASE_URL}/statistics`, {
      params,
    });

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET SINGLE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  getMaintenanceRequest: async (id) => {
    const response = await api.get(`${BASE_URL}/${id}`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  createMaintenanceRequest: async (payload) => {
    const response = await api.post(BASE_URL, payload);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  updateMaintenanceRequest: async (id, payload) => {
    const response = await api.put(`${BASE_URL}/${id}`, payload);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | DELETE MAINTENANCE REQUEST
  |--------------------------------------------------------------------------
  */

  deleteMaintenanceRequest: async (id) => {
    const response = await api.delete(`${BASE_URL}/${id}`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE REQUEST STATUS
  |--------------------------------------------------------------------------
  */

  updateMaintenanceRequestStatus: async (id, payload) => {
    const response = await api.patch(
      `${BASE_URL}/${id}/status`,
      payload
    );

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET PENDING MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getPendingRequests: async () => {
    const response = await api.get(`${BASE_URL}/pending`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET APPROVED MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getApprovedRequests: async () => {
    const response = await api.get(`${BASE_URL}/approved`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET REJECTED MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getRejectedRequests: async () => {
    const response = await api.get(`${BASE_URL}/rejected`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET ASSIGNED MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getAssignedRequests: async () => {
    const response = await api.get(`${BASE_URL}/assigned`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET IN-PROGRESS MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getInProgressRequests: async () => {
    const response = await api.get(`${BASE_URL}/in-progress`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET ON-HOLD MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getOnHoldRequests: async () => {
    const response = await api.get(`${BASE_URL}/on-hold`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET COMPLETED MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getCompletedRequests: async () => {
    const response = await api.get(`${BASE_URL}/completed`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET CANCELLED MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getCancelledRequests: async () => {
    const response = await api.get(`${BASE_URL}/cancelled`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET OVERDUE MAINTENANCE REQUESTS
  |--------------------------------------------------------------------------
  */

  getOverdueRequests: async () => {
    const response = await api.get(`${BASE_URL}/overdue`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS BY PROPERTY
  |--------------------------------------------------------------------------
  */

  getRequestsByProperty: async (propertyId) => {
    const response = await api.get(
      `${BASE_URL}/property/${propertyId}`
    );

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS BY UNIT
  |--------------------------------------------------------------------------
  */

  getRequestsByUnit: async (unitId) => {
    const response = await api.get(
      `${BASE_URL}/unit/${unitId}`
    );

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS BY TENANT
  |--------------------------------------------------------------------------
  */

  getRequestsByTenant: async (tenantId) => {
    const response = await api.get(
      `${BASE_URL}/tenant/${tenantId}`
    );

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS BY TECHNICIAN
  |--------------------------------------------------------------------------
  */

  getRequestsByTechnician: async (technicianId) => {
    const response = await api.get(
      `${BASE_URL}/technician/${technicianId}`
    );

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE REQUESTS BY CATEGORY
  |--------------------------------------------------------------------------
  */

  getRequestsByCategory: async (categoryId) => {
    const response = await api.get(
      `${BASE_URL}/category/${categoryId}`
    );

    return response;
  },
};

export default maintenanceApi;
