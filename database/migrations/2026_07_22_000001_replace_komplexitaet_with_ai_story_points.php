<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ersetzt die grobe KI-Komplexität (Einfach|Mittel|Komplex) durch eine Aufwandsschätzung in
 * Story Points. ai_story_points hält den KI-Vorschlag ab Größe M (Sizing-Freigabe,
 * Human-in-the-Loop); XS/S übernimmt die KI direkt ins bestehende story_points. Siehe docs/adr/0005.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->string('ai_story_points')->nullable()->after('story_points'); // KI-Vorschlag (xs..xxl), offene Freigabe
        });

        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->dropColumn('komplexitaet');
        });
    }

    public function down(): void
    {
        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->string('komplexitaet')->nullable(); // Einfach|Mittel|Komplex
        });

        Schema::table('helpdesk_tickets', function (Blueprint $table) {
            $table->dropColumn('ai_story_points');
        });
    }
};
