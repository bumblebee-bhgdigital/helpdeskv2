<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_ticket_escalation_levels')) {
            return;
        }

        // Pflegbare Eskalationsstufen (statt hartem Enum). threshold_percent ist Platzhalter
        // für die spätere SLA-Logik (eigenes SLA-Modul) und bleibt vorerst ungenutzt.
        Schema::create('servicepoint_ticket_escalation_levels', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('code');
            $table->string('label');
            $table->string('color')->default('faint'); // nx-Token-Name (danger/warning/success/faint)
            $table->unsignedInteger('threshold_percent')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique('uuid', 'sp_ticket_esc_levels_uuid_unique');
            $table->unique(['team_id', 'code'], 'sp_ticket_esc_levels_team_code_unique');
            $table->index(['team_id', 'sort_order'], 'sp_ticket_esc_levels_team_sort_idx');

            $table->foreign('team_id', 'sp_ticket_esc_levels_team_fk')->references('id')->on('teams')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_ticket_escalation_levels');
    }
};
