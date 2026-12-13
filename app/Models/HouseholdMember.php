<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HouseholdMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'household_id',
        'name',
        'birthdate',
        'sex',
        'relationship',
        'contact_number',
        'emergency_contact_name',
        'vulnerability',
        'health_concern',
        'is_household_head',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'is_household_head' => 'boolean',
    ];

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birthdate ? $this->birthdate->age : null;
    }
}