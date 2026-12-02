
import api from "./axios";

/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORY API
|--------------------------------------------------------------------------
|
| Handles HTTP requests for the Maintenance Categories module.
|
| Base endpoint:
| /api/maintenance/categories
|
|--------------------------------------------------------------------------
*/

const BASE_URL = "/maintenance/categories";

const maintenanceCategoriesApi = {
  /*
  |--------------------------------------------------------------------------
  | GET ALL MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  getMaintenanceCategories: async (params = {}) => {
    const response = await api.get(BASE_URL, { params });
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE CATEGORY STATISTICS
  |--------------------------------------------------------------------------
  */

  getMaintenanceCategoryStatistics: async (params = {}) => {
    const response = await api.get(`${BASE_URL}/statistics`, {
      params,
    });

    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET SINGLE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  getMaintenanceCategory: async (id) => {
    const response = await api.get(`${BASE_URL}/${id}`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  createMaintenanceCategory: async (payload) => {
    const response = await api.post(BASE_URL, payload);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  updateMaintenanceCategory: async (id, payload) => {
    const response = await api.put(`${BASE_URL}/${id}`, payload);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | PARTIALLY UPDATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  patchMaintenanceCategory: async (id, payload) => {
    const response = await api.patch(`${BASE_URL}/${id}`, payload);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | DELETE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  deleteMaintenanceCategory: async (id) => {
    const response = await api.delete(`${BASE_URL}/${id}`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET ACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  getActiveMaintenanceCategories: async () => {
    const response = await api.get(`${BASE_URL}/active`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | GET INACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  getInactiveMaintenanceCategories: async () => {
    const response = await api.get(`${BASE_URL}/inactive`);
    return response;
  },

  /*
  |--------------------------------------------------------------------------
  | ACTIVATE / DEACTIVATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  updateMaintenanceCategoryStatus: async (id, isActive) => {
    const response = await api.patch(`${BASE_URL}/${id}/status`, {
      is_active: Boolean(isActive),
    });

    return response;
  },
};

export default maintenanceCategoriesApi;
