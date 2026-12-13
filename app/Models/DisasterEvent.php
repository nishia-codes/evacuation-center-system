<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisasterEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'barangay_id',
        'created_by',
        'event_name',
        'event_type',
        'severity',
        'status',
        'description',
        'event_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function affectedAreas(): HasMany
    {
        return $this->hasMany(EventAffectedArea::class);
    }

    public function instructions(): HasMany
    {
        return $this->hasMany(EventInstruction::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(EventAnnouncement::class);
    }
}
