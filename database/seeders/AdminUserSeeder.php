<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('inbox.admin');

        if (empty($admin['email']) || empty($admin['password'])) {
            $this->command->warn('Pominięto: ustaw ADMIN_EMAIL i ADMIN_PASSWORD w .env.');

            return;
        }

        User::updateOrCreate(
            ['email' => $admin['email']],
            [
                'name' => $admin['name'],
                'password' => $admin['password'],      // rzutowanie 'hashed' zahashuje przy zapisie
                'backup_email' => $admin['backup_email'],
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ],
        );

        $this->command->info("Konto admina gotowe: {$admin['email']}");
    }
}
