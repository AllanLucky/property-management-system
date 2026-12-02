
import {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";

import {
  AlertCircle,
  RefreshCw,
} from "lucide-react";

import {
  useNavigate,
  useParams,
} from "react-router-dom";

import Swal from "sweetalert2";

import MaintenanceRequestHeader from "./MaintenanceRequestHeader";
import MaintenanceRequestForm from "./MaintenanceRequestForm";

import useMaintenanceRequests from "../../../hooks/useMaintenanceRequests";
import useProperties from "../../../hooks/useProperties";
import useApartment from "../../../hooks/useApartment";
import useUnits from "../../../hooks/useUnits";
import useTenants from "../../../hooks/useTenant";
import useMaintenanceCategories from "../../../hooks/useMaintenanceCategories";

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

const MAINTENANCE_INDEX_PATH = "/super-admin/maintenance";

const INITIAL_VALUES = {
  property_id: "",
  apartment_id: "",
  unit_id: "",
  tenant_id: "",
  category_id: "",
  title: "",
  description: "",
  priority: "medium",
  is_emergency: false,
  scheduled_at: "",
  estimated_cost: "",
  notes: "",
};

const VALID_PRIORITIES = [
  "low",
  "medium",
  "high",
  "urgent",
];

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

const normalizeBoolean = (value) =>
  value === true ||
  value === 1 ||
  value === "1" ||
  value === "true";

/*
|--------------------------------------------------------------------------
| Normalize API Envelope
|--------------------------------------------------------------------------
*/

const unwrapResponse = (response) => {
  let current = response;

  for (let index = 0; index < 6; index += 1) {
    if (!isObject(current)) {
      return current;
    }

    if (hasValue(current.id)) {
      return current;
    }

    if (isObject(current.data)) {
      current = current.data;
      continue;
    }

    if (isObject(current.maintenanceRequest)) {
      current = current.maintenanceRequest;
      continue;
    }

    if (isObject(current.maintenance_request)) {
      current = current.maintenance_request;
      continue;
    }

    if (isObject(current.request)) {
      current = current.request;
      continue;
    }

    break;
  }

  return current;
};

/*
|--------------------------------------------------------------------------
| Extract Error Message
|--------------------------------------------------------------------------
*/

const extractErrorMessage = (error) => {
  if (!error) {
    return "Unable to update maintenance request.";
  }

  if (typeof error === "string") {
    return error;
  }

  return (
    error?.response?.data?.message ||
    error?.data?.message ||
    error?.message ||
    error?.error ||
    "Unable to update maintenance request."
  );
};

/*
|--------------------------------------------------------------------------
| Extract Validation Errors
|--------------------------------------------------------------------------
*/

const extractValidationErrors = (error) => {
  const errors =
    error?.response?.data?.errors ||
    error?.data?.errors ||
    error?.errors ||
    {};

  if (!isObject(errors)) {
    return {};
  }

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : messages,
    ])
  );
};

/*
|--------------------------------------------------------------------------
| Extract Maintenance Request Data
|--------------------------------------------------------------------------
*/

const extractMaintenanceRequestData = (response) => {
  if (!isObject(response)) {
    return null;
  }

  const candidates = [
    response.data?.data,
    response.data?.maintenanceRequest,
    response.data?.maintenance_request,
    response.data?.request,
    response.data,
    response.maintenanceRequest,
    response.maintenance_request,
    response.request,
    response,
  ];

  for (const candidate of candidates) {
    if (!isObject(candidate)) {
      continue;
    }

    if (hasValue(candidate.id)) {
      return candidate;
    }

    const nested = unwrapResponse(candidate);

    if (
      isObject(nested) &&
      hasValue(nested.id)
    ) {
      return nested;
    }
  }

  return null;
};

/*
|--------------------------------------------------------------------------
| Extract Lookup Records
|--------------------------------------------------------------------------
*/

