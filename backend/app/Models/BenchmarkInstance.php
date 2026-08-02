<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BenchmarkInstance extends Model
{
    protected $fillable = [
        'seed',
        'n_packages',
        'distribution',
        'domain',
        'is_calibration',
        'deliveries',
        'depot',
    ];

    protected function casts(): array
    {
        return [
            'seed' => 'integer',
            'n_packages' => 'integer',
            'is_calibration' => 'boolean',
            'deliveries' => 'array',
            'depot' => 'array',
        ];
    }
}
