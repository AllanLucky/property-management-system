
import { createAsyncThunk, createSlice } from "@reduxjs/toolkit";
import maintenanceService from "../services/maintenance-requests.service";

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUESTS SLICE
|--------------------------------------------------------------------------
|
| Manages Redux state for the Maintenance Requests module.
|
| Responsibilities:
| - Fetch maintenance requests
| - Fetch maintenance statistics
| - Fetch individual maintenance requests
| - Create maintenance requests
| - Update maintenance requests
| - Delete maintenance requests
| - Update maintenance request status
| - Filter requests by status
| - Filter requests by relationships
| - Handle loading and error states
|
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| INITIAL STATE
|--------------------------------------------------------------------------
*/

const initialState = {
  requests: [],
  statistics: null,
  selectedRequest: null,

  pagination: {
    current_page: 1,
    per_page: 20,
    total: 0,
    last_page: 1,
    from: null,
    to: null,
  },

  filters: {},

  loading: false,
  submitting: false,
  statisticsLoading: false,

  error: null,
  success: null,
};

/*
|--------------------------------------------------------------------------
| ERROR HANDLER
|--------------------------------------------------------------------------
*/

const getErrorPayload = (error) => ({
  message:
    error?.message ||
    "An unexpected error occurred. Please try again.",

  status: error?.status || 500,

  errors: error?.errors || {},
});

/*
|--------------------------------------------------------------------------
| RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

const getResponseData = (response) => {
  return response?.data?.data ?? null;
};

const getPagination = (response, payload) => {
  const meta =
    response?.data?.meta ||
    payload?.meta ||
    {};

  return {
    current_page: meta.current_page ?? 1,
    per_page: meta.per_page ?? 20,
    total: meta.total ?? 0,
    last_page: meta.last_page ?? 1,
    from: meta.from ?? null,
    to: meta.to ?? null,
  };
};

const extractRequests = (response) => {
  const payload = getResponseData(response);

  if (Array.isArray(payload)) {
    return payload;
  }

  if (Array.isArray(payload?.data)) {
    return payload.data;
  }

  return [];
};

/*
|--------------------------------------------------------------------------
| FETCH MAINTENANCE REQUESTS
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequests = createAsyncThunk(
  "maintenanceRequests/fetchAll",
  async (params = {}, { rejectWithValue }) => {
    try {
      return await maintenanceService.getMaintenanceRequests(params);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH MAINTENANCE STATISTICS
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceStatistics = createAsyncThunk(
  "maintenanceRequests/fetchStatistics",
  async (params = {}, { rejectWithValue }) => {
    try {
      return await maintenanceService.getMaintenanceStatistics(params);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH SINGLE MAINTENANCE REQUEST
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestById = createAsyncThunk(
  "maintenanceRequests/fetchById",
  async (id, { rejectWithValue }) => {
    try {
      return await maintenanceService.getMaintenanceRequestById(id);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| CREATE MAINTENANCE REQUEST
|--------------------------------------------------------------------------
*/