const extractRecords = (response, resourceKeys = []) => {
  if (Array.isArray(response)) {
    return response;
  }

  if (!isObject(response)) {
    return [];
  }

  const candidates = [
    response.data?.data,
    response.data?.items,
    response.data,
    response.items,
    response.records,
    response,
  ];

  for (const candidate of candidates) {
    if (Array.isArray(candidate)) {
      return candidate;
    }
  }

  for (const key of resourceKeys) {
    const keyedCandidates = [
      response?.[key],
      response?.data?.[key],
      response?.data?.data?.[key],
    ];

    for (const candidate of keyedCandidates) {
      if (Array.isArray(candidate)) {
        return candidate;
      }
    }
  }

  return [];
};

/*
|--------------------------------------------------------------------------
| Normalize Date For Datetime-Local
|--------------------------------------------------------------------------
*/

const normalizeDateTime = (value) => {
  if (!value) {
    return "";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "";
  }

  const localDate = new Date(
    date.getTime() -
    date.getTimezoneOffset() * 60000
  );

  return localDate.toISOString().slice(0, 16);
};

/*
|--------------------------------------------------------------------------
| Normalize Maintenance Request
|--------------------------------------------------------------------------
*/

const normalizeMaintenanceRequest = (request) => {
  if (!request) {
    return { ...INITIAL_VALUES };
  }

  return {
    ...INITIAL_VALUES,

    property_id: String(
      request.property_id ??
      request.property?.id ??
      ""
    ),

    apartment_id: String(
      request.apartment_id ??
      request.apartment?.id ??
      ""
    ),

    unit_id: String(
      request.unit_id ??
      request.unit?.id ??
      ""
    ),

    tenant_id: String(
      request.tenant_id ??
      request.tenant?.id ??
      ""
    ),

    category_id: String(
      request.category_id ??
      request.category?.id ??
      ""
    ),

    title: request.title || "",

    description: request.description || "",

    priority: VALID_PRIORITIES.includes(request.priority)
      ? request.priority
      : "medium",

    is_emergency: normalizeBoolean(
      request.is_emergency
    ),

    scheduled_at: normalizeDateTime(
      request.scheduled_at
    ),

    estimated_cost:
      request.estimated_cost === null ||
        request.estimated_cost === undefined
        ? ""
        : String(request.estimated_cost),

    notes:
      request.notes ??
      request.completion_notes ??
      "",
  };
};

/*
|--------------------------------------------------------------------------
| Check Request Success
|--------------------------------------------------------------------------
*/

const isSuccessfulResponse = (response) => {
  if (!isObject(response)) {
    return false;
  }

  const body =
    isObject(response.data)
      ? response.data
      : response;

  if (
    body.success === false ||
    body.status === false
  ) {
    return false;
  }

  if (
    body.success === true ||
    body.status === true
  ) {
    return true;
  }

  if (
    typeof body.code === "number" &&
    body.code >= 200 &&
    body.code < 300
  ) {
    return true;
  }

  if (
    hasValue(body.id) ||
    hasValue(body.data?.id)
  ) {
    return true;
  }

  return false;
};

/*
|--------------------------------------------------------------------------
| Component
|--------------------------------------------------------------------------
*/

