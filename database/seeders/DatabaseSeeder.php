<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Only the admin account is seeded (credentials from .env — see
     * AdminUserSeeder). No demo/test accounts are created, so a fresh
     * install never ships with a known-password login.
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);
    }
}
