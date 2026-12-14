<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Support\PermissionRegistry;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [];

        foreach (PermissionRegistry::ALL as $name => [$label, $group]) {
            $permissions[$name] = Permission::query()->updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'group' => $group],
            );
        }

        foreach (PermissionRegistry::ROLES as $roleName => $grants) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleName],
                ['label' => RoleName::from($roleName)->label()],
            );

            $names = $grants === ['*'] ? array_keys($permissions) : $grants;

            $role->permissions()->sync(
                collect($names)->map(fn (string $name) => $permissions[$name]->id)->all()
            );
        }
    }
}
