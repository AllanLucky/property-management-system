
import {
  useEffect,
  useMemo,
  useState,
} from "react";

import {
  AlertCircle,
  ArrowLeft,
  Building2,
  CalendarDays,
  ClipboardList,
  DollarSign,
  FileText,
  Flag,
  Loader2,
  MapPin,
  Save,
  Search,
  Siren,
  Tag,
  User,
  Wrench,
  X,
} from "lucide-react";

import { useNavigate } from "react-router-dom";
import Swal from "sweetalert2";

import maintenanceRequestService from "../../../services/maintenance-requests.service";

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

const MAINTENANCE_INDEX_PATH = "/super-admin/maintenance";

const INITIAL_FORM_DATA = {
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
};

const PRIORITY_OPTIONS = [
  {
    value: "low",
    label: "Low",
    description: "Minor maintenance issue.",
    color: "text-slate-600",
    bg: "bg-slate-100",
  },
  {
    value: "medium",
    label: "Medium",
    description: "Normal maintenance request.",
    color: "text-blue-700",
    bg: "bg-blue-50",
  },
  {
    value: "high",
    label: "High",
    description: "Requires prompt attention.",
    color: "text-orange-700",
    bg: "bg-orange-50",
  },
  {
    value: "urgent",
    label: "Urgent",
    description: "Requires immediate attention.",
    color: "text-red-700",
    bg: "bg-red-50",
  },
];

/*
|--------------------------------------------------------------------------
| General Helpers
|--------------------------------------------------------------------------
*/

const hasValue = (value) =>
  value !== null &&
  value !== undefined &&
  value !== "";

const normalizeErrorMessage = (error) => {
  if (typeof error === "string") {
    return error;
  }

  return (
    error?.response?.data?.message ||
    error?.data?.message ||
    error?.message ||
    error?.error ||
    "Something went wrong. Please try again."
  );
};

const getValidationErrors = (error) => {
  const errors =
    error?.response?.data?.errors ||
    error?.data?.errors ||
    error?.errors ||
    {};

  if (
    !errors ||
    typeof errors !== "object" ||
    Array.isArray(errors)
  ) {
    return {};
  }

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : messages,
    ])
  );
};

const normalizeFieldErrors = (errors = {}) => {
  if (
    !errors ||
    typeof errors !== "object" ||
    Array.isArray(errors)
  ) {
    return {};
  }

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : messages,
    ])
  );
};

const normalizeBoolean = (value) => (
  value === true ||
  value === 1 ||
  value === "1" ||
  value === "true"
);

const getUserName = (item) => {
  if (!item) return "";

  const user = item.user || item.tenant_user || {};

  return (
    item.full_name ||
    user.full_name ||
    [
      user.first_name,
      user.last_name,
    ].filter(Boolean).join(" ") ||
    [
      item.first_name,
      item.last_name,
    ].filter(Boolean).join(" ") ||
    item.email ||
    user.email ||
    (item.id ? `User #${item.id}` : "Unknown tenant")
  );
};

const getPropertyName = (property) => (
  property?.title ||
  property?.name ||
  `Property #${property?.id}`
);

const getUnitName = (unit) => (
  unit?.unit_number ||
  unit?.unit_name ||
  unit?.name ||
  `Unit #${unit?.id}`
);

const getApartmentName = (apartment) => (
  apartment?.name ||
  `Apartment #${apartment?.id}`
);

const getCategoryName = (category) => (
  category?.name ||
  category?.title ||
  `Category #${category?.id}`
);

const toDateTimeLocal = (value) => {
  if (!value) return "";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "";
  }

  const offset = date.getTimezoneOffset() * 60000;

  return new Date(date.getTime() - offset)
    .toISOString()
    .slice(0, 16);
};

/*
|--------------------------------------------------------------------------
| Record Helpers
|--------------------------------------------------------------------------
*/

const extractRecords = (response, resourceKeys = []) => {
  if (Array.isArray(response)) {
    return response;
  }

  if (!response || typeof response !== "object") {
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

    if (
      !current ||
      typeof current !== "object" ||
      Array.isArray(current) ||
      visited.has(current)
    ) {
      continue;
    }

    visited.add(current);

    for (const key of keys) {
      const candidate = current[key];

      if (Array.isArray(candidate)) {
        return candidate;
      }

      if (
        candidate &&
        typeof candidate === "object"
      ) {
        queue.push(candidate);
      }
    }
  }

  return [];
};

