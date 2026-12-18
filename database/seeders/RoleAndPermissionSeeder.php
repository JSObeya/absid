<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'admin.access',
        'applications.view_all',
        'applications.issue_form',
        'applications.screen',
        'applications.endorse',
        'applications.record_council_decision',
        'applications.nominate_honorary',
        'applications.record_honorary_conferral',
        'members.view_all',
        'members.change_status',
        'directory.approve',
        'finance.view',
        'finance.verify_manual_payment',
        'finance.create_adjustment',
        'finance.manage_fee_schedules',
        'certificates.issue',
        'certificates.revoke',
        'certificates.approve_templates',
        'training.manage',
        'resources.manage',
        'resources.approve_safety',
        'partners.manage',
        'partners.approve_public',
        'welfare.view_cases',
        'welfare.review_approve',
        'welfare.authorize_disbursement',
        'cms.manage',
        'cms.publish',
        'reports.view',
        'audit_logs.view',
        'users.manage_roles',
        'settings.manage',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            'super_admin' => self::PERMISSIONS,
            'president' => [
                'admin.access', 'applications.view_all', 'applications.endorse',
                'applications.record_council_decision', 'applications.nominate_honorary',
                'applications.record_honorary_conferral', 'members.view_all', 'members.change_status',
                'finance.view', 'finance.manage_fee_schedules', 'certificates.revoke',
                'certificates.approve_templates', 'resources.approve_safety', 'partners.approve_public',
                'welfare.view_cases', 'welfare.review_approve', 'reports.view', 'audit_logs.view', 'settings.manage',
            ],
            'general_secretary' => [
                'admin.access', 'applications.view_all', 'applications.issue_form', 'applications.screen',
                'applications.endorse', 'applications.record_council_decision', 'applications.nominate_honorary',
                'applications.record_honorary_conferral', 'members.view_all', 'members.change_status',
                'directory.approve', 'finance.view', 'certificates.issue', 'certificates.revoke',
                'certificates.approve_templates', 'training.manage', 'resources.manage', 'resources.approve_safety',
                'partners.manage', 'partners.approve_public', 'welfare.view_cases', 'welfare.review_approve',
                'cms.manage', 'cms.publish', 'reports.view', 'audit_logs.view', 'settings.manage',
            ],
            'executive_council' => [
                'admin.access', 'applications.view_all', 'applications.endorse',
                'applications.nominate_honorary', 'members.view_all', 'reports.view',
            ],
            'membership_officer' => [
                'admin.access', 'applications.view_all', 'applications.issue_form', 'applications.screen',
                'members.view_all', 'directory.approve', 'certificates.issue', 'reports.view',
            ],
            'finance_officer' => [
                'admin.access', 'applications.view_all', 'members.view_all', 'finance.view',
                'finance.verify_manual_payment', 'finance.create_adjustment', 'finance.manage_fee_schedules',
                'welfare.authorize_disbursement', 'reports.view',
            ],
            'training_officer' => [
                'admin.access', 'members.view_all', 'training.manage', 'resources.manage',
                'resources.approve_safety', 'reports.view',
            ],
            'welfare_officer' => [
                'admin.access', 'members.view_all', 'welfare.view_cases', 'welfare.review_approve', 'reports.view',
            ],
            'public_relations_officer' => [
                'admin.access', 'directory.approve', 'resources.manage', 'partners.manage',
                'cms.manage', 'cms.publish', 'reports.view',
            ],
            'auditor' => [
                'admin.access', 'applications.view_all', 'members.view_all', 'finance.view',
                'welfare.view_cases', 'reports.view', 'audit_logs.view',
            ],
            'member' => [],
            'applicant' => [],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
