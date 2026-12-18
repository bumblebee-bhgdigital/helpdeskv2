<?php

namespace Platform\Servicepoint\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Servicepoint-Ticket: gehört einem Team, liegt auf einem Board in einer Spalte (Slot).
 * Priorität, Story Points und Eskalationsstufe sind pflegbare Lookups (keine Enums).
 *
 * `contact_name` / `contact_email` halten den Absender fest – daraus ergibt sich später
 * der Kunde (eigenes SLA-Modul, Zuordnung per DimensionLink).
 */
class ServicepointTicket extends Model
{
    use SoftDeletes;

    protected $table = 'servicepoint_tickets';

    protected $fillable = [
        'uuid',
        'servicepoint_board_id',
        'servicepoint_board_slot_id',
        'servicepoint_ticket_priority_id',
        'servicepoint_ticket_story_point_id',
        'servicepoint_ticket_escalation_level_id',
        'user_id',
        'user_in_charge_id',
        'team_id',
        'title',
        'description',
        'contact_name',
        'contact_email',
        'due_date',
        'is_done',
        'done_at',
        'is_escalated',
        'dod',
        'order',
        'slot_order',
    ];

    protected $casts = [
        'due_date' => 'date',
        'done_at' => 'datetime',
        'is_done' => 'boolean',
        'is_escalated' => 'boolean',
        'dod' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $ticket) {
            $ticket->uuid ??= (string) Str::uuid7();

            if (! $ticket->user_id) {
                $ticket->user_id = Auth::id();
            }
            if (! $ticket->team_id) {
                $ticket->team_id = Auth::user()?->currentTeam?->id;
            }
        });
    }

    // ── Relationen ────────────────────────────────────────────

    public function board(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoard::class, 'servicepoint_board_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ServicepointBoardSlot::class, 'servicepoint_board_slot_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(ServicepointTicketPriority::class, 'servicepoint_ticket_priority_id');
    }

    public function storyPoint(): BelongsTo
    {
        return $this->belongsTo(ServicepointTicketStoryPoint::class, 'servicepoint_ticket_story_point_id');
    }

    public function escalationLevel(): BelongsTo
    {
        return $this->belongsTo(ServicepointTicketEscalationLevel::class, 'servicepoint_ticket_escalation_level_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'user_id');
    }

    public function userInCharge(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'user_in_charge_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class, 'team_id');
    }

    // ── Scopes ────────────────────────────────────────────────

    /** Tickets des aktuellen Teams des Users. */
    public function scopeForTeamOf(Builder $query, $user): Builder
    {
        return $query->where('team_id', $user?->currentTeam?->id);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_done', false);
    }

    // ── Darstellung / Komfort ────────────────────────────────

    /** Humanes Alter für die Karten („vor 3 Stunden"). */
    public function getAgeAttribute(): ?string
    {
        return $this->created_at?->diffForHumans();
    }

    /** Anzeigename des Bearbeiters (oder null). */
    public function getAssigneeNameAttribute(): ?string
    {
        $u = $this->userInCharge;

        return $u?->fullname ?? $u?->name ?? null;
    }

    /**
     * Fortschritt der Definition of Done.
     * @return array{completed:int,total:int,percentage:int}
     */
    public function getDodProgressAttribute(): array
    {
        $dod = $this->dod ?? [];
        $total = count($dod);

        if ($total === 0) {
            return ['completed' => 0, 'total' => 0, 'percentage' => 0];
        }

        $completed = collect($dod)->filter(fn ($item) => $item['checked'] ?? false)->count();

        return ['completed' => $completed, 'total' => $total, 'percentage' => (int) round($completed / $total * 100)];
    }

    /**
     * Kennzahlen aus einer Ticket-Sammlung (gleiche Schlüssel wie die frühere Demo),
     * für Dashboard, Board-Sidebar und „Meine Tickets". Erwartet geladene Relationen
     * `priority` und `storyPoint`.
     *
     * @param  Collection<int, self>  $tickets
     */
    public static function stats(Collection $tickets): array
    {
        $open = $tickets->where('is_done', false);
        $done = $tickets->where('is_done', true);
        $points = fn ($list) => $list->sum(fn (self $t) => $t->storyPoint?->points ?? 0);
        $today = now()->startOfDay();

        return [
            'total' => $tickets->count(),
            'open' => $open->count(),
            'done' => $done->count(),
            'escalated' => $open->where('is_escalated', true)->count(),
            'high' => $tickets->filter(fn (self $t) => $t->priority?->code === 'high')->count(),
            'late' => $open->filter(fn (self $t) => $t->due_date && $t->due_date->lt($today))->count(),
            'without_due' => $open->filter(fn (self $t) => ! $t->due_date)->count(),
            'sp_open' => $points($open),
            'sp_done' => $points($done),
            'sp_all' => $points($tickets),
        ];
    }
}