const mergeSelectedRecord = (
  records = [],
  selectedRecord = null
) => {
  const safeRecords = Array.isArray(records)
    ? records
    : [];

  if (
    !selectedRecord ||
    !hasValue(selectedRecord.id)
  ) {
    return safeRecords;
  }

  const exists = safeRecords.some(
    (item) =>
      String(item.id) === String(selectedRecord.id)
  );

  return exists
    ? safeRecords
    : [selectedRecord, ...safeRecords];
};

const normalizeInitialData = (data = {}) => ({
  ...INITIAL_FORM_DATA,

  property_id: String(
    data.property_id ?? data.property?.id ?? ""
  ),

  apartment_id: String(
    data.apartment_id ?? data.apartment?.id ?? ""
  ),

  unit_id: String(
    data.unit_id ?? data.unit?.id ?? ""
  ),

  tenant_id: String(
    data.tenant_id ?? data.tenant?.id ?? ""
  ),

  category_id: String(
    data.category_id ?? data.category?.id ?? ""
  ),

  title: data.title ?? "",

  description: data.description ?? "",

  priority: data.priority || "medium",

  is_emergency: normalizeBoolean(data.is_emergency),

  scheduled_at: toDateTimeLocal(data.scheduled_at),

  estimated_cost:
    data.estimated_cost === null ||
      data.estimated_cost === undefined
      ? ""
      : String(data.estimated_cost),
});

/*
|--------------------------------------------------------------------------
| API Response Helpers
|--------------------------------------------------------------------------
*/

const extractResponseMessage = (response, fallback) => (
  response?.data?.message ||
  response?.message ||
  fallback
);

const isSuccessfulResponse = (response) => {
  const body = response?.data ?? response;

  if (
    body?.status === false ||
    body?.success === false
  ) {
    return false;
  }

  if (
    body?.status === true ||
    body?.success === true
  ) {
    return true;
  }

  if (
    typeof body?.code === "number" &&
    body.code >= 200 &&
    body.code < 300
  ) {
    return true;
  }

  return true;
};

/*
|--------------------------------------------------------------------------
| Reusable Form Components
|--------------------------------------------------------------------------
*/

const FormField = ({
  label,
  name,
  icon: Icon,
  required = false,
  error,
  hint,
  children,
}) => (
  <div className="min-w-0">
    <label
      htmlFor={name}
      className="mb-1.5 flex items-center gap-1.5 text-sm font-semibold text-slate-700"
    >
      {Icon && (
        <Icon className="h-4 w-4 text-slate-400" />
      )}

      {label}

      {required && (
        <span className="text-red-500">*</span>
      )}
    </label>

    {children}

    {error ? (
      <p className="mt-1.5 flex items-center gap-1.5 text-xs text-red-600">
        <AlertCircle className="h-3.5 w-3.5 shrink-0" />
        {error}
      </p>
    ) : hint ? (
      <p className="mt-1.5 text-xs text-slate-400">
        {hint}
      </p>
    ) : null}
  </div>
);

const inputClassName = (error) =>
  `h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-2 ${error
    ? "border-red-300 focus:border-red-400 focus:ring-red-100"
    : "border-slate-200 focus:border-slate-400 focus:ring-slate-200"
  }`;

const textareaClassName = (error) =>
  `min-h-[120px] w-full resize-y rounded-xl border bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-2 ${error
    ? "border-red-300 focus:border-red-400 focus:ring-red-100"
    : "border-slate-200 focus:border-slate-400 focus:ring-slate-200"
  }`;

/*
|--------------------------------------------------------------------------
| Component
|--------------------------------------------------------------------------
*/

