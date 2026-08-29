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
        Schema::table('print_jobs', function (Blueprint $collection): void {
            $collection->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('print_jobs', function (Blueprint $collection): void {
            $collection->dropIndex('created_by_1');
        });
    }
};
