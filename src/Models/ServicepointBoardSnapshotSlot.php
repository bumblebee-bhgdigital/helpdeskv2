<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicepointBoardSnapshotSlot extends Model
{
    protected $table = 'servicepoint_board_snapshot_slots';

    protected $fillable = [
        'snapshot_id',
        'slot_id',
        'slot_name',
        'slot_order',
        'open_tickets',
        'done_tickets',
        'total_tickets',
    ];

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoardSnapshot::class, 'snapshot_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoardSlot::class, 'slot_id');
    }
}
