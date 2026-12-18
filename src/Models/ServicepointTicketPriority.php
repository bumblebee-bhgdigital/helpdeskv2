<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pflegbare Ticket-Priorität (team-bezogen) – ersetzt das alte PHP-Enum.
 * `variant` ist die nx-Badge-Variante für die Darstellung.
 */
class ServicepointTicketPriority extends Model
{
    protected $table = 'servicepoint_ticket_priorities';

    protected $fillable = [
        'uuid',
        'team_id',
        'code',
        'label',
        'variant',
        'sort_order',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->uuid ??= (string) Str::uuid7();
        });
    }

    /** Lookups eines Teams inkl. globaler Vorlagen (team_id NULL). */
    public function scopeForTeam(Builder $query, $teamId): Builder
    {
        return $query->where(fn ($q) => $q->where('team_id', $teamId)->orWhereNull('team_id'));
    }
}
