<?php

namespace Database\Seeders;

use App\Enum\UserRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * @api
 */
class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (UserRole::cases() as $role) {
            Role::firstOrCreate([
                'name' => $role->value,
            ]);
        }
    }
}
