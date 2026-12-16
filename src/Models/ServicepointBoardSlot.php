<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\Uid\UuidV7;
use Illuminate\Support\Facades\Log;

class ServicepointBoardSlot extends Model
{
    protected $table = 'servicepoint_board_slots';

    protected $fillable = [
        'uuid',
        'servicepoint_board_id',
        'name',
        'description',
        'order',
    ];

    protected $casts = [
        'uuid' => 'string',
    ];

    protected static function booted(): void
    {
        Log::info('ServicepointBoardSlot Model: booted() called!');
        
        static::creating(function (self $model) {
            
            do {
                $uuid = UuidV7::generate();
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;
        });
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ServicepointTicket::class, 'servicepoint_board_slot_id');
    }

    public function servicepointBoard(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoard::class, 'servicepoint_board_id');
    }
}
