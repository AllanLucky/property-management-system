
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

import { useNavigate } from "react-router-dom";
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
| Extract Error Message
|--------------------------------------------------------------------------
*/

const extractErrorMessage = (error) => {
  if (!error) {
    return "Unable to create maintenance request.";
  }

  if (typeof error === "string") {
    return error;
  }

  return (
    error?.response?.data?.message ||
    error?.data?.message ||
    error?.message ||
    error?.error ||
    "Unable to create maintenance request."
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

    let current = candidate;

    for (let index = 0; index < 5; index += 1) {
      if (!isObject(current)) {
        break;
      }

      if (hasValue(current.id)) {
        return current;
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

      if (isObject(current.data)) {
        current = current.data;
        continue;
      }

      break;
    }
  }

  return null;
};

/*
|--------------------------------------------------------------------------
| Check Request Success
|--------------------------------------------------------------------------
*/

const isSuccessfulResponse = (response, createdRequest) => {
  if (createdRequest?.id) {
    return true;
  }

  if (!isObject(response)) {
    return false;
  }

  const body = isObject(response.data)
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
    typeof body.status === "number" &&
    body.status >= 200 &&
    body.status < 300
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

  return false;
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

  const queue = [response];
  const visited = new Set();

  const keys = [
    ...resourceKeys,
    "data",
    "items",
    "records",
    "results",
  ];

  while (queue.length > 0) {
    const current = queue.shift();

    if (!isObject(current) || visited.has(current)) {
      continue;
    }

    visited.add(current);

    for (const key of keys) {
      const candidate = current[key];

      if (Array.isArray(candidate)) {
        return candidate;
      }

      if (isObject(candidate)) {
        queue.push(candidate);
      }
    }
  }

  return [];
};

/*
|--------------------------------------------------------------------------
| Normalize Maintenance Request Payload
|--------------------------------------------------------------------------
*/

const buildMaintenancePayload = (values) => {
  const estimatedCost =
    values.estimated_cost === "" ||
      values.estimated_cost === null ||
      values.estimated_cost === undefined
      ? null
      : Number(values.estimated_cost);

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

    description: String(
      values.description || ""
    ).trim(),

    priority: values.priority || "medium",

    is_emergency: normalizeBoolean(
      values.is_emergency
    ),

    estimated_cost: estimatedCost,

    notes: String(values.notes || "").trim() || null,
  };
};

/*
|--------------------------------------------------------------------------
| Component
|--------------------------------------------------------------------------
*/

