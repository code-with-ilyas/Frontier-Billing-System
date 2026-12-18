<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Create (or update) the admin account.
     *
     * Credentials come from the environment so no password is ever
     * committed to the repository:
     *
     *   ADMIN_NAME      (optional, default "Frontier System Admin")
     *   ADMIN_EMAIL     (optional, default "admin@example.com")
     *   ADMIN_PASSWORD  (optional; when unset, a random password is
     *                    generated and printed to the console once —
     *                    copy it somewhere safe, it is not stored
     *                    anywhere in plain text)
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD');
        $generated = false;

        if (! $password) {
            $password = Str::password(16);
            $generated = true;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Frontier System Admin'),
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($generated && $this->command) {
            $this->command->warn('ADMIN_PASSWORD is not set in .env — a random admin password was generated.');
            $this->command->info("Admin login: {$email}");
            $this->command->info("Admin password (shown once, save it now): {$password}");
        }
    }
}
