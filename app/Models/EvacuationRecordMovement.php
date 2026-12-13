<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationRecordMovement extends Model
{
    protected $fillable = [
        'evacuation_record_id',
        'performed_by',
        'from_center_id',
        'to_center_id',
        'movement_type',
        'previous_status',
        'new_status',
        'movement_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'movement_at' => 'datetime',
        ];
    }

    public function evacuationRecord(): BelongsTo
    {
        return $this->belongsTo(EvacuationRecord::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function fromCenter(): BelongsTo
    {
        return $this->belongsTo(
            EvacuationCenter::class,
            'from_center_id'
        );
    }

    public function toCenter(): BelongsTo
    {
        return $this->belongsTo(
            EvacuationCenter::class,
            'to_center_id'
        );
    }
}