<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::create('print_jobs', function (Blueprint $collection): void {
            $collection->index(['status' => 1, 'created_at' => -1]);
            $collection->index(['material' => 1, 'status' => 1]);
            $collection->index(['priority' => 1, 'created_at' => -1]);
            $collection->index('due_at');
        });
    }

    public function down(): void
    {
        Schema::drop('print_jobs');
    }
};
