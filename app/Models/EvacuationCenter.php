<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationCenter extends Model
{
    protected $table = 'evacuation_centers';

    protected $fillable = [
        'barangay_id',
        'center_name',
        'contact_person',
        'purok',
        'contact_number',
        'facility_type',
        'capacity',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    // Compatibility with existing pages using $center->name
    public function getNameAttribute(): ?string
    {
        return $this->center_name;
    }
}