<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategorie-Katalog (Team-Master) — siehe docs/adr/0003.
 * Team-weite Bibliothek der Standard-Kategorien samt kuratierter Wissensvorlagen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_category_templates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('key');
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('keywords')->nullable();
            $table->string('komplexitaet_default')->nullable(); // Einfach|Mittel|Komplex
            $table->boolean('ki_geeignet_default')->default(false);
            $table->longText('default_content')->nullable(); // kuratierte Wissensvorlage (Markdown)
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['team_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_category_templates');
    }
};
