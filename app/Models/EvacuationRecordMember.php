<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationRecordMember extends Model
{
    protected $fillable = [
        'evacuation_record_id',
        'household_member_id',
        'member_name',
        'relationship',
        'vulnerability',
        'health_concern',
        'is_household_head',
        'is_present',
        'absence_reason',
        'arrived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_household_head' => 'boolean',
            'is_present' => 'boolean',
            'arrived_at' => 'datetime',
        ];
    }

    public function evacuationRecord(): BelongsTo
    {
        return $this->belongsTo(EvacuationRecord::class);
    }

    public function householdMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class);
    }
}
