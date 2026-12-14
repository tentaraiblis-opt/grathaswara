<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use App\Modules\Identity\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Super Admin', 'admin@perpustakaan.test', RoleName::SuperAdmin],
            ['Admin Konten', 'konten@perpustakaan.test', RoleName::ContentAdmin],
            ['Editor', 'editor@perpustakaan.test', RoleName::Editor],
            ['Moderator', 'moderator@perpustakaan.test', RoleName::Moderator],
            ['Analyst', 'analyst@perpustakaan.test', RoleName::Analyst],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ],
            );

            $roleModel = Role::query()->where('name', $role->value)->first();

            if ($roleModel) {
                $user->roles()->syncWithoutDetaching([$roleModel->id]);
            }
        }

        User::query()->firstOrCreate(
            ['email' => 'pembaca@perpustakaan.test'],
            [
                'name' => 'Pembaca Contoh',
                'password' => Hash::make('password'),
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
    }
}
