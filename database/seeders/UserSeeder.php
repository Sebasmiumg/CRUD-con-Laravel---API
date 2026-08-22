<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@printflow.test')],
            [
                'name' => env('ADMIN_NAME', 'PrintFlow Admin'),
                'password' => env('ADMIN_PASSWORD', 'password'),
            ],
        );
    }
}
