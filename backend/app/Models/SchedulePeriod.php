<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchedulePeriod extends Model
{
    protected $guarded = ['id', 'default_guard'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'priority' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function branchHours(): HasMany
    {
        return $this->hasMany(BranchHour::class);
    }

    public function barberSchedules(): HasMany
    {
        return $this->hasMany(BarberSchedule::class);
    }
}
