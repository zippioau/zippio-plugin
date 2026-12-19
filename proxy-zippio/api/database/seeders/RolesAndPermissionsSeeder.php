<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
  public function run(): void
  {
    $guards = ['api'];

    $permissions = [
      'user' => ['index', 'show', 'create', 'update', 'delete', 'restore'],
      'google_api_settings' => ['show', 'update'],
      'servicem8_settings' => ['show', 'update'],
      'smtp_settings' => ['show', 'update'],
      'proxy_alert_settings' => ['show', 'update'],
      'zia_settings' => ['show', 'update'],
      'zia_knowledge_packs' => ['show', 'create', 'update'],
    ];

    foreach ($guards as $guard) {
      $permissionNames = [];
      foreach ($permissions as $model => $actions) {
        foreach ($actions as $action) {
          $name = "{$model}.{$action}";
          $permissionNames[] = $name;
          Permission::firstOrCreate([
            'name' => $name,
            'guard_name' => $guard,
          ]);
        }
      }

      Permission::where('guard_name', $guard)
        ->whereNotIn('name', $permissionNames)
        ->get()
        ->each(fn (Permission $permission) => $permission->delete());

      $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => $guard]);
      $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => $guard]);
      $operator = Role::firstOrCreate(['name' => 'operator', 'guard_name' => $guard]);

      $allPermissions = Permission::where('guard_name', $guard)->get();
      $superadmin->syncPermissions($allPermissions);
      $admin->syncPermissions($allPermissions);

      $operatorPermissionNames = [
        'user.show',
      ];
      $operatorPermissions = Permission::where('guard_name', $guard)->whereIn('name', $operatorPermissionNames)->get();
      $operator->syncPermissions($operatorPermissions);
    }
  }
}
