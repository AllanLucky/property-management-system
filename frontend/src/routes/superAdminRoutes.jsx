import { Navigate, Route } from "react-router-dom";

/*
|--------------------------------------------------------------------------
| GUARDS
|--------------------------------------------------------------------------
*/
import PermissionGuard from "../auth/guards/PermissionGuard";

/*
|--------------------------------------------------------------------------
| DASHBOARD
|--------------------------------------------------------------------------
*/
import Dashboard from "../modules/super-admin/dashboard/Dashboard";

/*
|--------------------------------------------------------------------------
| USERS
|--------------------------------------------------------------------------
*/
import UsersList from "../modules/super-admin/users/UsersList";
import CreateUser from "../modules/super-admin/users/CreateUser";
import EditUser from "../modules/super-admin/users/EditUser";

/*
|--------------------------------------------------------------------------
| ROLES
|--------------------------------------------------------------------------
*/
import RolesList from "../modules/super-admin/roles/RolesList";
import CreateRole from "../modules/super-admin/roles/CreateRole";
import EditRole from "../modules/super-admin/roles/EditRole";
import AssignPermissions from "../modules/super-admin/roles/AssignPermissions";

/*
|--------------------------------------------------------------------------
| PERMISSIONS
|--------------------------------------------------------------------------
*/
import PermissionsList from "../modules/super-admin/permissions/PermissionList";
import CreatePermission from "../modules/super-admin/permissions/CreatePermission";
import EditPermission from "../modules/super-admin/permissions/EditPermission";

/*
|--------------------------------------------------------------------------
| ROLE REQUESTS
|--------------------------------------------------------------------------
*/
import RoleRequestList from "../modules/super-admin/role-requests/RoleRequestsList";
import RoleRequestDetail from "../modules/super-admin/role-requests/RoleRequestDetail";

/*
|--------------------------------------------------------------------------
| USER ACTIVITY
|--------------------------------------------------------------------------
*/
import UserActivityList from "../modules/super-admin/activities/UserActivityList";
import UserActivityDetail from "../modules/super-admin/activities/UserActivityDetail";

/*
|--------------------------------------------------------------------------
| PROFILE
|--------------------------------------------------------------------------
*/
import ProfileUser from "../modules/super-admin/profile/ProfileUser";

/*
|--------------------------------------------------------------------------
| PROPERTY TYPES
|--------------------------------------------------------------------------
*/
import PropertyTypeList from "../modules/super-admin/propertyTypes/PropertyTypeList";
import PropertyTypeCreate from "../modules/super-admin/propertyTypes/PropertyTypeCreate";
import PropertyTypeEdit from "../modules/super-admin/propertyTypes/PropertyTypeEdit";
import PropertyTypeShow from "../modules/super-admin/propertyTypes/PropertyTypeShow";

/*
|--------------------------------------------------------------------------
| PROPERTY FEATURES
|--------------------------------------------------------------------------
*/
import PropertyFeatureList from "../modules/super-admin/propertyFeatures/PropertyFeatureList";
import PropertyFeatureCreate from "../modules/super-admin/propertyFeatures/PropertyFeatureCreate";
import PropertyFeatureEdit from "../modules/super-admin/propertyFeatures/PropertyFeatureEdit";
import PropertyFeatureShow from "../modules/super-admin/propertyFeatures/PropertyFeatureShow";

/*
|--------------------------------------------------------------------------
| PROPERTY CATEGORIES
|--------------------------------------------------------------------------
*/
import PropertyCategoryList from "../modules/super-admin/propertyCategories/PropertyCategoryList";
import PropertyCategoryCreate from "../modules/super-admin/propertyCategories/PropertyCategoryCreate";
import PropertyCategoryEdit from "../modules/super-admin/propertyCategories/PropertyCategoryEdit";
import PropertyCategoryShow from "../modules/super-admin/propertyCategories/PropertyCategoryShow";