const CreateMaintenanceRequest = () => {
  const navigate = useNavigate();

  /*
  |--------------------------------------------------------------------------
  | Maintenance Request Hook
  |--------------------------------------------------------------------------
  */

  const {
    createMaintenanceRequest,
    submitting,
    error,
    clearError,
  } = useMaintenanceRequests();

  /*
  |--------------------------------------------------------------------------
  | Property Hook
  |--------------------------------------------------------------------------
  |
  | IMPORTANT:
  | useProperty does not automatically fetch properties.
  | We must explicitly call getProperties().
  |
  */

  const {
    properties: propertyRecords = [],
    loading: propertiesLoading = false,
    error: propertiesError,
    getProperties,
  } = useProperties();

  useEffect(() => {
    getProperties({
      per_page: 1000,
    }).catch((err) => {
      if (import.meta.env.DEV) {
        console.error(
          "[CreateMaintenanceRequest] Failed to load properties:",
          err
        );
      }
    });
  }, [getProperties]);

  /*
  |--------------------------------------------------------------------------
  | Apartment Hook
  |--------------------------------------------------------------------------
  */

  const {
    apartments: apartmentRecords = [],
    loading: apartmentsLoading = false,
    getApartments,
  } = useApartment();

  useEffect(() => {
    getApartments({
      per_page: 1000,
    }).catch((err) => {
      if (import.meta.env.DEV) {
        console.error(
          "[CreateMaintenanceRequest] Failed to load apartments:",
          err
        );
      }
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
    () =>
      extractRecords(
        propertyRecords,
        ["properties"]
      ),
    [propertyRecords]
  );

  const apartments = useMemo(
    () =>
      extractRecords(
        apartmentRecords,
        ["apartments"]
      ),
    [apartmentRecords]
  );

  const units = useMemo(
    () =>
      extractRecords(
        unitRecords,
        ["units"]
      ),
    [unitRecords]
  );

  const tenants = useMemo(
    () =>
      extractRecords(
        tenantRecords,
        ["tenants"]
      ),
    [tenantRecords]
  );

  const categories = useMemo(
    () =>
      extractRecords(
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
  | Development Lookup Diagnostics
  |--------------------------------------------------------------------------
  */

  useEffect(() => {
    if (!import.meta.env.DEV) {
      return;
    }

    console.group(
      "[CreateMaintenanceRequest] Lookup data"
    );

    console.log("Property records:", propertyRecords);
    console.log("Normalized properties:", properties);
    console.log("Property loading:", propertiesLoading);
    console.log("Property error:", propertiesError);

    console.log("Apartments:", apartments);
    console.log("Units:", units);
    console.log("Tenants:", tenants);
    console.log("Categories:", categories);

    console.groupEnd();
  }, [
    propertyRecords,
    properties,
    propertiesLoading,
    propertiesError,
    apartments,
    units,
    tenants,
    categories,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Local State
  |--------------------------------------------------------------------------
  */

  const [submittingForm, setSubmittingForm] = useState(false);

  const [serverError, setServerError] = useState("");

  const [fieldErrors, setFieldErrors] = useState({});

  /*
  |--------------------------------------------------------------------------
  | Stable Function Refs
  |--------------------------------------------------------------------------
  */

  const createRequestRef = useRef(createMaintenanceRequest);
  const clearErrorRef = useRef(clearError);
  const getPropertiesRef = useRef(getProperties);

  useEffect(() => {
    createRequestRef.current = createMaintenanceRequest;
  }, [createMaintenanceRequest]);

  useEffect(() => {
    clearErrorRef.current = clearError;
  }, [clearError]);

  useEffect(() => {
    getPropertiesRef.current = getProperties;
  }, [getProperties]);

  /*
  |--------------------------------------------------------------------------
  | Request Guard
  |--------------------------------------------------------------------------
  */

  const submissionStartedRef = useRef(false);

  /*
  |--------------------------------------------------------------------------
  | Loading State
  |--------------------------------------------------------------------------
  */

  const isCreating =
    Boolean(submittingForm) ||
    Boolean(submitting);

  const lookupLoading =
    Boolean(propertiesLoading) ||
    Boolean(apartmentsLoading) ||
    Boolean(unitsLoading) ||
    Boolean(tenantsLoading) ||
    Boolean(categoriesLoading);

  /*
  |--------------------------------------------------------------------------
  | Handle Field Changes
  |--------------------------------------------------------------------------
  */

  const handleChange = useCallback(
    (eventOrField, maybeValue) => {
      let name;

      if (typeof eventOrField === "string") {
        name = eventOrField;
      } else {
        name = eventOrField?.target?.name;
      }

      if (!name) {
        return;
      }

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
      const errors = {};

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

      /*
      |--------------------------------------------------------------------------
      | Property Validation
      |--------------------------------------------------------------------------
      */

      if (!propertyId) {
        errors.property_id =
          "Please select a property.";
      } else if (!/^\d+$/.test(propertyId)) {
        errors.property_id =
          "The selected property is invalid.";
      } else if (
        !properties.some(
          (property) => String(property.id) === propertyId
        )
      ) {
        errors.property_id =
          properties.length === 0
            ? "No properties are currently available. Please reload the property list."
            : "The selected property could not be found.";
      }

      /*
      |--------------------------------------------------------------------------
      | Apartment Validation
      |--------------------------------------------------------------------------
      */

      if (
        apartmentId &&
        !/^\d+$/.test(apartmentId)
      ) {
        errors.apartment_id =
          "The selected apartment is invalid.";
      } else if (apartmentId) {
        const selectedApartment = apartments.find(
          (apartment) =>
            String(apartment.id) === apartmentId
        );

        if (!selectedApartment) {
          errors.apartment_id =
            "The selected apartment could not be found.";
        } else {
          const apartmentPropertyId =
            selectedApartment.property_id ??
            selectedApartment.property?.id;

          if (
            apartmentPropertyId &&
            String(apartmentPropertyId) !== propertyId
          ) {
            errors.apartment_id =
              "The selected apartment does not belong to the selected property.";
          }
        }
      }

      /*
      |--------------------------------------------------------------------------
      | Unit Validation
      |--------------------------------------------------------------------------
      */

      if (
        unitId &&
        !/^\d+$/.test(unitId)
      ) {
        errors.unit_id =
          "The selected unit is invalid.";
      } else if (unitId) {
        const selectedUnit = units.find(
          (unit) => String(unit.id) === unitId
        );

        if (!selectedUnit) {
          errors.unit_id =
            "The selected unit could not be found.";
        } else {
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
            errors.unit_id =
              "The selected unit does not belong to the selected property.";
          }

          if (
            apartmentId &&
            unitApartmentId &&
            String(unitApartmentId) !== apartmentId
          ) {
            errors.unit_id =
              "The selected unit does not belong to the selected apartment.";
          }
        }
      }

      /*
      |--------------------------------------------------------------------------
      | Tenant Validation
      |--------------------------------------------------------------------------
      */

      if (
        tenantId &&
        !/^\d+$/.test(tenantId)
      ) {
        errors.tenant_id =
          "The selected tenant is invalid.";
      }

      /*
      |--------------------------------------------------------------------------
      | Category Validation
      |--------------------------------------------------------------------------
      */

      if (
        categoryId &&
        !/^\d+$/.test(categoryId)
      ) {
        errors.category_id =
          "The selected maintenance category is invalid.";
      }

      /*
      |--------------------------------------------------------------------------
      | Title Validation
      |--------------------------------------------------------------------------
      */

      if (!title) {
        errors.title =
          "Maintenance request title is required.";
      } else if (
        title.length < 3 ||
        title.length > 255
      ) {
        errors.title =
          "Title must contain between 3 and 255 characters.";
      }

      /*
      |--------------------------------------------------------------------------
      | Description Validation
      |--------------------------------------------------------------------------
      */

      if (!description) {
        errors.description =
          "Please describe the maintenance problem.";
      } else if (description.length < 10) {
        errors.description =
          "Description must contain at least 10 characters.";
      }

      /*
      |--------------------------------------------------------------------------
      | Priority Validation
      |--------------------------------------------------------------------------
      */

      if (!VALID_PRIORITIES.includes(priority)) {
        errors.priority =
          "Please select a valid priority.";
      }

      /*
      |--------------------------------------------------------------------------
      | Emergency Validation
      |--------------------------------------------------------------------------
      */

      if (typeof values.is_emergency !== "boolean") {
        errors.is_emergency =
          "Emergency status must be true or false.";
      }

      /*
      |--------------------------------------------------------------------------
      | Estimated Cost Validation
      |--------------------------------------------------------------------------
      */

      if (
        estimatedCost !== "" &&
        estimatedCost !== null &&
        estimatedCost !== undefined
      ) {
        const numericCost = Number(estimatedCost);

        if (!Number.isFinite(numericCost)) {
          errors.estimated_cost =
            "Estimated cost must be a valid number.";
        } else if (numericCost < 0) {
          errors.estimated_cost =
            "Estimated cost cannot be negative.";
        }
      }

      /*
      |--------------------------------------------------------------------------
      | Additional Notes Validation
      |--------------------------------------------------------------------------
      */

      if (String(values.notes || "").length > 2000) {
        errors.notes =
          "Additional notes cannot exceed 2000 characters.";
      }

      setFieldErrors(errors);

      return Object.keys(errors).length === 0;
    },
    [properties, apartments, units]
  );

  /*
  |--------------------------------------------------------------------------
  | Build API Payload
  |--------------------------------------------------------------------------
  */

  const buildPayload = useCallback((values) => {
    return buildMaintenancePayload(values);
  }, []);

  /*
  |--------------------------------------------------------------------------
  | Submit Maintenance Request
  |--------------------------------------------------------------------------
  */

  const handleSubmit = async (eventOrValues) => {
    eventOrValues?.preventDefault?.();

    if (submissionStartedRef.current) {
      return;
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent Submission During Property Loading
    |--------------------------------------------------------------------------
    */

    if (propertiesLoading) {
      await Swal.fire({
        icon: "info",
        title: "Please Wait",
        text: "Properties are still loading. Please try again shortly.",
        confirmButtonColor: "#4f46e5",
      });

      return;
    }

    /*
    |--------------------------------------------------------------------------
    | Read Submitted Values
    |--------------------------------------------------------------------------
    */

    const isValuesObject =
      isObject(eventOrValues) &&
      !eventOrValues?.target &&
      typeof eventOrValues?.preventDefault !== "function";

    const submittedValues = isValuesObject
      ? eventOrValues
      : {};

    /*
    |--------------------------------------------------------------------------
    | Support Native Form Submission
    |--------------------------------------------------------------------------
    */

    const formElement = eventOrValues?.currentTarget;

    const formData = formElement
      ? Object.fromEntries(
        new FormData(formElement).entries()
      )
      : {};

    /*
    |--------------------------------------------------------------------------
    | Normalize Form Values
    |--------------------------------------------------------------------------
    */

    const values = {
      ...INITIAL_VALUES,
      ...formData,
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

    /*
    |--------------------------------------------------------------------------
    | Validate
    |--------------------------------------------------------------------------
    */

    if (!validate(normalizedValues)) {
      return;
    }

    try {
      submissionStartedRef.current = true;

      setSubmittingForm(true);
      setServerError("");
      setFieldErrors({});

      clearErrorRef.current?.();

      const payload = buildPayload(normalizedValues);

      /*
      |--------------------------------------------------------------------------
      | Development Debugging
      |--------------------------------------------------------------------------
      */

      if (import.meta.env.DEV) {
        console.group(
          "[CreateMaintenanceRequest] Create maintenance request"
        );

        console.log("Form values:", normalizedValues);
        console.log("API payload:", payload);

        console.groupEnd();
      }

      /*
      |--------------------------------------------------------------------------
      | API Request
      |--------------------------------------------------------------------------
      */

      const result =
        await createRequestRef.current(payload);

      /*
      |--------------------------------------------------------------------------
      | Extract Created Maintenance Request
      |--------------------------------------------------------------------------
      */

      const createdRequest =
        extractMaintenanceRequestData(result);

      /*
      |--------------------------------------------------------------------------
      | Determine Success
      |--------------------------------------------------------------------------
      */

      const requestSucceeded = isSuccessfulResponse(
        result,
        createdRequest
      );

      if (!requestSucceeded) {
        const message = extractErrorMessage(result);

        const errors = extractValidationErrors(result);

        setServerError(message);
        setFieldErrors(errors);

        if (import.meta.env.DEV) {
          console.error(
            "[CreateMaintenanceRequest] Creation failed:",
            result
          );
        }

        await Swal.fire({
          icon: "error",
          title: "Unable to Create Maintenance Request",
          text: message,
          confirmButtonText: "Close",
          confirmButtonColor: "#dc2626",
        });

        return;
      }

      /*
      |--------------------------------------------------------------------------
      | Success
      |--------------------------------------------------------------------------
      */

      const message =
        result?.data?.message ||
        result?.message ||
        `${createdRequest?.reference ||
        createdRequest?.title ||
        "Maintenance request"
        } created successfully.`;

      if (import.meta.env.DEV) {
        console.log(
          "[CreateMaintenanceRequest] Created request:",
          createdRequest
        );
      }

      await Swal.fire({
        icon: "success",
        title: "Maintenance Request Created",
        text: message,
        confirmButtonText: "View Requests",
        confirmButtonColor: "#4f46e5",
      });

      navigate(MAINTENANCE_INDEX_PATH, {
        replace: true,
      });
    } catch (err) {
      const message = extractErrorMessage(err);

      const errors = extractValidationErrors(err);

      setServerError(message);
      setFieldErrors(errors);

      if (import.meta.env.DEV) {
        console.error(
          "[CreateMaintenanceRequest] Create failed:",
          err
        );
      }

      await Swal.fire({
        icon: "error",
        title: "Unable to Create Maintenance Request",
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
    if (isCreating) {
      return;
    }

    navigate(MAINTENANCE_INDEX_PATH);
  }, [
    isCreating,
    navigate,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Retry Property Loading
  |--------------------------------------------------------------------------
  */

  const handleRetryProperties = useCallback(async () => {
    try {
      await getPropertiesRef.current({
        per_page: 1000,
      });
    } catch (err) {
      if (import.meta.env.DEV) {
        console.error(
          "[CreateMaintenanceRequest] Property retry failed:",
          err
        );
      }
    }
  }, []);

  /*
  |--------------------------------------------------------------------------
  | Dismiss Error
  |--------------------------------------------------------------------------
  */

  const handleRetry = useCallback(() => {
    setServerError("");
    setFieldErrors({});

    clearErrorRef.current?.();
  }, []);

  /*
  |--------------------------------------------------------------------------
  | Render
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0 space-y-6">

      {/* Maintenance Request Header */}

      <MaintenanceRequestHeader
        loading={isCreating}
      />

      {/* Creation Error */}

      {(serverError || error) && (
        <div className="rounded-2xl border border-red-200 bg-red-50 p-4 sm:p-5">
          <div className="flex gap-3">

            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600">
              <AlertCircle className="h-5 w-5" />
            </div>

            <div className="min-w-0 flex-1">

              <h2 className="text-sm font-semibold text-red-800">
                Unable to create maintenance request
              </h2>

              <p className="mt-1 text-sm leading-6 text-red-700">
                {serverError || extractErrorMessage(error)}
              </p>

              <button
                type="button"
                onClick={handleRetry}
                disabled={isCreating}
                className="mt-3 inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-60"
              >
                <RefreshCw className="h-3.5 w-3.5" />
                Dismiss Error
              </button>

            </div>
          </div>
        </div>
      )}

      {/* Property Loading Error */}

      {propertiesError && !propertiesLoading && (
        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5">
          <div className="flex items-start gap-3">

            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
              <AlertCircle className="h-5 w-5" />
            </div>

            <div className="min-w-0 flex-1">

              <h2 className="text-sm font-semibold text-amber-900">
                Unable to load properties
              </h2>

              <p className="mt-1 text-sm leading-6 text-amber-800">
                {extractErrorMessage(propertiesError)}
              </p>

              <button
                type="button"
                onClick={handleRetryProperties}
                disabled={isCreating || propertiesLoading}
                className="mt-3 inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-60"
              >
                <RefreshCw className="h-3.5 w-3.5" />
                Retry Loading Properties
              </button>

            </div>
          </div>
        </div>
      )}

      {/* Lookup Loading Notice */}

      {lookupLoading && (
        <div className="flex items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3">

          <RefreshCw className="h-4 w-4 animate-spin text-indigo-600" />

          <p className="text-sm font-medium text-indigo-700">
            Loading properties, apartments, units, tenants and categories...
          </p>

        </div>
      )}

      {/* Empty Property Notice */}

      {!propertiesLoading &&
        !propertiesError &&
        properties.length === 0 && (
          <div className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">

            <AlertCircle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />

            <div>
              <p className="text-sm font-semibold text-amber-900">
                No properties found
              </p>

              <p className="mt-1 text-sm text-amber-800">
                You need an available property before creating a maintenance request.
              </p>

              <button
                type="button"
                onClick={handleRetryProperties}
                disabled={isCreating}
                className="mt-2 inline-flex items-center gap-2 text-xs font-semibold text-amber-900 underline underline-offset-2 hover:text-amber-700 disabled:opacity-50"
              >
                <RefreshCw className="h-3.5 w-3.5" />
                Reload properties
              </button>
            </div>

          </div>
        )}

      {/* Maintenance Request Form */}

      <MaintenanceRequestForm
        mode="create"
        initialData={INITIAL_VALUES}
        properties={properties}
        apartments={apartments}
        units={units}
        tenants={tenants}
        categories={categories}
        submitting={isCreating}
        errors={{
          ...(fieldErrors || {}),
        }}
        onChange={handleChange}
        onSubmit={handleSubmit}
        onCancel={handleCancel}
      />

    </div>
  );
};

export default CreateMaintenanceRequest;
