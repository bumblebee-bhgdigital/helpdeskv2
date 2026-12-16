<?php

namespace Platform\Servicepoint\Models;

use Platform\Core\Contracts\HasDisplayName;
use Platform\Core\Contracts\AgendaRenderable;
use Platform\Core\Traits\HasExtraFields;
use Platform\Core\Traits\TracksLastViewed;
use Platform\Organization\Contracts\HasChildContextRelations;
use Platform\Organization\Traits\HasOrganizationContexts;
use Platform\Organization\Traits\HasTimeEntries;
use Platform\ActivityLog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\Uid\UuidV7;
use Illuminate\Support\Facades\Log;

class ServicepointBoard extends Model implements HasDisplayName, AgendaRenderable, HasChildContextRelations
{
    protected $table = 'servicepoint_boards';

    use HasExtraFields, HasOrganizationContexts, HasTimeEntries, LogsActivity, TracksLastViewed, SoftDeletes;

    protected int $stalenessThresholdDays = 180;
    protected $fillable = [
        'uuid',
        'name',
        'description',
        'order',
        'user_id',
        'team_id',
    ];

    protected $casts = [
        'uuid' => 'string',
    ];

    protected static function booted(): void
    {
        Log::info('ServicepointBoard Model: booted() called!');
        
        static::creating(function (self $model) {
            
            do {
                $uuid = UuidV7::generate();
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;
        });
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ServicepointTicket::class, 'servicepoint_board_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ServicepointBoardSlot::class, 'servicepoint_board_id');
    }

    public function serviceHours(): HasMany
    {
        return $this->hasMany(ServicepointBoardServiceHours::class, 'servicepoint_board_id');
    }

    public function sla(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoardSla::class, 'servicepoint_board_sla_id');
    }



    public function user(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }

    public function errorSettings(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServicepointBoardErrorSettings::class, 'servicepoint_board_id');
    }

    public function errorOccurrences(): HasMany
    {
        return $this->hasMany(ServicepointErrorOccurrence::class, 'servicepoint_board_id');
    }

    /**
     * Gibt den anzeigbaren Namen des Boards zurück.
     *
     * @return string|null
     */
    public function getDisplayName(): ?string
    {
        return $this->name;
    }

    // ── AgendaRenderable ──────────────────────────────────────

    public function toAgendaItem(): array
    {
        return [
            'title' => $this->name,
            'description' => $this->description ? \Illuminate\Support\Str::limit($this->description, 120) : null,
            'icon' => '📋',
            'color' => null,
            'status' => null,
            'status_color' => null,
            'url' => route('servicepoint.boards.show', $this),
            'meta' => [],
        ];
    }

    // ── HasChildContextRelations ─────────────────────────────

    public static function childContextRelations(): array
    {
        return ['tickets', 'slots.tickets'];
    }
}