/*
|--------------------------------------------------------------------------
| PROPERTIES
|--------------------------------------------------------------------------
*/
import PropertiesList from "../modules/super-admin/properties/PropertiesList";
import CreateProperty from "../modules/super-admin/properties/CreateProperty";
import EditProperty from "../modules/super-admin/properties/EditProperty";
import PropertyDetails from "../modules/super-admin/properties/PropertyDetails";

/*
|--------------------------------------------------------------------------
| PROPERTY FEATURE ASSIGNMENTS
|--------------------------------------------------------------------------
*/
import PropertyFeatureIndex from "../modules/super-admin/properties/PropertyFeatureIndex";

/*
|--------------------------------------------------------------------------
| PROPERTY AMENITY ASSIGNMENTS
|--------------------------------------------------------------------------
*/
import PropertyAmenityIndex from "../modules/super-admin/properties/PropertyAmenityIndex";

/*
|--------------------------------------------------------------------------
| PROPERTY AMENITIES
|--------------------------------------------------------------------------
*/
import AmenityList from "../modules/super-admin/Amenities/AmenityList";
import AmenityCreate from "../modules/super-admin/Amenities/AmenityCreate";
import AmenityEdit from "../modules/super-admin/Amenities/AmenityEdit";
import AmenityShow from "../modules/super-admin/Amenities/AmenityShow";

/*
|--------------------------------------------------------------------------
| PROPERTY REVIEWS
|--------------------------------------------------------------------------
*/
import PropertyReviewList from "../modules/super-admin/PropertyReview/PropertyReviewList";
import EditPropertyReview from "../modules/super-admin/PropertyReview/EditPropertyReview";
import PropertyReviewDetails from "../modules/super-admin/PropertyReview/PropertyReviewDetails";
import PropertyReviewAnalytic from "../modules/super-admin/PropertyReview/PropertyReviewAnalytics";
import PropertyReviewReports from "../modules/super-admin/PropertyReview/PropertyReviewReports";

/*
|--------------------------------------------------------------------------
| PROPERTY VISITS
|--------------------------------------------------------------------------
*/
import PropertyVisitList from "../modules/super-admin/propertyVisits/PropertyVistList";
import PropertyVisitCreate from "../modules/super-admin/propertyVisits/PropertyVisitCreate";
import PropertyVisitShow from "../modules/super-admin/propertyVisits/PropertyVisitShow";

/*
|--------------------------------------------------------------------------
| PROPERTY FAVORITES
|--------------------------------------------------------------------------
*/
import PropertyFavoriteList from "../modules/super-admin/propertyFavorite/PropertyFavoriteList";
import CreatePropertyFavorite from "../modules/super-admin/propertyFavorite/CreatePropertyFavorite";
import EditPropertyFavorite from "../modules/super-admin/propertyFavorite/EditPropertyFavorite";

/*
|--------------------------------------------------------------------------
| PROPERTY ANALYTICS
|--------------------------------------------------------------------------
*/
import {
  PropertyAnalyticsList,
} from "../modules/super-admin/property-analytics";

/*
|--------------------------------------------------------------------------
| APARTMENTS
|--------------------------------------------------------------------------
*/
import {
  ApartmentList,
  CreateApartment,
  DeleteApartmentModal,
  EditApartment,
  ViewApartment,
} from "../modules/super-admin/apartments";

/*
|--------------------------------------------------------------------------
| UNITS
|--------------------------------------------------------------------------
*/
import UnitList from "../modules/super-admin/units/UnitList";
import CreateUnit from "../modules/super-admin/units/CreateUnit";
import EditUnit from "../modules/super-admin/units/EditUnit";
import UnitDetails from "../modules/super-admin/units/UnitDetails";

/*
|--------------------------------------------------------------------------
| TENANTS
|--------------------------------------------------------------------------
*/
import {
  CreateTenant,
  EditTenant,
  TenantDetails,
  TenantList,
  TenantReports,
} from "../modules/super-admin/tenants";

/*
|--------------------------------------------------------------------------
| TENANCIES
|--------------------------------------------------------------------------
*/
import {
  AssignUnit,
  CreateTenancy,
  EditTenancy,
  TenancyDetails,
  TenancyList,
  TenancyStatistics,
} from "../modules/super-admin/tenancies";

