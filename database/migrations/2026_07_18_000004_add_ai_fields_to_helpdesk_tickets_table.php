<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KI-Pipeline-Felder am Ticket. ai_stage ist der KI-Automatik-Zustand NEBEN dem binären
 * is_done-Status (siehe docs/adr/0001) — kein mehrstufiger Ticket-Status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->foreignId('helpdesk_category_id')->nullable()->after('helpdesk_board_id')
                ->constrained('helpdesk_categories')->nullOnDelete();
            $table->string('komplexitaet')->nullable();          // Einfach|Mittel|Komplex
            $table->boolean('ki_geeignet')->nullable();
            $table->string('ai_stage')->nullable();              // klassifiziert|beantwortet|wartet_auf_feedback|eskaliert|auto_geschlossen
            $table->longText('ai_draft_answer')->nullable();
            $table->json('ai_classification')->nullable();
            $table->json('ai_missing_info')->nullable();
            $table->timestamp('ai_analyzed_at')->nullable();
            $table->timestamp('last_customer_reply_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('helpdesk_category_id');
            $table->dropColumn([
                'komplexitaet', 'ki_geeignet', 'ai_stage', 'ai_draft_answer',
                'ai_classification', 'ai_missing_info', 'ai_analyzed_at', 'last_customer_reply_at',
            ]);
        });
    }
};
