<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('admin.password');

        if (blank($password)) {
            $this->command?->warn('Set ADMIN_PASSWORD in .env to seed an administrator.');

            return;
        }

        Admin::firstOrCreate(
            ['email' => config('admin.email')],
            ['name' => 'Администратор', 'password' => $password],
        );
    }
}
