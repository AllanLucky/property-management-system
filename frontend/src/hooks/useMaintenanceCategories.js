
import { useState, useCallback } from "react";
import maintenanceCategoriesApi from "../api/maintenance-categories-api";

/*
|--------------------------------------------------------------------------
| MAINTENANCE CATEGORIES HOOK
|--------------------------------------------------------------------------
|
| Centralizes state management and API operations for the
| Maintenance Categories module.
|
| Features:
| - Fetch maintenance categories
| - Fetch category statistics
| - Search and filter categories
| - Pagination
| - Create maintenance category
| - Update maintenance category
| - Delete maintenance category
| - Activate/deactivate categories
| - Fetch active and inactive categories
|
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

const getResponseData = (response) => {
  return response?.data?.data ?? null;
};

const getErrorMessage = (error) => {
  return (
    error?.response?.data?.message ||
    error?.response?.data?.errors?.category?.[0] ||
    error?.message ||
    "Something went wrong. Please try again."
  );
};

const extractCategories = (response) => {
  const payload = getResponseData(response);

  if (Array.isArray(payload)) {
    return {
      categories: payload,
      pagination: response?.data?.meta ?? null,
    };
  }

  if (Array.isArray(payload?.data)) {
    return {
      categories: payload.data,
      pagination: payload.meta ?? response?.data?.meta ?? null,
    };
  }

  return {
    categories: [],
    pagination: response?.data?.meta ?? null,
  };
};

/*
|--------------------------------------------------------------------------
| CUSTOM HOOK
|--------------------------------------------------------------------------
*/