/*
|--------------------------------------------------------------------------
| LEASES
|--------------------------------------------------------------------------
*/
import {
  CreateLease,
  EditLease,
  ExpiredLease,
  LeaseDetails,
  LeaseList,
} from "../modules/super-admin/leases";

/*
|--------------------------------------------------------------------------
| BOOKINGS
|--------------------------------------------------------------------------
*/
import {
  BookingCalendar,
  BookingDetails,
  BookingList,
  BookingReport,
  CancelledBookings,
  CreateBooking,
  EditBooking,
} from "../modules/super-admin/bookings";

/*
|--------------------------------------------------------------------------
| PLOT MANAGEMENT
|--------------------------------------------------------------------------
*/
import {
  AvailablePlots,
  CreatePlot,
  EditPlot,
  PlotDetails,
  PlotList,
  PlotReports,
  ReservedPlots,
} from "../modules/super-admin/plots";

/*
|--------------------------------------------------------------------------
| PLOT SALES MANAGEMENT
|--------------------------------------------------------------------------
*/
import {
  ApprovePlotSale,
  CancelPlotSale,
  CompletePlotSale,
  CreatePlotSale,
  EditPlotSale,
  OutstandingPlotSales,
  PlotSaleDetails,
  PlotSaleList,
  PlotSaleReports,
} from "../modules/super-admin/plotsales";

/*
|--------------------------------------------------------------------------
| PLOT PAYMENTS MANAGEMENT
|--------------------------------------------------------------------------
*/
import {
  PlotPaymentList,
  CreatePlotPayment,
  EditPlotPayment,
  PlotPaymentDetails,
  PlotPaymentReceipt,
  DeletePlotPayment,
} from "../modules/super-admin/plot-payments";
import CountryList from "../modules/super-admin/locations/countries/CountryList";
import { CountryDetails, CreateCountry, DeleteCountry, EditCountry } from "../modules/super-admin/locations/countries";
import { CreateRegion, EditRegion, RegionDetails, RegionList } from "../modules/super-admin/locations/regions";
import CountyDetails from "../modules/super-admin/locations/counties/CountyDetails";
import EditCounty from "../modules/super-admin/locations/counties/EditCounty";
import CreateCounty from "../modules/super-admin/locations/counties/CreateCounty";
import CountyList from "../modules/super-admin/locations/counties/CountyList";
import CityList from "../modules/super-admin/locations/cities/CityList";
import CreateCity from "../modules/super-admin/locations/cities/CreateCity";
import EditCity from "../modules/super-admin/locations/cities/EditCity";
import CityDetails from "../modules/super-admin/locations/cities/CityDetails";
import AreaList from "../modules/super-admin/locations/areas/AreaList";
import CreateArea from "../modules/super-admin/locations/areas/CreateArea";
import EditArea from "../modules/super-admin/locations/areas/EditArea";
import AreaDetails from "../modules/super-admin/locations/areas/AreaDetails";
import { CreateMaintenanceRequest, EditMaintenanceRequest, MaintenanceRequestDetails, MaintenanceRequestList } from "../modules/super-admin/maintenance-requests";

