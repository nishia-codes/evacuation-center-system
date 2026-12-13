<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAffectedArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'disaster_event_id',
        'area_name',
        'status',
        'location',
        'notes',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class, 'disaster_event_id');
    }
}
