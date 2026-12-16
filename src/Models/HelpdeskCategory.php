<?php

namespace Platform\Helpdesk\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Symfony\Component\Uid\UuidV7;

/**
 * Board-Kategorie: Themengebiet innerhalb eines Boards, in das die KI ein Ticket einsortiert;
 * zugleich ordnende Achse der Wissensbank unterhalb des Boards. Siehe CONTEXT.md ("Kategorie").
 */
class HelpdeskCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'helpdesk_board_id',
        'team_id',
        'template_key',
        'name',
        'description',
        'keywords',
        'komplexitaet_default',
        'ki_geeignet',
        'auto_send',
        'web_search_enabled',
        'default_assignee_user_id',
        'order',
    ];

    protected $casts = [
        'uuid' => 'string',
        'keywords' => 'array',
        'ki_geeignet' => 'boolean',
        'auto_send' => 'boolean',
        'web_search_enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            do {
                $uuid = UuidV7::generate();
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;

            // team_id vom Board übernehmen
            if (! $model->team_id && $model->helpdesk_board_id) {
                $board = HelpdeskBoard::find($model->helpdesk_board_id);
                if ($board) {
                    $model->team_id = $board->team_id;
                }
            }
        });
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(HelpdeskBoard::class, 'helpdesk_board_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }

    public function defaultAssignee(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\User::class, 'default_assignee_user_id');
    }

    /**
     * Wissensvorlagen dieser Kategorie (kuratiert + aus Tickets gesammelt).
     */
    public function wissensvorlagen(): HasMany
    {
        return $this->hasMany(HelpdeskKnowledgeEntry::class, 'helpdesk_category_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(HelpdeskTicket::class, 'helpdesk_category_id');
    }
}
