<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvacuationRecord extends Model
{
    protected $fillable = [
        'barangay_id',
        'household_id',
        'disaster_event_id',
        'evacuation_center_id',
        'recorded_by',
        'updated_by',
        'household_head_present',
        'evacuated_at',
        'status',
        'representative_name',
        'representative_relationship',
        'emergency_contact',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'household_head_present' => 'boolean',
            'evacuated_at' => 'datetime',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function evacuationCenter(): BelongsTo
    {
        return $this->belongsTo(EvacuationCenter::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(
            EvacuationRecordMember::class,
            'evacuation_record_id'
        );
    }

    public function movements(): HasMany
    {
        return $this->hasMany(
            EvacuationRecordMovement::class,
            'evacuation_record_id'
        )->latest('movement_at');
    }

    public function presentMembers(): HasMany
    {
        return $this->hasMany(
            EvacuationRecordMember::class,
            'evacuation_record_id'
        )->where('is_present', true);
    }

    public function getPresentCountAttribute(): int
    {
        return $this->members()
            ->where('is_present', true)
            ->count();
    }

    public function getTotalHouseholdMembersAttribute(): int
    {
        return $this->members()->count();
    }
}