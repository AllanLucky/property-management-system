<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class MaintenanceReportPolicy
{
    /**
     * Determine whether the user can view any maintenance reports.
     */
    public function viewAny(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.view-any',
        ]);
    }

    /**
     * Determine whether the user can view the maintenance overview.
     */
    public function viewOverview(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.overview',
        ]);
    }

    /**
     * Determine whether the user can view maintenance request reports.
     */
    public function viewRequests(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.requests',
        ]);
    }

    /**
     * Determine whether the user can view maintenance assignment reports.
     */
    public function viewAssignments(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.assignments',
        ]);
    }

    /**
     * Determine whether the user can view maintenance expense reports.
     */
    public function viewExpenses(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view-financial',
            'maintenance.reports.expenses',
        ]);
    }

    /**
     * Determine whether the user can view technician performance reports.
     */
    public function viewTechnicians(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.technicians',
        ]);
    }

    /**
     * Determine whether the user can view property maintenance reports.
     */
    public function viewProperties(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.properties',
        ]);
    }

    /**
     * Determine whether the user can view overdue maintenance reports.
     */
    public function viewOverdue(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.overdue',
        ]);
    }

    /**
     * Determine whether the user can view maintenance analytics.
     */
    public function viewAnalytics(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.analytics',
        ]);
    }

    /**
     * Determine whether the user can export maintenance reports.
     */
    public function export(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.export',
        ]);
    }

    /**
     * Determine whether the user can export financial reports.
     */
    public function exportFinancial(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.export-financial',
        ]);
    }

    /**
     * Determine whether the user can view emergency maintenance reports.
     */
    public function viewEmergencies(User $user): Response
    {
        return $this->hasAnyPermission($user, [
            'maintenance.reports.view',
            'maintenance.reports.emergencies',
        ]);
    }

    /**
     * Check whether the user has at least one of the supplied permissions.
     */
    private function hasAnyPermission(User $user, array $permissions): Response
    {
        if ($user->hasRole('super-admin')) {
            return Response::allow();
        }

        if ($user->hasAnyPermission($permissions)) {
            return Response::allow();
        }

        return Response::deny(
            'You do not have permission to access this maintenance report.'
        );
    }
}
