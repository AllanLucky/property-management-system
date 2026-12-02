
import maintenanceCategoriesApi from "../api/maintenance-categories-api";

/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORY SERVICE
|--------------------------------------------------------------------------
|
| Handles business-level maintenance category operations.
|
| Responsibilities:
| - Communicate with maintenance categories API
| - Normalize API errors
| - Validate required parameters
| - Validate category payloads
| - Manage category CRUD operations
| - Manage active/inactive categories
| - Manage category status
| - Expose methods to useMaintenanceCategories.js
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
| VALIDATE CATEGORY ID
|--------------------------------------------------------------------------
*/

const validateMaintenanceCategoryId = (id) => {
  if (
    id === null ||
    id === undefined ||
    id === ""
  ) {
    throw new Error("A valid maintenance category ID is required.");
  }

  return id;
};

/*
|--------------------------------------------------------------------------
| VALIDATE CATEGORY PAYLOAD
|--------------------------------------------------------------------------
*/

const validateMaintenanceCategoryPayload = (payload) => {
  if (
    !payload ||
    typeof payload !== "object" ||
    Array.isArray(payload)
  ) {
    throw new Error("Valid maintenance category information is required.");
  }

  return payload;
};

/*
|--------------------------------------------------------------------------
| VALIDATE CATEGORY STATUS
|--------------------------------------------------------------------------
*/

const validateCategoryStatus = (isActive) => {
  if (typeof isActive !== "boolean") {
    throw new Error("Category status must be a boolean value.");
  }

  return isActive;
};

/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORY SERVICE
|--------------------------------------------------------------------------
*/

const maintenanceCategoriesService = {

  /*
  |--------------------------------------------------------------------------
  | GET ALL MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  | Supports:
  | - Search
  | - Name filtering
  | - Slug filtering
  | - Active/inactive filtering
  | - Has requests filtering
  | - Date filtering
  | - Sorting
  | - Pagination
  */

  getMaintenanceCategories: async (params = {}) => {
    try {
      return await maintenanceCategoriesApi.getMaintenanceCategories(params);
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE CATEGORY STATISTICS
  |--------------------------------------------------------------------------
  */

  getMaintenanceCategoryStatistics: async (params = {}) => {
    try {
      return await maintenanceCategoriesApi.getMaintenanceCategoryStatistics(
        params
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE CATEGORY BY ID
  |--------------------------------------------------------------------------
  */

  getMaintenanceCategoryById: async (id) => {
    try {
      const categoryId = validateMaintenanceCategoryId(id);

      return await maintenanceCategoriesApi.getMaintenanceCategory(
        categoryId
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  createMaintenanceCategory: async (payload) => {
    try {
      validateMaintenanceCategoryPayload(payload);

      return await maintenanceCategoriesApi.createMaintenanceCategory(
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  updateMaintenanceCategory: async (id, payload) => {
    try {
      const categoryId = validateMaintenanceCategoryId(id);

      validateMaintenanceCategoryPayload(payload);

      return await maintenanceCategoriesApi.updateMaintenanceCategory(
        categoryId,
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | PARTIAL UPDATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  patchMaintenanceCategory: async (id, payload) => {
    try {
      const categoryId = validateMaintenanceCategoryId(id);

      validateMaintenanceCategoryPayload(payload);

      return await maintenanceCategoriesApi.patchMaintenanceCategory(
        categoryId,
        payload
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | DELETE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  deleteMaintenanceCategory: async (id) => {
    try {
      const categoryId = validateMaintenanceCategoryId(id);

      return await maintenanceCategoriesApi.deleteMaintenanceCategory(
        categoryId
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET ACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  getActiveMaintenanceCategories: async () => {
    try {
      return await maintenanceCategoriesApi.getActiveMaintenanceCategories();
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | GET INACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  getInactiveMaintenanceCategories: async () => {
    try {
      return await maintenanceCategoriesApi.getInactiveMaintenanceCategories();
    } catch (error) {
      handleServiceError(error);
    }
  },

  /*
  |--------------------------------------------------------------------------
  | ACTIVATE / DEACTIVATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  updateMaintenanceCategoryStatus: async (id, isActive) => {
    try {
      const categoryId = validateMaintenanceCategoryId(id);

      const status = validateCategoryStatus(isActive);

      return await maintenanceCategoriesApi.updateMaintenanceCategoryStatus(
        categoryId,
        status
      );
    } catch (error) {
      handleServiceError(error);
    }
  },

};

export default maintenanceCategoriesService;
