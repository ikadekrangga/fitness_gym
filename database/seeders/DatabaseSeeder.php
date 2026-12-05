<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Seed Administrator / Gym Owner
        User::factory()->admin()->create([
            'name' => 'Admin Owner',
            'email' => 'admin@nrgym.com',
            'role' => 'admin',
            'phone' => '081234567890',
        ]);

        // Seed Staff / Cashier
        User::factory()->create([
            'name' => 'Staff Kasir',
            'email' => 'staff@nrgym.com',
            'role' => 'staff',
            'phone' => '081234567891',
        ]);

        // Seed Products & Product Categories
        $this->call([ProductSeeder::class, VoucherSeeder::class]);
    }
}
