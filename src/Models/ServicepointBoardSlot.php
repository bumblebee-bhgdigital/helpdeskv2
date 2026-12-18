<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Spalte eines Servicepoint-Boards.
 */
class ServicepointBoardSlot extends Model
{
    protected $table = 'servicepoint_board_slots';

    protected $fillable = [
        'servicepoint_board_id',
        'name',
        'order',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $slot) {
            $slot->uuid ??= (string) Str::uuid7();
        });
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoard::class, 'servicepoint_board_id');
    }
}
