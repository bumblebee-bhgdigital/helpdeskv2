<?php

namespace Platform\Helpdesk\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\Uid\UuidV7;

/**
 * Kategorie-Katalog (Team-Master). Boards übernehmen daraus Kategorien als editierbare Kopie.
 * Siehe docs/adr/0003 und CONTEXT.md ("Kategorie-Katalog").
 */
class HelpdeskCategoryTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'team_id',
        'key',
        'name',
        'description',
        'keywords',
        'komplexitaet_default',
        'ki_geeignet_default',
        'default_content',
        'order',
    ];

    protected $casts = [
        'uuid' => 'string',
        'keywords' => 'array',
        'ki_geeignet_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            do {
                $uuid = UuidV7::generate();
            } while (self::where('uuid', $uuid)->exists());

            $model->uuid = $uuid;
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }
}
