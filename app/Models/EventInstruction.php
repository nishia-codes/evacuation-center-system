<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventInstruction extends Model
{
    use HasFactory;

    protected $fillable = [
        'disaster_event_id',
        'title',
        'priority',
        'details',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class, 'disaster_event_id');
    }
}
