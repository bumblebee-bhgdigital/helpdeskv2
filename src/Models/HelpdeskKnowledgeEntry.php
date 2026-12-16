<?php

namespace Platform\Helpdesk\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\Uid\UuidV7;

class HelpdeskKnowledgeEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'helpdesk_board_id',
        'helpdesk_category_id',
        'team_id',
        'title',
        'problem',
        'symptoms',
        'solution',
        'solution_steps',
        'content',
        'tags',
        'is_published',
        'is_ai_generated',
        'ai_meta',
        'source_ticket_id',
    ];

    protected $casts = [
        'uuid' => 'string',
        'tags' => 'array',
        'symptoms' => 'array',
        'solution_steps' => 'array',
        'ai_meta' => 'array',
        'is_published' => 'boolean',
        'is_ai_generated' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            do {
                $uuid = UuidV7::generate();
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;

            // Board + team_id aus der Kategorie ableiten, falls nicht gesetzt
            if (! $model->helpdesk_board_id && $model->helpdesk_category_id) {
                $category = HelpdeskCategory::find($model->helpdesk_category_id);
                if ($category) {
                    $model->helpdesk_board_id = $category->helpdesk_board_id;
                    if (! $model->team_id) {
                        $model->team_id = $category->team_id;
                    }
                }
            }

            // team_id vom Board übernehmen
            if (! $model->team_id && $model->helpdesk_board_id) {
                $board = HelpdeskBoard::find($model->helpdesk_board_id);
                if ($board) {
                    $model->team_id = $board->team_id;
                }
            }
        });
    }

    /**
     * Veröffentlichte Wissensvorlagen — nur diese gelten als belastbares Wissen (KI-Retrieval/Suche).
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Entwürfe — ungeprüft, zählen NICHT als Wissen.
     */
    public function scopeDrafts($query)
    {
        return $query->where('is_published', false);
    }

    public function helpdeskBoard(): BelongsTo
    {
        return $this->belongsTo(HelpdeskBoard::class, 'helpdesk_board_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HelpdeskCategory::class, 'helpdesk_category_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }

    public function sourceTicket(): BelongsTo
    {
        return $this->belongsTo(HelpdeskTicket::class, 'source_ticket_id');
    }
}
