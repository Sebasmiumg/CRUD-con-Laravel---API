<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PrintJob extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'print_jobs';

    protected $fillable = [
        'name',
        'description',
        'model_filename',
        'material',
        'color',
        'quantity',
        'priority',
        'status',
        'estimated_minutes',
        'due_at',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected $attributes = [
        'quantity' => 1,
        'priority' => 'normal',
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'estimated_minutes' => 'integer',
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
