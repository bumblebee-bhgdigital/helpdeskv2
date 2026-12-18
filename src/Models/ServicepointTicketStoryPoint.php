<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pflegbare Story-Point-Stufe (team-bezogen) – ersetzt das alte PHP-Enum.
 * `points` ist der Zahlenwert für Summen und Statistik.
 */
class ServicepointTicketStoryPoint extends Model
{
    protected $table = 'servicepoint_ticket_story_points';

    protected $fillable = [
        'uuid',
        'team_id',
        'code',
        'label',
        'points',
        'sort_order',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'points' => 'integer',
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