const EditMaintenanceRequest = () => {
  const navigate = useNavigate();
  const { id } = useParams();

  /*
  |--------------------------------------------------------------------------
  | Maintenance Request Hook
  |--------------------------------------------------------------------------
  */

  const {
    selectedRequest,
    fetchMaintenanceRequest,
    updateMaintenanceRequest,
    loading: requestLoading = false,
    submitting = false,
    error,
    clearError,
  } = useMaintenanceRequests();

  /*
  |--------------------------------------------------------------------------
  | Property Hook
  |--------------------------------------------------------------------------
  */

  const {
    properties: propertyRecords = [],
    loading: propertiesLoading = false,
  } = useProperties({
    autoFetch: true,
  });

  /*
  |--------------------------------------------------------------------------
  | Apartment Hook
  |--------------------------------------------------------------------------
  |
  | Load apartments directly from the Apartments API.
  | Do not depend on nested unit.apartment relationships.
  |
  */

  const {
    apartments: apartmentRecords = [],
    loading: apartmentsLoading = false,
    getApartments,
  } = useApartment();

  useEffect(() => {
    getApartments({
      per_page: 1000,
    });
  }, [getApartments]);

  /*
  |--------------------------------------------------------------------------
  | Unit Hook
  |--------------------------------------------------------------------------
  */

  const {
    units: unitRecords = [],
    loading: unitsLoading = false,
  } = useUnits({
    autoFetch: true,
  });

  /*
  |--------------------------------------------------------------------------
  | Tenant Hook
  |--------------------------------------------------------------------------
  */

  const {
    tenants: tenantRecords = [],
    loading: tenantsLoading = false,
  } = useTenants({
    autoFetch: true,
  });

  /*
  |--------------------------------------------------------------------------
  | Maintenance Category Hook
  |--------------------------------------------------------------------------
  */

  const {
    categories: categoryRecords = [],
    loading: categoriesLoading = false,
  } = useMaintenanceCategories({
    autoFetch: true,
  });

  /*
  |--------------------------------------------------------------------------
  | Normalize Lookup Records
  |--------------------------------------------------------------------------
  */

  const properties = useMemo(
    () => extractRecords(
      propertyRecords,
      ["properties"]
    ),
    [propertyRecords]
  );

  const apartments = useMemo(
    () => extractRecords(
      apartmentRecords,
      ["apartments"]
    ),
    [apartmentRecords]
  );

  const units = useMemo(
    () => extractRecords(
      unitRecords,
      ["units"]
    ),
    [unitRecords]
  );

  const tenants = useMemo(
    () => extractRecords(
      tenantRecords,
      ["tenants"]
    ),
    [tenantRecords]
  );

  const categories = useMemo(
    () => extractRecords(
      categoryRecords,
      [
        "categories",
        "maintenanceCategories",
        "maintenance_categories",
      ]
    ),
    [categoryRecords]
  );

  /*
  |--------------------------------------------------------------------------
  | Local State
  |--------------------------------------------------------------------------
  */

  const [formValues, setFormValues] = useState({
    ...INITIAL_VALUES,
  });

  const [maintenanceRequest, setMaintenanceRequest] = useState(null);

  const [submittingForm, setSubmittingForm] = useState(false);

  const [loadingRequest, setLoadingRequest] = useState(true);

  const [serverError, setServerError] = useState("");

  const [fieldErrors, setFieldErrors] = useState({});

  const [requestLoaded, setRequestLoaded] = useState(false);

  const submissionStartedRef = useRef(false);
  const loadedRequestIdRef = useRef(null);

  /*
  |--------------------------------------------------------------------------
  | Loading State
  |--------------------------------------------------------------------------
  */

  const isUpdating =
    Boolean(submittingForm) ||
    Boolean(submitting);

  const lookupLoading =
    Boolean(propertiesLoading) ||
    Boolean(apartmentsLoading) ||
    Boolean(unitsLoading) ||
    Boolean(tenantsLoading) ||
    Boolean(categoriesLoading);

  const isLoading =
    Boolean(loadingRequest) ||
    Boolean(requestLoading);

  /*
  |--------------------------------------------------------------------------
  | Fetch Maintenance Request
  |--------------------------------------------------------------------------
  */

  useEffect(() => {
    let mounted = true;

    const loadMaintenanceRequest = async () => {
      if (!id) {
        setServerError(
          "Maintenance request ID is missing."
        );

        setLoadingRequest(false);
        setRequestLoaded(false);

        return;
      }

      setLoadingRequest(true);
      setServerError("");
      setFieldErrors({});
      setRequestLoaded(false);
      setMaintenanceRequest(null);
      setFormValues({ ...INITIAL_VALUES });

      loadedRequestIdRef.current = null;

      try {
        clearError?.();

        const response = await fetchMaintenanceRequest(id);

        if (!mounted) {
          return;
        }

        const requestData =
          extractMaintenanceRequestData(response);

        if (!requestData) {
          throw new Error(
            "Maintenance request details could not be loaded. Please verify the API response."
          );
        }

        setMaintenanceRequest(requestData);

        setFormValues(
          normalizeMaintenanceRequest(requestData)
        );

        loadedRequestIdRef.current = String(id);

        setRequestLoaded(true);
      } catch (err) {
        if (!mounted) {
          return;
        }

        const message = extractErrorMessage(err);

        setServerError(message);
        setRequestLoaded(false);

        if (import.meta.env.DEV) {
          console.error(
            "[EditMaintenanceRequest] Fetch failed:",
            err
          );
        }
      } finally {
        if (mounted) {
          setLoadingRequest(false);
        }
      }
    };

    loadMaintenanceRequest();

    return () => {
      mounted = false;
    };
  }, [
    id,
    fetchMaintenanceRequest,
    clearError,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Synchronize Request From Hook
  |--------------------------------------------------------------------------
  */

  useEffect(() => {
    if (
      !selectedRequest?.id ||
      !id ||
      String(selectedRequest.id) !== String(id)
    ) {
      return;
    }

    if (
      loadedRequestIdRef.current === String(id)
    ) {
      return;
    }

    setMaintenanceRequest(selectedRequest);

    setFormValues(
      normalizeMaintenanceRequest(selectedRequest)
    );

    loadedRequestIdRef.current = String(id);

    setRequestLoaded(true);
    setLoadingRequest(false);
    setServerError("");
  }, [selectedRequest, id]);

  /*
  |--------------------------------------------------------------------------
  | Preserve Selected Apartment
  |--------------------------------------------------------------------------
  |
  | If the apartment is missing from the general apartment list but
  | exists in the fetched maintenance request, keep it available.
  |
  */

  const availableApartments = useMemo(() => {
    const apartmentMap = new Map();

    apartments.forEach((apartment) => {
      if (apartment?.id) {
        apartmentMap.set(
          String(apartment.id),
          apartment
        );
      }
    });

    const selectedApartment =
      maintenanceRequest?.apartment ||
      selectedRequest?.apartment;

    if (selectedApartment?.id) {
      apartmentMap.set(
        String(selectedApartment.id),
        selectedApartment
      );
    }

    return Array.from(apartmentMap.values());
  }, [
    apartments,
    maintenanceRequest,
    selectedRequest,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Handle Field Changes
  |--------------------------------------------------------------------------
  */

  const handleChange = useCallback(
    (eventOrField, maybeValue) => {
      let name;
      let value;

      if (typeof eventOrField === "string") {
        name = eventOrField;
        value = maybeValue;
      } else {
        name = eventOrField?.target?.name;

        if (eventOrField?.target?.type === "checkbox") {
          value = eventOrField.target.checked;
        } else {
          value = eventOrField?.target?.value;
        }
      }

      if (!name) {
        return;
      }

      if (
        [
          "property_id",
          "apartment_id",
          "unit_id",
          "tenant_id",
          "category_id",
        ].includes(name)
      ) {
        value = value === "" ? "" : String(value);
      }

      setFormValues((current) => ({
        ...current,
        [name]: value,

        ...(name === "property_id"
          ? {
            apartment_id: "",
            unit_id: "",
          }
          : {}),

        ...(name === "apartment_id"
          ? {
            unit_id: "",
          }
          : {}),
      }));

      setFieldErrors((current) => {
        const next = { ...current };

        delete next[name];

        if (name === "property_id") {
          delete next.apartment_id;
          delete next.unit_id;
        }

        if (name === "apartment_id") {
          delete next.unit_id;
        }

        return next;
      });

      setServerError("");
    },
    []
  );

  /*
  |--------------------------------------------------------------------------
  | Client Validation
  |--------------------------------------------------------------------------
  */

  const validate = useCallback(
    (values) => {
      const validationErrors = {};

      const propertyId = String(
        values.property_id || ""
      ).trim();

      const apartmentId = String(
        values.apartment_id || ""
      ).trim();

      const unitId = String(
        values.unit_id || ""
      ).trim();

      const tenantId = String(
        values.tenant_id || ""
      ).trim();

      const categoryId = String(
        values.category_id || ""
      ).trim();

      const title = String(
        values.title || ""
      ).trim();

      const description = String(
        values.description || ""
      ).trim();

      const priority = String(
        values.priority || ""
      ).trim();

      const estimatedCost = values.estimated_cost;

      if (!propertyId) {
        validationErrors.property_id =
          "Please select a property.";
      } else if (!/^\d+$/.test(propertyId)) {
        validationErrors.property_id =
          "The selected property is invalid.";
      }

      if (
        apartmentId &&
        !/^\d+$/.test(apartmentId)
      ) {
        validationErrors.apartment_id =
          "The selected apartment is invalid.";
      }

      if (
        unitId &&
        !/^\d+$/.test(unitId)
      ) {
        validationErrors.unit_id =
          "The selected unit is invalid.";
      } else if (unitId) {
        const selectedUnit = units.find(
          (unit) => String(unit.id) === unitId
        );

        if (selectedUnit) {
          const unitPropertyId =
            selectedUnit.property_id ??
            selectedUnit.property?.id;

          const unitApartmentId =
            selectedUnit.apartment_id ??
            selectedUnit.apartment?.id;

          if (
            unitPropertyId &&
            String(unitPropertyId) !== propertyId
          ) {
            validationErrors.unit_id =
              "The selected unit does not belong to the selected property.";
          }

          if (
            apartmentId &&
            unitApartmentId &&
            String(unitApartmentId) !== apartmentId
          ) {
            validationErrors.unit_id =
              "The selected unit does not belong to the selected apartment.";
          }
        }
      }

      if (
        tenantId &&
        !/^\d+$/.test(tenantId)
      ) {
        validationErrors.tenant_id =
          "The selected tenant is invalid.";
      }

      if (
        categoryId &&
        !/^\d+$/.test(categoryId)
      ) {
        validationErrors.category_id =
          "The selected maintenance category is invalid.";
      }

      if (!title) {
        validationErrors.title =
          "Maintenance request title is required.";
      } else if (
        title.length < 3 ||
        title.length > 255
      ) {
        validationErrors.title =
          "Title must contain between 3 and 255 characters.";
      }

      if (!description) {
        validationErrors.description =
          "Please describe the maintenance problem.";
      } else if (description.length < 10) {
        validationErrors.description =
          "Description must contain at least 10 characters.";
      }

      if (!VALID_PRIORITIES.includes(priority)) {
        validationErrors.priority =
          "Please select a valid priority.";
      }

      if (
        estimatedCost !== "" &&
        estimatedCost !== null &&
        estimatedCost !== undefined
      ) {
        const numericCost = Number(estimatedCost);

        if (!Number.isFinite(numericCost)) {
          validationErrors.estimated_cost =
            "Estimated cost must be a valid number.";
        } else if (numericCost < 0) {
          validationErrors.estimated_cost =
            "Estimated cost cannot be negative.";
        }
      }

      if (values.scheduled_at) {
        const scheduledDate = new Date(
          values.scheduled_at
        );

        if (Number.isNaN(scheduledDate.getTime())) {
          validationErrors.scheduled_at =
            "Please enter a valid scheduled date.";
        }
      }

      if (String(values.notes || "").length > 2000) {
        validationErrors.notes =
          "Additional notes cannot exceed 2000 characters.";
      }

      setFieldErrors(validationErrors);

      return Object.keys(validationErrors).length === 0;
    },
    [units]
  );

  /*
  |--------------------------------------------------------------------------
  | Build API Payload
  |--------------------------------------------------------------------------
  */

  const buildPayload = useCallback((values) => {
    let scheduledAt = null;

    if (values.scheduled_at) {
      const date = new Date(values.scheduled_at);

      if (Number.isNaN(date.getTime())) {
        throw new Error("Invalid scheduled date.");
      }

      scheduledAt = date.toISOString();
    }

    return {
      property_id: Number(values.property_id),

      apartment_id: values.apartment_id
        ? Number(values.apartment_id)
        : null,

      unit_id: values.unit_id
        ? Number(values.unit_id)
        : null,

      tenant_id: values.tenant_id
        ? Number(values.tenant_id)
        : null,

      category_id: values.category_id
        ? Number(values.category_id)
        : null,

      title: String(values.title || "").trim(),

      description: String(values.description || "").trim(),

      priority: values.priority,

      is_emergency: normalizeBoolean(
        values.is_emergency
      ),

      scheduled_at: scheduledAt,

      estimated_cost:
        values.estimated_cost === "" ||
          values.estimated_cost === null ||
          values.estimated_cost === undefined
          ? null
          : Number(values.estimated_cost),

      notes: String(values.notes || "").trim() || null,
    };
  }, []);

  /*
  |--------------------------------------------------------------------------
  | Submit Maintenance Request Update
  |--------------------------------------------------------------------------
  */

  const handleSubmit = async (eventOrValues) => {
    eventOrValues?.preventDefault?.();

    if (submissionStartedRef.current) {
      return;
    }

    if (!id) {
      setServerError(
        "Maintenance request ID is missing."
      );

      return;
    }

    const isValuesObject =
      isObject(eventOrValues) &&
      !eventOrValues?.target &&
      typeof eventOrValues?.preventDefault !== "function";

    const submittedValues = isValuesObject
      ? eventOrValues
      : {};

    const values = {
      ...formValues,
      ...submittedValues,
    };

    const normalizedValues = {
      ...values,

      property_id: String(
        values.property_id || ""
      ).trim(),

      apartment_id: String(
        values.apartment_id || ""
      ).trim(),

      unit_id: String(
        values.unit_id || ""
      ).trim(),

      tenant_id: String(
        values.tenant_id || ""
      ).trim(),

      category_id: String(
        values.category_id || ""
      ).trim(),

      title: String(
        values.title || ""
      ).trim(),

      description: String(
        values.description || ""
      ).trim(),

      priority: String(
        values.priority || "medium"
      ).trim(),

      is_emergency: normalizeBoolean(
        values.is_emergency
      ),

      estimated_cost:
        values.estimated_cost === "" ||
          values.estimated_cost === null ||
          values.estimated_cost === undefined
          ? ""
          : values.estimated_cost,

      notes: String(
        values.notes || ""
      ).trim(),
    };

    if (!validate(normalizedValues)) {
      return;
    }

    try {
      submissionStartedRef.current = true;

      setSubmittingForm(true);
      setServerError("");
      setFieldErrors({});

      clearError?.();

      const payload = buildPayload(normalizedValues);

      if (import.meta.env.DEV) {
        console.group(
          "[EditMaintenanceRequest] Update maintenance request"
        );

        console.log("Request ID:", id);
        console.log("Form values:", normalizedValues);
        console.log("API payload:", payload);

        console.groupEnd();
      }

      const result = await updateMaintenanceRequest(
        id,
        payload
      );

      if (!isSuccessfulResponse(result)) {
        const message =
          extractErrorMessage(result) ||
          "Unable to update maintenance request.";

        const validationErrors =
          extractValidationErrors(result);

        setServerError(message);
        setFieldErrors(validationErrors);

        await Swal.fire({
          icon: "error",
          title: "Unable to Update Maintenance Request",
          text: message,
          confirmButtonText: "Close",
          confirmButtonColor: "#dc2626",
        });

        return;
      }

      const updatedRequest =
        extractMaintenanceRequestData(result);

      const message =
        result?.data?.message ||
        result?.message ||
        `${updatedRequest?.reference || "Maintenance request"} updated successfully.`;

      await Swal.fire({
        icon: "success",
        title: "Maintenance Request Updated",
        text: message,
        confirmButtonText: "View Requests",
        confirmButtonColor: "#4f46e5",
      });

      navigate(MAINTENANCE_INDEX_PATH, {
        replace: true,
      });
    } catch (err) {
      const message = extractErrorMessage(err);

      const validationErrors =
        extractValidationErrors(err);

      setServerError(message);
      setFieldErrors(validationErrors);

      if (import.meta.env.DEV) {
        console.error(
          "[EditMaintenanceRequest] Update failed:",
          err
        );
      }

      await Swal.fire({
        icon: "error",
        title: "Unable to Update Maintenance Request",
        text: message,
        confirmButtonText: "Close",
        confirmButtonColor: "#dc2626",
      });
    } finally {
      submissionStartedRef.current = false;
      setSubmittingForm(false);
    }
  };

  /*
  |--------------------------------------------------------------------------
  | Cancel
  |--------------------------------------------------------------------------
  */

  const handleCancel = useCallback(() => {
    if (isUpdating) {
      return;
    }

    navigate(MAINTENANCE_INDEX_PATH);
  }, [
    isUpdating,
    navigate,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Dismiss Error
  |--------------------------------------------------------------------------
  */

  const handleDismissError = useCallback(() => {
    setServerError("");
    setFieldErrors({});
    clearError?.();
  }, [clearError]);

  /*
  |--------------------------------------------------------------------------
  | Render
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0 space-y-6">

      {/* PAGE HEADER */}

      <MaintenanceRequestHeader
        loading={isUpdating}
      />

      {/* ERROR MESSAGE */}

      {(serverError || error) && (
        <div className="rounded-2xl border border-red-200 bg-red-50 p-4 sm:p-5">
          <div className="flex gap-3">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600">
              <AlertCircle className="h-5 w-5" />
            </div>

            <div className="min-w-0 flex-1">
              <h2 className="text-sm font-semibold text-red-800">
                Unable to load or update maintenance request
              </h2>

              <p className="mt-1 text-sm leading-6 text-red-700">
                {serverError || extractErrorMessage(error)}
              </p>

              <button
                type="button"
                onClick={handleDismissError}
                disabled={isUpdating}
                className="mt-3 inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-60"
              >
                <RefreshCw className="h-3.5 w-3.5" />
                Dismiss Error
              </button>
            </div>
          </div>
        </div>
      )}

      {/* REQUEST LOADING */}

      {isLoading && (
        <div className="flex items-center gap-3 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5">
          <RefreshCw className="h-5 w-5 animate-spin text-indigo-600" />

          <div>
            <p className="text-sm font-semibold text-indigo-800">
              Loading maintenance request details...
            </p>

            <p className="mt-1 text-xs text-indigo-600">
              Please wait while the request information is retrieved.
            </p>
          </div>
        </div>
      )}

      {/* LOOKUP LOADING */}

      {!isLoading && lookupLoading && (
        <div className="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3">
          <RefreshCw className="h-4 w-4 animate-spin text-indigo-600" />

          <p className="text-sm font-medium text-indigo-700">
            Loading properties, apartments, units, tenants and categories...
          </p>
        </div>
      )}

      {/* EDIT FORM */}

      {!isLoading && requestLoaded && (
        <MaintenanceRequestForm
          mode="edit"
          selectedRequest={
            maintenanceRequest || selectedRequest
          }
          initialData={maintenanceRequest || formValues}
          values={formValues}
          properties={properties}
          apartments={availableApartments}
          units={units}
          tenants={tenants}
          categories={categories}
          submitting={isUpdating}
          errors={fieldErrors}
          onChange={handleChange}
          onSubmit={handleSubmit}
          onCancel={handleCancel}
        />
      )}

      {/* REQUEST NOT FOUND */}

      {!isLoading &&
        !requestLoaded &&
        !serverError &&
        !error && (
          <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
              <AlertCircle className="h-7 w-7" />
            </div>

            <h2 className="mt-4 text-base font-semibold text-slate-900">
              Maintenance request not found
            </h2>

            <p className="mt-2 text-sm text-slate-500">
              The maintenance request may have been deleted or the requested record does not exist.
            </p>

            <button
              type="button"
              onClick={() => navigate(MAINTENANCE_INDEX_PATH)}
              className="mt-5 inline-flex h-11 items-center justify-center rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
              Back to Maintenance Requests
            </button>
          </div>
        )}
    </div>
  );
};

export default EditMaintenanceRequest;
