<?php

namespace Database\Seeders;

use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (PermissionNames::ALL as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $rolePermissions = [
            RoleNames::SUPER_ADMIN => PermissionNames::ALL,

            RoleNames::DOCUMENTATION_EDITOR => [
                PermissionNames::MEDIA_REVIEW,
                PermissionNames::MEDIA_APPROVE,
                PermissionNames::MEDIA_REJECT,
                PermissionNames::MEDIA_PUBLISH,
            ],

            RoleNames::TEACHER => [
                PermissionNames::EVENTS_MANAGE_ASSIGNED,
                PermissionNames::ALBUMS_MANAGE_ASSIGNED,
                PermissionNames::MEDIA_UPLOAD,
                PermissionNames::MEDIA_VIEW_OWN_CONTRIBUTIONS,
                PermissionNames::LIVE_MANAGE,
            ],

            RoleNames::STUDENT => [
                PermissionNames::MEDIA_UPLOAD,
                PermissionNames::MEDIA_VIEW_OWN_CONTRIBUTIONS,
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $registrar->forgetCachedPermissions();
    }
}
