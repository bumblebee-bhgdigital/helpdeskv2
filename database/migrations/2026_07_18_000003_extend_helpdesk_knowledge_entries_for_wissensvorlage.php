<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * helpdesk_knowledge_entries -> reiche "Wissensvorlage".
 * Nur additive Spalten (kein change()) — helpdesk_board_id bleibt Pflicht und wird aus der
 * Kategorie abgeleitet. is_published/is_ai_generated statt Status-Strings (Grilling-Entscheidung 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('helpdesk_knowledge_entries', function (Blueprint $table) {
            $table->foreignId('helpdesk_category_id')->nullable()->after('helpdesk_board_id')
                ->constrained('helpdesk_categories')->nullOnDelete();
            $table->json('symptoms')->nullable()->after('problem');
            $table->json('solution_steps')->nullable()->after('solution');
            $table->longText('content')->nullable()->after('solution_steps');
            $table->boolean('is_published')->default(true)->after('content');
            $table->boolean('is_ai_generated')->default(false)->after('is_published');
            $table->json('ai_meta')->nullable()->after('is_ai_generated');

            $table->index(['team_id', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::table('helpdesk_knowledge_entries', function (Blueprint $table) {
            $table->dropIndex(['team_id', 'is_published']);
            $table->dropConstrainedForeignId('helpdesk_category_id');
            $table->dropColumn(['symptoms', 'solution_steps', 'content', 'is_published', 'is_ai_generated', 'ai_meta']);
        });
    }
};