const MaintenanceRequestForm = ({
  mode = "create",

  initialData,
  initialValues,
  values,
  selectedRequest,

  errors: externalErrors = {},
  loading: externalLoading = false,
  submitting = false,

  onChange: externalOnChange,
  onSubmit: externalOnSubmit,
  onCancel,
  onSuccess,

  properties = [],
  apartments = [],
  units = [],
  tenants = [],
  categories = [],
}) => {
  const navigate = useNavigate();

  const isControlled = values !== undefined;

  /*
  |--------------------------------------------------------------------------
  | State
  |--------------------------------------------------------------------------
  */

  const [formData, setFormData] = useState(() =>
    normalizeInitialData(
      initialValues ||
      initialData ||
      selectedRequest ||
      INITIAL_FORM_DATA
    )
  );

  const [localErrors, setLocalErrors] = useState({});
  const [localLoading, setLocalLoading] = useState(false);

  const [searches, setSearches] = useState({
    property: "",
    apartment: "",
    unit: "",
    tenant: "",
    category: "",
  });

  /*
  |--------------------------------------------------------------------------
  | Current Values
  |--------------------------------------------------------------------------
  */

  const currentValues = useMemo(
    () => ({
      ...INITIAL_FORM_DATA,
      ...(isControlled ? values : formData),
    }),
    [isControlled, values, formData]
  );

  const errors = {
    ...normalizeFieldErrors(externalErrors),
    ...localErrors,
  };

  const loading =
    Boolean(localLoading) ||
    Boolean(externalLoading) ||
    Boolean(submitting);

  /*
  |--------------------------------------------------------------------------
  | Synchronize Initial Values
  |--------------------------------------------------------------------------
  */

  useEffect(() => {
    if (!isControlled) {
      setFormData(
        normalizeInitialData(
          initialValues ||
          initialData ||
          selectedRequest ||
          INITIAL_FORM_DATA
        )
      );
    }
  }, [
    initialData,
    initialValues,
    selectedRequest,
    isControlled,
  ]);

  /*
  |--------------------------------------------------------------------------
  | Merge Selected Relationships
  |--------------------------------------------------------------------------
  */

  const availableProperties = useMemo(
    () => mergeSelectedRecord(
      properties,
      selectedRequest?.property || initialData?.property
    ),
    [properties, selectedRequest, initialData]
  );

  const availableApartments = useMemo(
    () => mergeSelectedRecord(
      apartments,
      selectedRequest?.apartment || initialData?.apartment
    ),
    [apartments, selectedRequest, initialData]
  );

  const availableUnits = useMemo(
    () => mergeSelectedRecord(
      units,
      selectedRequest?.unit || initialData?.unit
    ),
    [units, selectedRequest, initialData]
  );

  const availableTenants = useMemo(
    () => mergeSelectedRecord(
      tenants,
      selectedRequest?.tenant || initialData?.tenant
    ),
    [tenants, selectedRequest, initialData]
  );

  const availableCategories = useMemo(
    () => mergeSelectedRecord(
      categories,
      selectedRequest?.category || initialData?.category
    ),
    [categories, selectedRequest, initialData]
  );

  /*
  |--------------------------------------------------------------------------
  | Filtered Options
  |--------------------------------------------------------------------------
  */

  const filteredProperties = useMemo(() => {
    const search = searches.property.toLowerCase().trim();

    return availableProperties.filter((item) =>
      getPropertyName(item).toLowerCase().includes(search)
    );
  }, [availableProperties, searches.property]);

  const filteredApartments = useMemo(() => {
    const search = searches.apartment.toLowerCase().trim();

    return availableApartments
      .filter((item) => {
        if (!currentValues.property_id) return true;

        const propertyId =
          item.property_id ?? item.property?.id;

        return (
          String(propertyId) ===
          String(currentValues.property_id)
        );
      })
      .filter((item) =>
        getApartmentName(item).toLowerCase().includes(search)
      );
  }, [
    availableApartments,
    currentValues.property_id,
    searches.apartment,
  ]);

  const filteredUnits = useMemo(() => {
    const search = searches.unit.toLowerCase().trim();

    return availableUnits
      .filter((item) => {
        if (currentValues.apartment_id) {
          const apartmentId =
            item.apartment_id ?? item.apartment?.id;

          return (
            String(apartmentId) ===
            String(currentValues.apartment_id)
          );
        }

        if (currentValues.property_id) {
          const propertyId =
            item.property_id ?? item.property?.id;

          return (
            String(propertyId) ===
            String(currentValues.property_id)
          );
        }

        return true;
      })
      .filter((item) =>
        getUnitName(item).toLowerCase().includes(search)
      );
  }, [
    availableUnits,
    currentValues.apartment_id,
    currentValues.property_id,
    searches.unit,
  ]);

  const filteredTenants = useMemo(() => {
    const search = searches.tenant.toLowerCase().trim();

    return availableTenants.filter((item) =>
      getUserName(item).toLowerCase().includes(search)
    );
  }, [availableTenants, searches.tenant]);

  const filteredCategories = useMemo(() => {
    const search = searches.category.toLowerCase().trim();

    return availableCategories.filter((item) =>
      getCategoryName(item).toLowerCase().includes(search)
    );
  }, [availableCategories, searches.category]);

  /*
  |--------------------------------------------------------------------------
  | Search Handler
  |--------------------------------------------------------------------------
  */

  const handleSearchChange = (name, value) => {
    setSearches((previous) => ({
      ...previous,
      [name]: value,
    }));
  };

  /*
  |--------------------------------------------------------------------------
  | Input Handler
  |--------------------------------------------------------------------------
  |
  | IMPORTANT FIX:
  | When the form is uncontrolled, always update local formData.
  | externalOnChange is only a notification to the parent.
  |
  */

  const updateValues = (updates) => {
    if (!isControlled) {
      setFormData((previous) => ({
        ...previous,
        ...updates,
      }));
    }

    if (typeof externalOnChange === "function") {
      Object.entries(updates).forEach(([name, value]) => {
        externalOnChange(name, value);
      });
    }

    setLocalErrors((previous) => {
      const next = { ...previous };

      Object.keys(updates).forEach((name) => {
        delete next[name];
      });

      return next;
    });
  };

  /*
  |--------------------------------------------------------------------------
  | Handle Input Changes
  |--------------------------------------------------------------------------
  */

  const handleChange = (event) => {
    const {
      name,
      value,
      type,
      checked,
    } = event.target;

    const nextValue =
      type === "checkbox" ? checked : value;

    const updates = {
      [name]: nextValue,
    };

    /*
    |--------------------------------------------------------------------------
    | Property Changed
    |--------------------------------------------------------------------------
    |
    | Reset dependent apartment and unit selections.
    |
    */

    if (name === "property_id") {
      updates.apartment_id = "";
      updates.unit_id = "";

      setSearches((previous) => ({
        ...previous,
        apartment: "",
        unit: "",
      }));
    }

    /*
    |--------------------------------------------------------------------------
    | Apartment Changed
    |--------------------------------------------------------------------------
    */

    if (name === "apartment_id") {
      updates.unit_id = "";

      setSearches((previous) => ({
        ...previous,
        unit: "",
      }));
    }

    updateValues(updates);
  };

  /*
  |--------------------------------------------------------------------------
  | Client Validation
  |--------------------------------------------------------------------------
  */

  const validateForm = (data = currentValues) => {
    const validationErrors = {};

    const title = String(data.title || "").trim();
    const description = String(data.description || "").trim();
    const priority = String(data.priority || "").trim();
    const estimatedCost = data.estimated_cost;

    if (!data.property_id) {
      validationErrors.property_id =
        "Please select a property.";
    } else if (
      !availableProperties.some(
        (item) =>
          String(item.id) === String(data.property_id)
      )
    ) {
      validationErrors.property_id =
        "Please select a valid property.";
    }

    if (
      data.apartment_id &&
      !availableApartments.some((item) => {
        const propertyId =
          item.property_id ?? item.property?.id;

        return (
          String(item.id) === String(data.apartment_id) &&
          String(propertyId) === String(data.property_id)
        );
      })
    ) {
      validationErrors.apartment_id =
        "Please select a valid apartment for this property.";
    }

    if (
      data.unit_id &&
      !availableUnits.some((item) => {
        if (String(item.id) !== String(data.unit_id)) {
          return false;
        }

        const apartmentId =
          item.apartment_id ?? item.apartment?.id;

        const propertyId =
          item.property_id ?? item.property?.id;

        if (
          data.apartment_id &&
          String(apartmentId) !== String(data.apartment_id)
        ) {
          return false;
        }

        return (
          !propertyId ||
          String(propertyId) === String(data.property_id)
        );
      })
    ) {
      validationErrors.unit_id =
        "Please select a valid unit for this location.";
    }

    if (
      data.tenant_id &&
      !availableTenants.some(
        (item) =>
          String(item.id) === String(data.tenant_id)
      )
    ) {
      validationErrors.tenant_id =
        "Please select a valid tenant.";
    }

    if (
      data.category_id &&
      !availableCategories.some(
        (item) =>
          String(item.id) === String(data.category_id)
      )
    ) {
      validationErrors.category_id =
        "Please select a valid maintenance category.";
    }

    if (title.length === 0) {
      validationErrors.title =
        "Maintenance request title is required.";
    } else if (title.length < 3 || title.length > 255) {
      validationErrors.title =
        "Title must contain between 3 and 255 characters.";
    }

    if (!description) {
      validationErrors.description =
        "Please describe the maintenance issue.";
    } else if (description.length < 10) {
      validationErrors.description =
        "Description must contain at least 10 characters.";
    }

    if (
      !PRIORITY_OPTIONS.some(
        (item) => item.value === priority
      )
    ) {
      validationErrors.priority =
        "Please select a valid priority.";
    }

    if (
      estimatedCost !== "" &&
      estimatedCost !== null &&
      estimatedCost !== undefined
    ) {
      const numericCost = Number(estimatedCost);

      if (
        !Number.isFinite(numericCost) ||
        numericCost < 0
      ) {
        validationErrors.estimated_cost =
          "Estimated cost must be a valid non-negative amount.";
      }
    }

    if (data.scheduled_at) {
      const scheduledDate = new Date(data.scheduled_at);

      if (Number.isNaN(scheduledDate.getTime())) {
        validationErrors.scheduled_at =
          "Please enter a valid scheduled date.";
      }
    }

    setLocalErrors(validationErrors);

    return Object.keys(validationErrors).length === 0;
  };

  /*
  |--------------------------------------------------------------------------
  | Prepare Payload
  |--------------------------------------------------------------------------
  */

  const preparePayload = (data = currentValues) => {
    let scheduledAt = null;

    if (data.scheduled_at) {
      const date = new Date(data.scheduled_at);

      if (Number.isNaN(date.getTime())) {
        throw new Error("Invalid scheduled date.");
      }

      scheduledAt = date.toISOString();
    }

    return {
      property_id: Number(data.property_id),

      apartment_id: data.apartment_id
        ? Number(data.apartment_id)
        : null,

      unit_id: data.unit_id
        ? Number(data.unit_id)
        : null,

      tenant_id: data.tenant_id
        ? Number(data.tenant_id)
        : null,

      category_id: data.category_id
        ? Number(data.category_id)
        : null,

      title: String(data.title || "").trim(),

      description: String(data.description || "").trim(),

      priority: data.priority || "medium",

      is_emergency: normalizeBoolean(data.is_emergency),

      scheduled_at: scheduledAt,

      estimated_cost:
        data.estimated_cost === "" ||
          data.estimated_cost === null ||
          data.estimated_cost === undefined
          ? null
          : Number(data.estimated_cost),
    };
  };

  /*
  |--------------------------------------------------------------------------
  | Submit
  |--------------------------------------------------------------------------
  */

  const handleSubmit = async (event) => {
    event.preventDefault();

    if (loading) return;

    if (!validateForm()) return;

    let payload;

    try {
      payload = preparePayload();
    } catch (error) {
      setLocalErrors({
        scheduled_at:
          error.message ||
          "Unable to process the selected date and time.",
      });

      return;
    }

    if (typeof externalOnSubmit === "function") {
      try {
        await externalOnSubmit(payload);
      } catch (error) {
        const validationErrors = getValidationErrors(error);

        if (Object.keys(validationErrors).length > 0) {
          setLocalErrors(validationErrors);
        }
      }

      return;
    }

    try {
      setLocalLoading(true);
      setLocalErrors({});

      const requestId =
        selectedRequest?.id ||
        initialData?.id ||
        initialValues?.id ||
        values?.id;

      if (mode === "edit" && !requestId) {
        throw new Error(
          "Maintenance request ID is missing."
        );
      }

      const response = mode === "edit"
        ? await maintenanceRequestService.updateMaintenanceRequest(
          requestId,
          payload
        )
        : await maintenanceRequestService.createMaintenanceRequest(
          payload
        );

      if (!isSuccessfulResponse(response)) {
        throw new Error(
          extractResponseMessage(
            response,
            "The maintenance request could not be saved."
          )
        );
      }

      const successMessage = extractResponseMessage(
        response,
        mode === "edit"
          ? "Maintenance request updated successfully."
          : "Maintenance request created successfully."
      );

      await Swal.fire({
        icon: "success",
        title: mode === "edit"
          ? "Request Updated"
          : "Request Created",
        text: successMessage,
        confirmButtonColor: "#0f172a",
      });

      if (typeof onSuccess === "function") {
        onSuccess(response);
      } else {
        navigate(MAINTENANCE_INDEX_PATH);
      }
    } catch (error) {
      const validationErrors = getValidationErrors(error);

      if (Object.keys(validationErrors).length > 0) {
        setLocalErrors(validationErrors);

        await Swal.fire({
          icon: "warning",
          title: "Validation Failed",
          text: normalizeErrorMessage(error),
          confirmButtonColor: "#0f172a",
        });

        return;
      }

      await Swal.fire({
        icon: "error",
        title: mode === "edit"
          ? "Unable to Update Request"
          : "Unable to Create Request",
        text: normalizeErrorMessage(error),
        confirmButtonColor: "#0f172a",
      });
    } finally {
      setLocalLoading(false);
    }
  };

  /*
  |--------------------------------------------------------------------------
  | Cancel
  |--------------------------------------------------------------------------
  */

  const handleCancel = () => {
    if (loading) return;

    if (typeof onCancel === "function") {
      onCancel();
      return;
    }

    navigate(MAINTENANCE_INDEX_PATH);
  };

  /*
  |--------------------------------------------------------------------------
  | Render
  |--------------------------------------------------------------------------
  */

  return (
    <div className="min-w-0 space-y-6">

      {/* FORM HEADER */}

      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-start gap-3">
          <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
            <Wrench className="h-6 w-6" />
          </div>

          <div>
            <h2 className="text-lg font-bold text-slate-900">
              Maintenance Request Information
            </h2>

            <p className="mt-1 text-sm text-slate-500">
              Provide the property, issue details and maintenance requirements.
            </p>
          </div>
        </div>

        <button
          type="button"
          onClick={handleCancel}
          disabled={loading}
          className="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50"
        >
          <ArrowLeft className="h-4 w-4" />
          Back to Maintenance
        </button>
      </div>

      <form onSubmit={handleSubmit} noValidate>
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

          {/* PROPERTY INFORMATION */}

          <div className="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 className="text-sm font-bold text-slate-900">
              Property and Tenant Information
            </h3>

            <p className="mt-1 text-xs text-slate-500">
              Select the property and location associated with this request.
            </p>
          </div>

          <div className="space-y-6 p-5 sm:p-6">

            <FormField
              label="Property"
              name="property_id"
              icon={Building2}
              required
              error={errors.property_id}
            >
              <div className="space-y-2">
                <div className="relative">
                  <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />

                  <input
                    value={searches.property}
                    onChange={(event) =>
                      handleSearchChange("property", event.target.value)
                    }
                    placeholder="Search properties..."
                    disabled={loading}
                    className={`${inputClassName(false)} pl-9`}
                  />
                </div>

                <select
                  id="property_id"
                  name="property_id"
                  value={currentValues.property_id || ""}
                  onChange={handleChange}
                  disabled={loading}
                  className={inputClassName(errors.property_id)}
                >
                  <option value="">Select property</option>

                  {filteredProperties.map((property) => (
                    <option
                      key={property.id}
                      value={String(property.id)}
                    >
                      {getPropertyName(property)}
                    </option>
                  ))}
                </select>

                {filteredProperties.length === 0 && (
                  <p className="text-xs text-amber-600">
                    No matching properties found.
                  </p>
                )}
              </div>
            </FormField>

            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">

              <FormField
                label="Apartment"
                name="apartment_id"
                icon={Building2}
                error={errors.apartment_id}
                hint="Optional. Select an apartment if applicable."
              >
                <select
                  id="apartment_id"
                  name="apartment_id"
                  value={currentValues.apartment_id || ""}
                  onChange={handleChange}
                  disabled={
                    loading ||
                    !currentValues.property_id
                  }
                  className={inputClassName(errors.apartment_id)}
                >
                  <option value="">Select apartment</option>

                  {filteredApartments.map((apartment) => (
                    <option
                      key={apartment.id}
                      value={String(apartment.id)}
                    >
                      {getApartmentName(apartment)}
                    </option>
                  ))}
                </select>
              </FormField>

              <FormField
                label="Unit"
                name="unit_id"
                icon={MapPin}
                error={errors.unit_id}
                hint="Optional. Select a specific unit."
              >
                <select
                  id="unit_id"
                  name="unit_id"
                  value={currentValues.unit_id || ""}
                  onChange={handleChange}
                  disabled={
                    loading ||
                    !currentValues.property_id
                  }
                  className={inputClassName(errors.unit_id)}
                >
                  <option value="">Select unit</option>

                  {filteredUnits.map((unit) => (
                    <option
                      key={unit.id}
                      value={String(unit.id)}
                    >
                      {getUnitName(unit)}
                    </option>
                  ))}
                </select>
              </FormField>
            </div>

            <FormField
              label="Tenant"
              name="tenant_id"
              icon={User}
              error={errors.tenant_id}
              hint="Optional. Associate this request with a tenant."
            >
              <div className="space-y-2">
                <div className="relative">
                  <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />

                  <input
                    value={searches.tenant}
                    onChange={(event) =>
                      handleSearchChange("tenant", event.target.value)
                    }
                    placeholder="Search tenants..."
                    disabled={loading}
                    className={`${inputClassName(false)} pl-9`}
                  />
                </div>

                <select
                  id="tenant_id"
                  name="tenant_id"
                  value={currentValues.tenant_id || ""}
                  onChange={handleChange}
                  disabled={loading}
                  className={inputClassName(errors.tenant_id)}
                >
                  <option value="">Select tenant</option>

                  {filteredTenants.map((tenant) => (
                    <option
                      key={tenant.id}
                      value={String(tenant.id)}
                    >
                      {getUserName(tenant)}
                    </option>
                  ))}
                </select>
              </div>
            </FormField>
          </div>

          {/* REQUEST DETAILS */}

          <div className="border-y border-slate-100 px-5 py-4 sm:px-6">
            <h3 className="text-sm font-bold text-slate-900">
              Maintenance Details
            </h3>

            <p className="mt-1 text-xs text-slate-500">
              Describe the issue and specify its category and priority.
            </p>
          </div>

          <div className="space-y-6 p-5 sm:p-6">

            <FormField
              label="Maintenance Category"
              name="category_id"
              icon={Tag}
              error={errors.category_id}
              hint="Optional. Select a category if applicable."
            >
              <div className="space-y-2">
                <div className="relative">
                  <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />

                  <input
                    value={searches.category}
                    onChange={(event) =>
                      handleSearchChange("category", event.target.value)
                    }
                    placeholder="Search categories..."
                    disabled={loading}
                    className={`${inputClassName(false)} pl-9`}
                  />
                </div>

                <select
                  id="category_id"
                  name="category_id"
                  value={currentValues.category_id || ""}
                  onChange={handleChange}
                  disabled={loading}
                  className={inputClassName(errors.category_id)}
                >
                  <option value="">Select category</option>

                  {filteredCategories.map((category) => (
                    <option
                      key={category.id}
                      value={String(category.id)}
                    >
                      {getCategoryName(category)}
                    </option>
                  ))}
                </select>
              </div>
            </FormField>

            <FormField
              label="Request Title"
              name="title"
              icon={FileText}
              required
              error={errors.title}
              hint="Write a short, clear title describing the maintenance issue."
            >
              <input
                id="title"
                name="title"
                type="text"
                value={currentValues.title || ""}
                onChange={handleChange}
                placeholder="e.g. Water leakage in bathroom"
                maxLength={255}
                disabled={loading}
                className={inputClassName(errors.title)}
              />
            </FormField>

            <FormField
              label="Issue Description"
              name="description"
              icon={ClipboardList}
              required
              error={errors.description}
              hint="Provide enough detail to help the maintenance team understand the issue."
            >
              <textarea
                id="description"
                name="description"
                value={currentValues.description || ""}
                onChange={handleChange}
                placeholder="Describe the maintenance issue, its location and any relevant details..."
                rows={5}
                disabled={loading}
                className={textareaClassName(errors.description)}
              />
            </FormField>

            {/* PRIORITY */}

            <FormField
              label="Maintenance Priority"
              name="priority"
              icon={Flag}
              required
              error={errors.priority}
              hint="Choose the level of attention this request requires."
            >
              <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {PRIORITY_OPTIONS.map((priority) => (
                  <label
                    key={priority.value}
                    className={`flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition ${currentValues.priority === priority.value
                      ? "border-slate-900 bg-slate-50 ring-1 ring-slate-900"
                      : "border-slate-200 hover:border-slate-300"
                      }`}
                  >
                    <input
                      type="radio"
                      name="priority"
                      value={priority.value}
                      checked={
                        currentValues.priority === priority.value
                      }
                      onChange={handleChange}
                      disabled={loading}
                      className="mt-1 accent-slate-900"
                    />

                    <div className="min-w-0">
                      <span
                        className={`inline-flex rounded-lg px-2.5 py-1 text-xs font-bold ${priority.bg} ${priority.color}`}
                      >
                        {priority.label}
                      </span>

                      <p className="mt-2 text-xs text-slate-500">
                        {priority.description}
                      </p>
                    </div>
                  </label>
                ))}
              </div>
            </FormField>

            {/* EMERGENCY */}

            <div className="rounded-xl border border-red-100 bg-red-50/50 p-4">
              <div className="flex items-center justify-between gap-4">
                <div className="flex items-start gap-3">
                  <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-red-600">
                    <Siren className="h-5 w-5" />
                  </div>

                  <div>
                    <p className="text-sm font-semibold text-slate-800">
                      Emergency Maintenance
                    </p>

                    <p className="mt-1 text-xs text-slate-500">
                      Mark this request if it requires immediate attention.
                    </p>
                  </div>
                </div>

                <label className="relative inline-flex cursor-pointer items-center">
                  <input
                    type="checkbox"
                    name="is_emergency"
                    checked={normalizeBoolean(currentValues.is_emergency)}
                    onChange={handleChange}
                    disabled={loading}
                    className="peer sr-only"
                  />

                  <div className="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-red-600 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-red-100 after:absolute after:left-[3px] after:top-[3px] after:h-[18px] after:w-[18px] after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5" />
                </label>
              </div>

              <div className="mt-3 flex items-center gap-2">
                <span
                  className={`h-2 w-2 rounded-full ${normalizeBoolean(currentValues.is_emergency)
                    ? "bg-red-500"
                    : "bg-slate-400"
                    }`}
                />

                <span className="text-xs font-semibold text-slate-600">
                  {normalizeBoolean(currentValues.is_emergency)
                    ? "Marked as emergency"
                    : "Normal maintenance request"}
                </span>
              </div>
            </div>
          </div>

          {/* SCHEDULING AND COST */}

          <div className="border-y border-slate-100 px-5 py-4 sm:px-6">
            <h3 className="text-sm font-bold text-slate-900">
              Scheduling and Estimated Cost
            </h3>

            <p className="mt-1 text-xs text-slate-500">
              Add an optional maintenance schedule and estimated budget.
            </p>
          </div>

          <div className="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">

            <FormField
              label="Scheduled Date and Time"
              name="scheduled_at"
              icon={CalendarDays}
              error={errors.scheduled_at}
              hint="Optional. You can schedule this request for later."
            >
              <input
                id="scheduled_at"
                name="scheduled_at"
                type="datetime-local"
                value={currentValues.scheduled_at || ""}
                onChange={handleChange}
                disabled={loading}
                className={inputClassName(errors.scheduled_at)}
              />
            </FormField>

            <FormField
              label="Estimated Cost (KES)"
              name="estimated_cost"
              icon={DollarSign}
              error={errors.estimated_cost}
              hint="Optional. Enter the estimated maintenance cost."
            >
              <input
                id="estimated_cost"
                name="estimated_cost"
                type="number"
                min="0"
                step="0.01"
                value={currentValues.estimated_cost ?? ""}
                onChange={handleChange}
                placeholder="e.g. 8500.00"
                disabled={loading}
                className={inputClassName(errors.estimated_cost)}
              />
            </FormField>
          </div>

          {/* FORM FOOTER */}

          <div className="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">

            <button
              type="button"
              onClick={handleCancel}
              disabled={loading}
              className="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
            >
              <X className="h-4 w-4" />
              Cancel
            </button>

            <button
              type="submit"
              disabled={loading}
              className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {loading ? (
                <>
                  <Loader2 className="h-4 w-4 animate-spin" />
                  {mode === "edit"
                    ? "Updating Request..."
                    : "Creating Request..."}
                </>
              ) : (
                <>
                  <Save className="h-4 w-4" />
                  {mode === "edit"
                    ? "Update Request"
                    : "Create Request"}
                </>
              )}
            </button>
          </div>
        </div>
      </form>
    </div>
  );
};

export default MaintenanceRequestForm;
