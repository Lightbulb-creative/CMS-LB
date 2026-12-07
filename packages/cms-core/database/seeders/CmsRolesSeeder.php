<?php

declare(strict_types=1);

namespace Cms\Core\Database\Seeders;

use Cms\Core\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CmsRolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'cms.publish',
            'cms.manage_menus',
            'cms.manage_settings',
            'cms.manage_redirects',
            'cms.manage_users',
            'cms.manage_alerts',
            'cms.view_audit_log',
            'cms.manage_accessibility_declaration',
            'cms.manage_submissions',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate(RoleName::SuperAdmin->value, 'web');
        $superAdmin->syncPermissions($permissions);

        $clientAdmin = Role::findOrCreate(RoleName::ClientAdmin->value, 'web');
        $clientAdmin->syncPermissions([
            'cms.publish',
            'cms.manage_menus',
            'cms.manage_settings',
            'cms.manage_redirects',
            'cms.manage_users',
            'cms.manage_alerts',
            'cms.view_audit_log',
            'cms.manage_accessibility_declaration',
            'cms.manage_submissions',
        ]);

        $editor = Role::findOrCreate(RoleName::Editor->value, 'web');
        $editor->syncPermissions([
            'cms.publish',
            'cms.manage_alerts',
        ]);

        $author = Role::findOrCreate(RoleName::Author->value, 'web');
        $author->syncPermissions([]);
    }
}