/*
|--------------------------------------------------------------------------
| SUPER ADMIN ROUTES
|--------------------------------------------------------------------------
*/
const SuperAdminRoutes = () => {
  return (
    <>
      {/* ==================================================================
          DEFAULT
      ================================================================== */}

      <Route
        index
        element={
          <Navigate
            to="dashboard"
            replace
          />
        }
      />

      {/* ==================================================================
          DASHBOARD
      ================================================================== */}

      <Route
        path="dashboard"
        element={
          <PermissionGuard permission="system.manage">
            <Dashboard />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          USERS
      ================================================================== */}

      <Route
        path="users"
        element={
          <PermissionGuard permission="users.view">
            <UsersList />
          </PermissionGuard>
        }
      />

      <Route
        path="users/create"
        element={
          <PermissionGuard permission="users.create">
            <CreateUser />
          </PermissionGuard>
        }
      />

      <Route
        path="users/:id/edit"
        element={
          <PermissionGuard permission="users.edit">
            <EditUser />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROFILE
      ================================================================== */}

      <Route
        path="profile"
        element={
          <PermissionGuard permission="profile.view">
            <ProfileUser />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          ROLES
      ================================================================== */}

      <Route
        path="roles"
        element={
          <PermissionGuard permission="roles.view">
            <RolesList />
          </PermissionGuard>
        }
      />

      <Route
        path="roles/create"
        element={
          <PermissionGuard permission="roles.create">
            <CreateRole />
          </PermissionGuard>
        }
      />

      <Route
        path="roles/edit/:id"
        element={
          <PermissionGuard permission="roles.edit">
            <EditRole />
          </PermissionGuard>
        }
      />

      <Route
        path="roles/:id/permissions"
        element={
          <PermissionGuard permission="roles.assign">
            <AssignPermissions />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          ROLE REQUESTS
      ================================================================== */}

      <Route
        path="role-requests"
        element={
          <PermissionGuard permission="roles.view">
            <RoleRequestList />
          </PermissionGuard>
        }
      />

      <Route
        path="role-requests/:id"
        element={
          <PermissionGuard permission="roles.manage">
            <RoleRequestDetail />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          USER ACTIVITY
      ================================================================== */}

      <Route
        path="activities"
        element={
          <PermissionGuard permission="system.manage">
            <UserActivityList />
          </PermissionGuard>
        }
      />

      <Route
        path="activities/:id"
        element={
          <PermissionGuard permission="system.manage">
            <UserActivityDetail />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PERMISSIONS
      ================================================================== */}

      <Route
        path="permissions"
        element={
          <PermissionGuard permission="permissions.view">
            <PermissionsList />
          </PermissionGuard>
        }
      />

      <Route
        path="permissions/create"
        element={
          <PermissionGuard permission="permissions.create">
            <CreatePermission />
          </PermissionGuard>
        }
      />

      <Route
        path="permissions/edit/:id"
        element={
          <PermissionGuard permission="permissions.edit">
            <EditPermission />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY TYPES
      ================================================================== */}

      <Route
        path="property-types"
        element={
          <PermissionGuard permission="property_types.view">
            <PropertyTypeList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-types/create"
        element={
          <PermissionGuard permission="property_types.create">
            <PropertyTypeCreate />
          </PermissionGuard>
        }
      />

      <Route
        path="property-types/edit/:id"
        element={
          <PermissionGuard permission="property_types.edit">
            <PropertyTypeEdit />
          </PermissionGuard>
        }
      />

      <Route
        path="property-types/:id"
        element={
          <PermissionGuard permission="property_types.view">
            <PropertyTypeShow />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY FEATURES
      ================================================================== */}

      <Route
        path="property-features"
        element={
          <PermissionGuard permission="property_features.view">
            <PropertyFeatureList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-features/create"
        element={
          <PermissionGuard permission="property_features.create">
            <PropertyFeatureCreate />
          </PermissionGuard>
        }
      />

      <Route
        path="property-features/edit/:id"
        element={
          <PermissionGuard permission="property_features.edit">
            <PropertyFeatureEdit />
          </PermissionGuard>
        }
      />

      <Route
        path="property-features/:id"
        element={
          <PermissionGuard permission="property_features.view">
            <PropertyFeatureShow />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY CATEGORIES
      ================================================================== */}

      <Route
        path="property-categories"
        element={
          <PermissionGuard permission="property_categories.view">
            <PropertyCategoryList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-categories/create"
        element={
          <PermissionGuard permission="property_categories.create">
            <PropertyCategoryCreate />
          </PermissionGuard>
        }
      />

      <Route
        path="property-categories/edit/:id"
        element={
          <PermissionGuard permission="property_categories.edit">
            <PropertyCategoryEdit />
          </PermissionGuard>
        }
      />

      <Route
        path="property-categories/:id"
        element={
          <PermissionGuard permission="property_categories.view">
            <PropertyCategoryShow />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTIES
      ================================================================== */}

      <Route
        path="properties"
        element={
          <PermissionGuard permission="properties.view">
            <PropertiesList />
          </PermissionGuard>
        }
      />

      <Route
        path="properties/create"
        element={
          <PermissionGuard permission="properties.create">
            <CreateProperty />
          </PermissionGuard>
        }
      />

      <Route
        path="properties/edit/:id"
        element={
          <PermissionGuard permission="properties.edit">
            <EditProperty />
          </PermissionGuard>
        }
      />

      <Route
        path="properties/:id"
        element={
          <PermissionGuard permission="properties.view">
            <PropertyDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY FEATURE ASSIGNMENTS
      ================================================================== */}

      <Route
        path="property-feature-assignments"
        element={
          <PermissionGuard permission="property_features.view">
            <PropertyFeatureIndex />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY AMENITY ASSIGNMENTS
      ================================================================== */}

      <Route
        path="property-amenity-assignments"
        element={
          <PermissionGuard permission="property-amenity.view">
            <PropertyAmenityIndex />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY AMENITIES
      ================================================================== */}

      <Route
        path="property-amenities"
        element={
          <PermissionGuard permission="property_amenities.view">
            <AmenityList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-amenities/create"
        element={
          <PermissionGuard permission="property_amenities.create">
            <AmenityCreate />
          </PermissionGuard>
        }
      />

      <Route
        path="property-amenities/edit/:id"
        element={
          <PermissionGuard permission="property_amenities.edit">
            <AmenityEdit />
          </PermissionGuard>
        }
      />

      <Route
        path="property-amenities/:id"
        element={
          <PermissionGuard permission="property_amenities.view">
            <AmenityShow />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY REVIEWS
      ================================================================== */}

      <Route
        path="property-reviews"
        element={
          <PermissionGuard permission="property-reviews.view">
            <PropertyReviewList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-reviews/analytics"
        element={
          <PermissionGuard permission="property-reviews.view">
            <PropertyReviewAnalytic />
          </PermissionGuard>
        }
      />

      <Route
        path="property-reviews/reports"
        element={
          <PermissionGuard permission="property-reviews.view">
            <PropertyReviewReports />
          </PermissionGuard>
        }
      />

      <Route
        path="property-reviews/:id"
        element={
          <PermissionGuard permission="property-reviews.view">
            <PropertyReviewDetails />
          </PermissionGuard>
        }
      />

      <Route
        path="property-reviews/edit/:id"
        element={
          <PermissionGuard permission="property-reviews.update">
            <EditPropertyReview />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY VISITS
      ================================================================== */}

      <Route
        path="property-visits"
        element={
          <PermissionGuard permission="property-visits.view">
            <PropertyVisitList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-visits/create"
        element={
          <PermissionGuard permission="property-visits.create">
            <PropertyVisitCreate />
          </PermissionGuard>
        }
      />

      <Route
        path="property-visits/:id"
        element={
          <PermissionGuard permission="property-visits.view">
            <PropertyVisitShow />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY FAVORITES
      ================================================================== */}

      <Route
        path="property-favorites"
        element={
          <PermissionGuard permission="property-favorites.view">
            <PropertyFavoriteList />
          </PermissionGuard>
        }
      />

      <Route
        path="property-favorites/create"
        element={
          <PermissionGuard permission="property-favorites.create">
            <CreatePropertyFavorite />
          </PermissionGuard>
        }
      />

      <Route
        path="property-favorites/edit/:id"
        element={
          <PermissionGuard permission="property-favorites.update">
            <EditPropertyFavorite />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PROPERTY ANALYTICS
      ================================================================== */}

      <Route
        path="property-analytics"
        element={
          <PermissionGuard permission="property-analytics.view">
            <PropertyAnalyticsList />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          APARTMENTS
      ================================================================== */}

      <Route
        path="apartments"
        element={
          <PermissionGuard permission="apartments.view">
            <ApartmentList />
          </PermissionGuard>
        }
      />

      <Route
        path="apartments/create"
        element={
          <PermissionGuard permission="apartments.create">
            <CreateApartment />
          </PermissionGuard>
        }
      />

      <Route
        path="apartments/:id/edit"
        element={
          <PermissionGuard permission="apartments.update">
            <EditApartment />
          </PermissionGuard>
        }
      />

      <Route
        path="apartments/:id/delete"
        element={
          <PermissionGuard permission="apartments.delete">
            <DeleteApartmentModal />
          </PermissionGuard>
        }
      />

      <Route
        path="apartments/:id"
        element={
          <PermissionGuard permission="apartments.view">
            <ViewApartment />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          UNITS
      ================================================================== */}

      <Route
        path="units"
        element={
          <PermissionGuard permission="units.view">
            <UnitList />
          </PermissionGuard>
        }
      />

      <Route
        path="units/create"
        element={
          <PermissionGuard permission="units.create">
            <CreateUnit />
          </PermissionGuard>
        }
      />

      <Route
        path="units/:id/edit"
        element={
          <PermissionGuard permission="units.edit">
            <EditUnit />
          </PermissionGuard>
        }
      />

      <Route
        path="units/:id"
        element={
          <PermissionGuard permission="units.view">
            <UnitDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          TENANTS
      ================================================================== */}

      <Route
        path="tenants"
        element={
          <PermissionGuard permission="tenants.view">
            <TenantList />
          </PermissionGuard>
        }
      />

      <Route
        path="tenants/create"
        element={
          <PermissionGuard permission="tenants.create">
            <CreateTenant />
          </PermissionGuard>
        }
      />

      <Route
        path="tenants/:id/edit"
        element={
          <PermissionGuard permission="tenants.edit">
            <EditTenant />
          </PermissionGuard>
        }
      />

      <Route
        path="tenants/reports"
        element={
          <PermissionGuard permission="tenants.view">
            <TenantReports />
          </PermissionGuard>
        }
      />

      <Route
        path="tenants/:id"
        element={
          <PermissionGuard permission="tenants.view">
            <TenantDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          TENANCIES
      ================================================================== */}

      <Route
        path="tenancies"
        element={
          <PermissionGuard permission="tenancies.view">
            <TenancyList />
          </PermissionGuard>
        }
      />

      <Route
        path="tenancies/create"
        element={
          <PermissionGuard permission="tenancies.create">
            <CreateTenancy />
          </PermissionGuard>
        }
      />

      <Route
        path="tenancies/statistics"
        element={
          <PermissionGuard permission="tenancies.view">
            <TenancyStatistics />
          </PermissionGuard>
        }
      />

      <Route
        path="tenancies/:id/edit"
        element={
          <PermissionGuard permission="tenancies.edit">
            <EditTenancy />
          </PermissionGuard>
        }
      />

      <Route
        path="tenancies/:id/assign-unit"
        element={
          <PermissionGuard permission="tenancies.update">
            <AssignUnit />
          </PermissionGuard>
        }
      />

      <Route
        path="tenancies/:id"
        element={
          <PermissionGuard permission="tenancies.view">
            <TenancyDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          LEASES
      ================================================================== */}

      <Route
        path="leases"
        element={
          <PermissionGuard permission="leases.view">
            <LeaseList />
          </PermissionGuard>
        }
      />

      <Route
        path="leases/create"
        element={
          <PermissionGuard permission="leases.create">
            <CreateLease />
          </PermissionGuard>
        }
      />

      <Route
        path="leases/expired"
        element={
          <PermissionGuard permission="leases.view">
            <ExpiredLease />
          </PermissionGuard>
        }
      />

      <Route
        path="leases/:id/edit"
        element={
          <PermissionGuard permission="leases.edit">
            <EditLease />
          </PermissionGuard>
        }
      />

      <Route
        path="leases/:id"
        element={
          <PermissionGuard permission="leases.view">
            <LeaseDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          BOOKINGS
      ================================================================== */}

      <Route
        path="bookings"
        element={
          <PermissionGuard permission="bookings.view">
            <BookingList />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/create"
        element={
          <PermissionGuard permission="bookings.create">
            <CreateBooking />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/cancelled"
        element={
          <PermissionGuard permission="bookings.view">
            <CancelledBookings />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/calendar"
        element={
          <PermissionGuard permission="bookings.view">
            <BookingCalendar />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/reports"
        element={
          <PermissionGuard permission="bookings.view">
            <BookingReport />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/:id/edit"
        element={
          <PermissionGuard permission="bookings.edit">
            <EditBooking />
          </PermissionGuard>
        }
      />

      <Route
        path="bookings/:id"
        element={
          <PermissionGuard permission="bookings.view">
            <BookingDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PLOT MANAGEMENT
      ================================================================== */}

      <Route
        path="plots"
        element={
          <PermissionGuard permission="plots.view">
            <PlotList />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/create"
        element={
          <PermissionGuard permission="plots.create">
            <CreatePlot />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/available"
        element={
          <PermissionGuard permission="plots.view">
            <AvailablePlots />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/reserved"
        element={
          <PermissionGuard permission="plots.view">
            <ReservedPlots />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/reports"
        element={
          <PermissionGuard permission="plots.view">
            <PlotReports />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/:id/edit"
        element={
          <PermissionGuard permission="plots.update">
            <EditPlot />
          </PermissionGuard>
        }
      />

      <Route
        path="plots/:id"
        element={
          <PermissionGuard permission="plots.view">
            <PlotDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PLOT SALES MANAGEMENT
      ================================================================== */}

      <Route
        path="plot-sales"
        element={
          <PermissionGuard permission="plot-sales.view">
            <PlotSaleList />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/create"
        element={
          <PermissionGuard permission="plot-sales.create">
            <CreatePlotSale />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/outstanding"
        element={
          <PermissionGuard permission="plot-sales.view">
            <OutstandingPlotSales />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/reports"
        element={
          <PermissionGuard permission="plot-sales.view">
            <PlotSaleReports />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/:id/approve"
        element={
          <PermissionGuard permission="plot-sales.approve">
            <ApprovePlotSale />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/:id/cancel"
        element={
          <PermissionGuard permission="plot-sales.cancel">
            <CancelPlotSale />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/:id/complete"
        element={
          <PermissionGuard permission="plot-sales.complete">
            <CompletePlotSale />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/:id/edit"
        element={
          <PermissionGuard permission="plot-sales.update">
            <EditPlotSale />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-sales/:id"
        element={
          <PermissionGuard permission="plot-sales.view">
            <PlotSaleDetails />
          </PermissionGuard>
        }
      />

      {/* ==================================================================
          PLOT PAYMENTS MANAGEMENT
      ================================================================== */}

      <Route
        path="plot-payments"
        element={
          <PermissionGuard permission="plot-payments.view">
            <PlotPaymentList />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-payments/create"
        element={
          <PermissionGuard permission="plot-payments.create">
            <CreatePlotPayment />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-payments/:id/receipt"
        element={
          <PermissionGuard permission="plot-payments.view">
            <PlotPaymentReceipt />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-payments/:id/delete"
        element={
          <PermissionGuard permission="plot-payments.delete">
            <DeletePlotPayment />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-payments/:id/edit"
        element={
          <PermissionGuard permission="plot-payments.update">
            <EditPlotPayment />
          </PermissionGuard>
        }
      />

      <Route
        path="plot-payments/:id"
        element={
          <PermissionGuard permission="plot-payments.view">
            <PlotPaymentDetails />
          </PermissionGuard>
        }
      />
      {/* ==================================================================
       LOCATION MANAGEMENT
       ================================================================== 
       */}

      <Route
        path="countries"
        element={
          <PermissionGuard permission="countries.view">
            <CountryList />
          </PermissionGuard>
        }
      />

      <Route
        path="countries/create"
        element={
          <PermissionGuard permission="countries.create">
            <CreateCountry />
          </PermissionGuard>
        }
      />

      <Route
        path="countries/:id/edit"
        element={
          <PermissionGuard permission="countries.update">
            <EditCountry />
          </PermissionGuard>
        }
      />

      <Route
        path="countries/:id"
        element={
          <PermissionGuard permission="countries.view">
            <CountryDetails />
          </PermissionGuard>
        }
      />
      <Route
        path="countries/:id/delete"
        element={
          <PermissionGuard permission="countries.delete">
            <DeleteCountry />
          </PermissionGuard>
        }
      />

      {/* ------------------------------------------------------------------
    REGIONS
     ------------------------------------------------------------------ */}

      <Route
        path="regions"
        element={
          <PermissionGuard permission="regions.view">
            <RegionList />
          </PermissionGuard>
        }
      />

      <Route
        path="regions/create"
        element={
          <PermissionGuard permission="regions.create">
            <CreateRegion />
          </PermissionGuard>
        }
      />

      <Route
        path="regions/:id/edit"
        element={
          <PermissionGuard permission="regions.update">
            <EditRegion />
          </PermissionGuard>
        }
      />

      <Route
        path="regions/:id"
        element={
          <PermissionGuard permission="regions.view">
            <RegionDetails />
          </PermissionGuard>
        }
      />

      {/* ------------------------------------------------------------------
      COUNTIES
      ------------------------------------------------------------------ */}

      <Route
        path="counties"
        element={
          <PermissionGuard permission="counties.view">
            <CountyList />
          </PermissionGuard>
        }
      />

      <Route
        path="counties/create"
        element={
          <PermissionGuard permission="counties.create">
            <CreateCounty />
          </PermissionGuard>
        }
      />

      <Route
        path="counties/:id/edit"
        element={
          <PermissionGuard permission="counties.update">
            <EditCounty />
          </PermissionGuard>
        }
      />

      <Route
        path="counties/:id"
        element={
          <PermissionGuard permission="counties.view">
            <CountyDetails />
          </PermissionGuard>
        }
      />

      {/* ------------------------------------------------------------------
    CITIES
     ------------------------------------------------------------------ */}

      <Route
        path="cities"
        element={
          <PermissionGuard permission="cities.view">
            <CityList />
          </PermissionGuard>
        }
      />

      <Route
        path="cities/create"
        element={
          <PermissionGuard permission="cities.create">
            <CreateCity />
          </PermissionGuard>
        }
      />

      <Route
        path="cities/:id/edit"
        element={
          <PermissionGuard permission="cities.update">
            <EditCity />
          </PermissionGuard>
        }
      />

      <Route
        path="cities/:id"
        element={
          <PermissionGuard permission="cities.view">
            <CityDetails />
          </PermissionGuard>
        }
      />

      {/* ------------------------------------------------------------------
       AREAS
      ------------------------------------------------------------------ */}

      <Route
        path="areas"
        element={
          <PermissionGuard permission="areas.view">
            <AreaList />
          </PermissionGuard>
        }
      />

      <Route
        path="areas/create"
        element={
          <PermissionGuard permission="areas.create">
            <CreateArea />
          </PermissionGuard>
        }
      />

      <Route
        path="areas/:id/edit"
        element={
          <PermissionGuard permission="areas.update">
            <EditArea />
          </PermissionGuard>
        }
      />

      <Route
        path="areas/:id"
        element={
          <PermissionGuard permission="areas.view">
            <AreaDetails />
          </PermissionGuard>
        }
      />


      {/* ------------------------------------------------------------------
        MAINTENANCE REQUESTS
      ------------------------------------------------------------------ */}

      <Route
        path="maintenance"
        element={
          <PermissionGuard permission="maintenance-requests.view">
            <MaintenanceRequestList />
          </PermissionGuard>
        }
      />

      <Route
        path="maintenance/create"
        element={
          <PermissionGuard permission="maintenance-requests.create">
            <CreateMaintenanceRequest />
          </PermissionGuard>
        }
      />

      <Route
        path="maintenance/:id/edit"
        element={
          <PermissionGuard permission="maintenance-requests.update">
            <EditMaintenanceRequest />
          </PermissionGuard>
        }
      />

      <Route
        path="maintenance/:id"
        element={
          <PermissionGuard permission="maintenance-requests.view">
            <MaintenanceRequestDetails />
          </PermissionGuard>
        }
      />
    </>
  );
};

export default SuperAdminRoutes;