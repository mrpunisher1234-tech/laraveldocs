<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = config('docs.admin_email');
        $password = config('docs.admin_password');

        if ($email && $password) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'مدیر',
                    'password' => Hash::make($password),
                ]
            );

            $this->command?->info('کاربر مدیریت آماده است: '.$email);
        } else {
            $this->command?->warn('برای ساخت کاربر مدیریت، DOCS_ADMIN_EMAIL و DOCS_ADMIN_PASSWORD را در فایل env تنظیم کنید.');
        }

        $this->call(DocsSeeder::class);
    }
}
