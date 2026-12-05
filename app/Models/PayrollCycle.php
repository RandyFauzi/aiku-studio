<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollCycle extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'closed_at' => 'immutable_datetime',
            'payroll_snapshot' => 'array',
            'investor_snapshot' => 'array',
        ];
    }
}
