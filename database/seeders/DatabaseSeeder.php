<?php

namespace Database\Seeders;

use App\Models\PrintJob;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        PrintJob::factory()->count(8)->create();
    }
}
