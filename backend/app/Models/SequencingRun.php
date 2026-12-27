<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SequencingRun extends Model
{
    protected $fillable = [
        'sequencer',
        'method',
        'params',
        'instance_seed',
        'n_packages',
        'distance_mode',
        'assignment_artifact_sha256',
        'assignment_row_sha256',
        'metrics',
        'search',
        'tours_sha256',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'metrics' => 'array',
            'search' => 'array',
            'instance_seed' => 'integer',
            'n_packages' => 'integer',
        ];
    }
}
