<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pflegbare Eskalationsstufe (team-bezogen) – ersetzt das alte PHP-Enum.
 * `color` ist ein nx-Token-Name; `threshold_percent` ist Platzhalter für die
 * spätere SLA-Logik (eigenes SLA-Modul) und wird jetzt noch nicht ausgewertet.
 */
class ServicepointTicketEscalationLevel extends Model
{
    protected $table = 'servicepoint_ticket_escalation_levels';

    protected $fillable = [
        'uuid',
        'team_id',
        'code',
        'label',
        'color',
        'threshold_percent',
        'sort_order',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'threshold_percent' => 'integer',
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
