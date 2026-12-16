<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entfernt Wissensdatenbank, Kategorien und KI-Felder restlos.
 * Kategorien und KI-Felder existieren nur auf Installationen mit einem früheren v2-Stand,
 * daher wird jeder Schritt einzeln geprüft.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('helpdesk_tickets', 'helpdesk_category_id')) {
            Schema::table('helpdesk_tickets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('helpdesk_category_id');
            });
        }

        $columns = array_values(array_filter([
            'komplexitaet', 'ki_geeignet', 'ai_stage', 'ai_draft_answer', 'ai_classification',
            'ai_missing_info', 'ai_analyzed_at', 'ai_story_points', 'last_customer_reply_at',
        ], fn (string $column) => Schema::hasColumn('helpdesk_tickets', $column)));

        if ($columns !== []) {
            Schema::table('helpdesk_tickets', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }

        Schema::dropIfExists('helpdesk_knowledge_entries');
        Schema::dropIfExists('helpdesk_categories');
        Schema::dropIfExists('helpdesk_category_templates');
    }

    public function down(): void
    {
        // Bewusst leer: Die Funktionen wurden entfernt, gelöschte Daten sind nicht wiederherstellbar.
    }
};
