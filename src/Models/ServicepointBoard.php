<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Servicepoint-Board: gehört einem Team, hat Spalten (Slots).
 */
class ServicepointBoard extends Model
{
    use SoftDeletes;

    protected $table = 'servicepoint_boards';

    protected $fillable = [
        'name',
        'description',
        'order',
        'user_id',
        'team_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $board) {
            $board->uuid ??= (string) Str::uuid7();
        });
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ServicepointBoardSlot::class, 'servicepoint_board_id')->orderBy('order')->orderBy('id');
    }

    /** Boards des aktuellen Teams des Users. */
    public function scopeForTeamOf(Builder $query, $user): Builder
    {
        return $query->where('team_id', $user?->currentTeam?->id);
    }

    public function belongsToTeamOf($user): bool
    {
        return $this->team_id !== null && $this->team_id === $user?->currentTeam?->id;
    }
}
