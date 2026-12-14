<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $name = fake()->unique()->lexify('role_????????');

        return [
            'name' => $name,
            'label' => Str::title(str_replace('_', ' ', $name)),
            'description' => null,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'name' => RoleName::SuperAdmin->value,
            'label' => RoleName::SuperAdmin->label(),
        ]);
    }
}
