<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DatabaseSeeder with demo credentials cannot run in production.');
        }

        // Default admin
        User::firstOrCreate(
            ['email' => 'ahmehany@gmail.com'],
            [
                'name' => 'Zeyad',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );

        // Default demo customer
        User::firstOrCreate(
            ['email' => 'ahmedelnagdy968@gmail.com'],
            [
                'name' => 'Ahmed El-Nagdy',
                'phone' => '+201285570507',
                'role' => 'cashier',
                'password' => Hash::make('password'),
            ]
        );

        // Seed products, boxes, box_items, coupons, reviews
        $this->call(ProductSeeder::class);
    }
}
