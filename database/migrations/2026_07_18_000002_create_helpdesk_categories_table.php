<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Board-Kategorie (pro Board) — siehe docs/adr/0003.
 * Gezielt aus dem Katalog übernommene oder eigens angelegte Kategorie eines Boards.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_categories', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('helpdesk_board_id')->constrained('helpdesk_boards')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('template_key')->nullable(); // Herkunft aus dem Katalog
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('keywords')->nullable();
            $table->string('komplexitaet_default')->nullable();
            $table->boolean('ki_geeignet')->default(false);
            $table->boolean('auto_send')->default(false);         // ADR 0002: Vollautomatik pro Kategorie
            $table->boolean('web_search_enabled')->default(true); // Research-Fallback Stufe 3
            $table->unsignedBigInteger('default_assignee_user_id')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'helpdesk_board_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_categories');
    }
};