export const createMaintenanceRequest = createAsyncThunk(
  "maintenanceRequests/create",
  async (payload, { rejectWithValue }) => {
    try {
      return await maintenanceService.createMaintenanceRequest(payload);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| UPDATE MAINTENANCE REQUEST
|--------------------------------------------------------------------------
*/

export const updateMaintenanceRequest = createAsyncThunk(
  "maintenanceRequests/update",
  async ({ id, payload }, { rejectWithValue }) => {
    try {
      return await maintenanceService.updateMaintenanceRequest(
        id,
        payload
      );
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| DELETE MAINTENANCE REQUEST
|--------------------------------------------------------------------------
*/

export const deleteMaintenanceRequest = createAsyncThunk(
  "maintenanceRequests/delete",
  async (id, { rejectWithValue }) => {
    try {
      await maintenanceService.deleteMaintenanceRequest(id);

      return id;
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| UPDATE MAINTENANCE REQUEST STATUS
|--------------------------------------------------------------------------
*/

export const updateMaintenanceRequestStatus = createAsyncThunk(
  "maintenanceRequests/updateStatus",
  async ({ id, payload }, { rejectWithValue }) => {
    try {
      return await maintenanceService.updateMaintenanceRequestStatus(
        id,
        payload
      );
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY STATUS
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByStatus = createAsyncThunk(
  "maintenanceRequests/fetchByStatus",
  async (status, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByStatus(status);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY PROPERTY
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByProperty = createAsyncThunk(
  "maintenanceRequests/fetchByProperty",
  async (propertyId, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByProperty(propertyId);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY UNIT
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByUnit = createAsyncThunk(
  "maintenanceRequests/fetchByUnit",
  async (unitId, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByUnit(unitId);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY TENANT
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByTenant = createAsyncThunk(
  "maintenanceRequests/fetchByTenant",
  async (tenantId, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByTenant(tenantId);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY TECHNICIAN
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByTechnician = createAsyncThunk(
  "maintenanceRequests/fetchByTechnician",
  async (technicianId, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByTechnician(
        technicianId
      );
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| FETCH REQUESTS BY CATEGORY
|--------------------------------------------------------------------------
*/

export const fetchMaintenanceRequestsByCategory = createAsyncThunk(
  "maintenanceRequests/fetchByCategory",
  async (categoryId, { rejectWithValue }) => {
    try {
      return await maintenanceService.getRequestsByCategory(categoryId);
    } catch (error) {
      return rejectWithValue(getErrorPayload(error));
    }
  }
);

/*
|--------------------------------------------------------------------------
| MAINTENANCE REQUESTS SLICE
|--------------------------------------------------------------------------
*/

const maintenanceRequestsSlice = createSlice({
  name: "maintenanceRequests",

  initialState,

  reducers: {

    /*
    |--------------------------------------------------------------------------
    | CLEAR ERROR
    |--------------------------------------------------------------------------
    */

    clearMaintenanceError: (state) => {
      state.error = null;
    },

    /*
    |--------------------------------------------------------------------------
    | CLEAR SUCCESS
    |--------------------------------------------------------------------------
    */

    clearMaintenanceSuccess: (state) => {
      state.success = null;
    },

    /*
    |--------------------------------------------------------------------------
    | CLEAR SELECTED REQUEST
    |--------------------------------------------------------------------------
    */

    clearSelectedMaintenanceRequest: (state) => {
      state.selectedRequest = null;
    },

    /*
    |--------------------------------------------------------------------------
    | SET MAINTENANCE FILTERS
    |--------------------------------------------------------------------------
    */

    setMaintenanceFilters: (state, action) => {
      state.filters = {
        ...state.filters,
        ...action.payload,
      };
    },

    /*
    |--------------------------------------------------------------------------
    | RESET MAINTENANCE FILTERS
    |--------------------------------------------------------------------------
    */

    resetMaintenanceFilters: (state) => {
      state.filters = {};
    },

    /*
    |--------------------------------------------------------------------------
    | RESET MAINTENANCE STATE
    |--------------------------------------------------------------------------
    */

    resetMaintenanceRequests: () => initialState,

    /*
    |--------------------------------------------------------------------------
    | UPDATE LOCAL REQUEST
    |--------------------------------------------------------------------------
    */

    updateLocalMaintenanceRequest: (state, action) => {
      const updatedRequest = action.payload;

      const index = state.requests.findIndex(
        (request) => request.id === updatedRequest.id
      );

      if (index !== -1) {
        state.requests[index] = {
          ...state.requests[index],
          ...updatedRequest,
        };
      }

      if (state.selectedRequest?.id === updatedRequest.id) {
        state.selectedRequest = {
          ...state.selectedRequest,
          ...updatedRequest,
        };
      }
    },
  },

  /*
  |--------------------------------------------------------------------------
  | EXTRA REDUCERS
  |--------------------------------------------------------------------------
  */

  extraReducers: (builder) => {

    /*
    |--------------------------------------------------------------------------
    | FETCH ALL REQUESTS
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(fetchMaintenanceRequests.pending, (state) => {
        state.loading = true;
        state.error = null;
      })

      .addCase(fetchMaintenanceRequests.fulfilled, (state, action) => {
        state.loading = false;

        const response = action.payload;
        const payload = getResponseData(response);

        state.requests = extractRequests(response);
        state.pagination = getPagination(response, payload);
        state.filters = action.meta.arg || {};
      })

      .addCase(fetchMaintenanceRequests.rejected, (state, action) => {
        state.loading = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | FETCH STATISTICS
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(fetchMaintenanceStatistics.pending, (state) => {
        state.statisticsLoading = true;
      })

      .addCase(fetchMaintenanceStatistics.fulfilled, (state, action) => {
        state.statisticsLoading = false;
        state.statistics = getResponseData(action.payload);
      })

      .addCase(fetchMaintenanceStatistics.rejected, (state, action) => {
        state.statisticsLoading = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | FETCH SINGLE REQUEST
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(fetchMaintenanceRequestById.pending, (state) => {
        state.loading = true;
        state.error = null;
      })

      .addCase(fetchMaintenanceRequestById.fulfilled, (state, action) => {
        state.loading = false;
        state.selectedRequest = getResponseData(action.payload);
      })

      .addCase(fetchMaintenanceRequestById.rejected, (state, action) => {
        state.loading = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | CREATE REQUEST
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(createMaintenanceRequest.pending, (state) => {
        state.submitting = true;
        state.error = null;
        state.success = null;
      })

      .addCase(createMaintenanceRequest.fulfilled, (state, action) => {
        state.submitting = false;

        const newRequest = getResponseData(action.payload);

        if (newRequest) {
          state.requests.unshift(newRequest);
          state.pagination.total += 1;
        }

        state.success = action.payload?.data?.message ||
          "Maintenance request created successfully.";
      })

      .addCase(createMaintenanceRequest.rejected, (state, action) => {
        state.submitting = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | UPDATE REQUEST
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(updateMaintenanceRequest.pending, (state) => {
        state.submitting = true;
        state.error = null;
        state.success = null;
      })

      .addCase(updateMaintenanceRequest.fulfilled, (state, action) => {
        state.submitting = false;

        const updatedRequest = getResponseData(action.payload);

        if (updatedRequest) {
          const index = state.requests.findIndex(
            (request) => request.id === updatedRequest.id
          );

          if (index !== -1) {
            state.requests[index] = updatedRequest;
          }

          if (state.selectedRequest?.id === updatedRequest.id) {
            state.selectedRequest = updatedRequest;
          }
        }

        state.success = action.payload?.data?.message ||
          "Maintenance request updated successfully.";
      })

      .addCase(updateMaintenanceRequest.rejected, (state, action) => {
        state.submitting = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | DELETE REQUEST
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(deleteMaintenanceRequest.pending, (state) => {
        state.submitting = true;
        state.error = null;
        state.success = null;
      })

      .addCase(deleteMaintenanceRequest.fulfilled, (state, action) => {
        state.submitting = false;

        state.requests = state.requests.filter(
          (request) => request.id !== action.payload
        );

        if (state.selectedRequest?.id === action.payload) {
          state.selectedRequest = null;
        }

        state.pagination.total = Math.max(
          0,
          state.pagination.total - 1
        );

        state.success = "Maintenance request deleted successfully.";
      })

      .addCase(deleteMaintenanceRequest.rejected, (state, action) => {
        state.submitting = false;
        state.error = action.payload;
      });

    /*
    |--------------------------------------------------------------------------
    | UPDATE REQUEST STATUS
    |--------------------------------------------------------------------------
    */

    builder
      .addCase(updateMaintenanceRequestStatus.pending, (state) => {
        state.submitting = true;
        state.error = null;
        state.success = null;
      })

      .addCase(
        updateMaintenanceRequestStatus.fulfilled,
        (state, action) => {
          state.submitting = false;

          const updatedRequest = getResponseData(action.payload);

          if (updatedRequest) {
            const index = state.requests.findIndex(
              (request) => request.id === updatedRequest.id
            );

            if (index !== -1) {
              state.requests[index] = updatedRequest;
            }

            if (state.selectedRequest?.id === updatedRequest.id) {
              state.selectedRequest = updatedRequest;
            }
          }

          state.success = action.payload?.data?.message ||
            "Maintenance request status updated successfully.";
        }
      )

      .addCase(
        updateMaintenanceRequestStatus.rejected,
        (state, action) => {
          state.submitting = false;
          state.error = action.payload;
        }
      );

    /*
    |--------------------------------------------------------------------------
    | STATUS AND RELATIONSHIP FILTERS
    |--------------------------------------------------------------------------
    */

    const filteredThunks = [
      fetchMaintenanceRequestsByStatus,
      fetchMaintenanceRequestsByProperty,
      fetchMaintenanceRequestsByUnit,
      fetchMaintenanceRequestsByTenant,
      fetchMaintenanceRequestsByTechnician,
      fetchMaintenanceRequestsByCategory,
    ];

    filteredThunks.forEach((thunk) => {
      builder
        .addCase(thunk.pending, (state) => {
          state.loading = true;
          state.error = null;
        })

        .addCase(thunk.fulfilled, (state, action) => {
          state.loading = false;

          const response = action.payload;
          const payload = getResponseData(response);

          state.requests = extractRequests(response);
          state.pagination = getPagination(response, payload);
        })

        .addCase(thunk.rejected, (state, action) => {
          state.loading = false;
          state.error = action.payload;
        });
    });
  },
});

/*
|--------------------------------------------------------------------------
| EXPORT ACTIONS
|--------------------------------------------------------------------------
*/

export const {
  clearMaintenanceError,
  clearMaintenanceSuccess,
  clearSelectedMaintenanceRequest,
  setMaintenanceFilters,
  resetMaintenanceFilters,
  resetMaintenanceRequests,
  updateLocalMaintenanceRequest,
} = maintenanceRequestsSlice.actions;

/*
|--------------------------------------------------------------------------
| EXPORT SELECTORS
|--------------------------------------------------------------------------
*/

export const selectMaintenanceRequests = (state) =>
  state.maintenanceRequests.requests;

export const selectMaintenanceStatistics = (state) =>
  state.maintenanceRequests.statistics;

export const selectSelectedMaintenanceRequest = (state) =>
  state.maintenanceRequests.selectedRequest;

export const selectMaintenancePagination = (state) =>
  state.maintenanceRequests.pagination;

export const selectMaintenanceFilters = (state) =>
  state.maintenanceRequests.filters;

export const selectMaintenanceLoading = (state) =>
  state.maintenanceRequests.loading;

export const selectMaintenanceSubmitting = (state) =>
  state.maintenanceRequests.submitting;

export const selectMaintenanceStatisticsLoading = (state) =>
  state.maintenanceRequests.statisticsLoading;

export const selectMaintenanceError = (state) =>
  state.maintenanceRequests.error;

export const selectMaintenanceSuccess = (state) =>
  state.maintenanceRequests.success;

/*
|--------------------------------------------------------------------------
| EXPORT REDUCER
|--------------------------------------------------------------------------
*/

export default maintenanceRequestsSlice.reducer;