const useMaintenanceCategories = () => {
  /*
  |--------------------------------------------------------------------------
  | STATE
  |--------------------------------------------------------------------------
  */

  const [categories, setCategories] = useState([]);
  const [activeCategories, setActiveCategories] = useState([]);
  const [inactiveCategories, setInactiveCategories] = useState([]);

  const [statistics, setStatistics] = useState(null);
  const [selectedCategory, setSelectedCategory] = useState(null);
  const [pagination, setPagination] = useState(null);

  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState(null);

  const [filters, setFilters] = useState({});

  /*
  |--------------------------------------------------------------------------
  | GET MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceCategories = useCallback(
    async (params = {}) => {
      setLoading(true);
      setError(null);

      try {
        const response =
          await maintenanceCategoriesApi.getMaintenanceCategories(params);

        const result = extractCategories(response);

        setCategories(result.categories);
        setPagination(result.pagination);
        setFilters(params);

        return response;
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
  | REFRESH MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const refreshMaintenanceCategories = useCallback(async () => {
    return fetchMaintenanceCategories(filters);
  }, [fetchMaintenanceCategories, filters]);

  /*
  |--------------------------------------------------------------------------
  | GET CATEGORY STATISTICS
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceCategoryStatistics = useCallback(
    async (params = {}) => {
      setError(null);

      try {
        const response =
          await maintenanceCategoriesApi.getMaintenanceCategoryStatistics(
            params
          );

        setStatistics(getResponseData(response));

        return response;
      } catch (err) {
        setError(getErrorMessage(err));
        throw err;
      }
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | GET SINGLE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  const fetchMaintenanceCategory = useCallback(async (id) => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceCategoriesApi.getMaintenanceCategory(id);

      const data = getResponseData(response);

      setSelectedCategory(data);

      return response;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | CREATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  const createMaintenanceCategory = useCallback(async (payload) => {
    setSubmitting(true);
    setError(null);

    try {
      const response =
        await maintenanceCategoriesApi.createMaintenanceCategory(payload);

      const newCategory = getResponseData(response);

      if (newCategory) {
        setCategories((previous) => [
          newCategory,
          ...previous,
        ]);
      }

      return response;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setSubmitting(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | UPDATE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  const updateMaintenanceCategory = useCallback(
    async (id, payload) => {
      setSubmitting(true);
      setError(null);

      try {
        const response =
          await maintenanceCategoriesApi.updateMaintenanceCategory(
            id,
            payload
          );

        const updatedCategory = getResponseData(response);

        if (updatedCategory) {
          setCategories((previous) =>
            previous.map((category) =>
              Number(category.id) === Number(id)
                ? updatedCategory
                : category
            )
          );

          setActiveCategories((previous) =>
            previous.map((category) =>
              Number(category.id) === Number(id)
                ? updatedCategory
                : category
            )
          );

          setInactiveCategories((previous) =>
            previous.map((category) =>
              Number(category.id) === Number(id)
                ? updatedCategory
                : category
            )
          );

          setSelectedCategory((previous) =>
            Number(previous?.id) === Number(id)
              ? updatedCategory
              : previous
          );
        }

        return response;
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
  | DELETE MAINTENANCE CATEGORY
  |--------------------------------------------------------------------------
  */

  const deleteMaintenanceCategory = useCallback(async (id) => {
    setSubmitting(true);
    setError(null);

    try {
      const response =
        await maintenanceCategoriesApi.deleteMaintenanceCategory(id);

      setCategories((previous) =>
        previous.filter(
          (category) => Number(category.id) !== Number(id)
        )
      );

      setActiveCategories((previous) =>
        previous.filter(
          (category) => Number(category.id) !== Number(id)
        )
      );

      setInactiveCategories((previous) =>
        previous.filter(
          (category) => Number(category.id) !== Number(id)
        )
      );

      setSelectedCategory((previous) =>
        Number(previous?.id) === Number(id) ? null : previous
      );

      return response;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setSubmitting(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET ACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const fetchActiveMaintenanceCategories = useCallback(async () => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceCategoriesApi.getActiveMaintenanceCategories();

      const result = extractCategories(response);

      setActiveCategories(result.categories);

      return response;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | GET INACTIVE MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const fetchInactiveMaintenanceCategories = useCallback(async () => {
    setLoading(true);
    setError(null);

    try {
      const response =
        await maintenanceCategoriesApi.getInactiveMaintenanceCategories();

      const result = extractCategories(response);

      setInactiveCategories(result.categories);

      return response;
    } catch (err) {
      setError(getErrorMessage(err));
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | UPDATE CATEGORY STATUS
  |--------------------------------------------------------------------------
  */

  const updateMaintenanceCategoryStatus = useCallback(
    async (id, isActive) => {
      setSubmitting(true);
      setError(null);

      try {
        const response =
          await maintenanceCategoriesApi.updateMaintenanceCategoryStatus(
            id,
            isActive
          );

        const updatedCategory = getResponseData(response);

        if (updatedCategory) {
          setCategories((previous) =>
            previous.map((category) =>
              Number(category.id) === Number(id)
                ? updatedCategory
                : category
            )
          );

          setActiveCategories((previous) =>
            isActive
              ? [
                  updatedCategory,
                  ...previous.filter(
                    (category) => Number(category.id) !== Number(id)
                  ),
                ]
              : previous.filter(
                  (category) => Number(category.id) !== Number(id)
                )
          );

          setInactiveCategories((previous) =>
            isActive
              ? previous.filter(
                  (category) => Number(category.id) !== Number(id)
                )
              : [
                  updatedCategory,
                  ...previous.filter(
                    (category) => Number(category.id) !== Number(id)
                  ),
                ]
          );

          setSelectedCategory((previous) =>
            Number(previous?.id) === Number(id)
              ? updatedCategory
              : previous
          );
        }

        return response;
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
  | SEARCH MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const searchMaintenanceCategories = useCallback(
    async (search) => {
      return fetchMaintenanceCategories({
        ...filters,
        search,
        page: 1,
      });
    },
    [fetchMaintenanceCategories, filters]
  );

  /*
  |--------------------------------------------------------------------------
  | FILTER MAINTENANCE CATEGORIES
  |--------------------------------------------------------------------------
  */

  const filterMaintenanceCategories = useCallback(
    async (params = {}) => {
      return fetchMaintenanceCategories({
        ...filters,
        ...params,
        page: 1,
      });
    },
    [fetchMaintenanceCategories, filters]
  );

  /*
  |--------------------------------------------------------------------------
  | RESET FILTERS
  |--------------------------------------------------------------------------
  */

  const resetFilters = useCallback(async () => {
    return fetchMaintenanceCategories({});
  }, [fetchMaintenanceCategories]);

  /*
  |--------------------------------------------------------------------------
  | PAGINATION
  |--------------------------------------------------------------------------
  */

  const changePage = useCallback(
    async (page) => {
      return fetchMaintenanceCategories({
        ...filters,
        page,
      });
    },
    [fetchMaintenanceCategories, filters]
  );

  const changePerPage = useCallback(
    async (perPage) => {
      return fetchMaintenanceCategories({
        ...filters,
        page: 1,
        per_page: perPage,
      });
    },
    [fetchMaintenanceCategories, filters]
  );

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
  | CLEAR SELECTED CATEGORY
  |--------------------------------------------------------------------------
  */

  const clearSelectedCategory = useCallback(() => {
    setSelectedCategory(null);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | RESET CATEGORY STATE
  |--------------------------------------------------------------------------
  */

  const resetMaintenanceCategoryState = useCallback(() => {
    setCategories([]);
    setActiveCategories([]);
    setInactiveCategories([]);
    setStatistics(null);
    setSelectedCategory(null);
    setPagination(null);
    setFilters({});
    setError(null);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | RETURN
  |--------------------------------------------------------------------------
  */

  return {
    // State
    categories,
    activeCategories,
    inactiveCategories,
    statistics,
    selectedCategory,
    pagination,
    filters,

    // Loading states
    loading,
    submitting,
    error,

    // Main operations
    fetchMaintenanceCategories,
    refreshMaintenanceCategories,
    fetchMaintenanceCategoryStatistics,
    fetchMaintenanceCategory,

    // CRUD operations
    createMaintenanceCategory,
    updateMaintenanceCategory,
    deleteMaintenanceCategory,

    // Category status
    updateMaintenanceCategoryStatus,
    fetchActiveMaintenanceCategories,
    fetchInactiveMaintenanceCategories,

    // Search and filters
    searchMaintenanceCategories,
    filterMaintenanceCategories,
    resetFilters,

    // Pagination
    changePage,
    changePerPage,

    // Utilities
    clearError,
    clearSelectedCategory,
    resetMaintenanceCategoryState,
  };
};

export default useMaintenanceCategories;
