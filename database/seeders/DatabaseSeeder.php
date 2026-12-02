<?php

namespace Database\Seeders;

use App\Enum\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * @api
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(RoleSeeder::class);
        $clientRole = Role::query()
            ->where('name', UserRole::CLIENT->value)
            ->firstOrFail();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role_id' => $clientRole->id,
        ]);

        $this->call([
            GenreSeeder::class,
            FilmSeeder::class,
            CommentSeeder::class,
        ]);
    }
}
