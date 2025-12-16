<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HashBenchmark extends Model
{
    protected $fillable = [
        'algorithm',
        'operation_type',
        'execution_time',
        'memory_used',
        'cpu_usage',
        'parameters',
    ];

    protected $casts = [
        'execution_time' => 'float',
        'memory_used' => 'integer',
        'cpu_usage' => 'integer',
        'parameters' => 'array',
    ];
}