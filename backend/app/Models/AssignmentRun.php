<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentRun extends Model
{
    protected $fillable = [
        'strategy',
        'family',
        'params',
        'instance_seed',
        'n_packages',
        'distance_mode',
        'app_version',
        'metrics',
        'assignment',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'metrics' => 'array',
            'assignment' => 'array',
        ];
    }
}
