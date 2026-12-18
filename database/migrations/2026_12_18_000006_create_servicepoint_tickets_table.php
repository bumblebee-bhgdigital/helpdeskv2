<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_tickets')) {
            return;
        }

        Schema::create('servicepoint_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');

            // Verortung auf dem Board
            $table->unsignedBigInteger('servicepoint_board_id')->nullable();
            $table->unsignedBigInteger('servicepoint_board_slot_id')->nullable();

            // Pflegbare Lookups (statt harter Enums)
            $table->unsignedBigInteger('servicepoint_ticket_priority_id')->nullable();
            $table->unsignedBigInteger('servicepoint_ticket_story_point_id')->nullable();
            $table->unsignedBigInteger('servicepoint_ticket_escalation_level_id')->nullable();

            // Menschen
            $table->unsignedBigInteger('user_id')->nullable();            // Ersteller
            $table->unsignedBigInteger('user_in_charge_id')->nullable();  // Bearbeiter
            $table->unsignedBigInteger('team_id')->nullable();

            // Inhalt
            $table->string('title');
            $table->text('description')->nullable();

            // Absender (Haken fürs spätere Kunden-/SLA-Modul; Kunde ergibt sich aus dem Absender)
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();

            // Zustand
            $table->date('due_date')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->boolean('is_escalated')->default(false);
            $table->json('dod')->nullable();

            // Reihenfolge
            $table->unsignedInteger('order')->default(0);
            $table->unsignedInteger('slot_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique('uuid', 'sp_tickets_uuid_unique');
            $table->index(['team_id', 'is_done'], 'sp_tickets_team_done_idx');
            $table->index(['servicepoint_board_id', 'servicepoint_board_slot_id'], 'sp_tickets_board_slot_idx');
            $table->index('user_in_charge_id', 'sp_tickets_charge_idx');

            $table->foreign('servicepoint_board_id', 'sp_tickets_board_fk')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
            $table->foreign('servicepoint_board_slot_id', 'sp_tickets_slot_fk')->references('id')->on('servicepoint_board_slots')->nullOnDelete();
            $table->foreign('servicepoint_ticket_priority_id', 'sp_tickets_priority_fk')->references('id')->on('servicepoint_ticket_priorities')->nullOnDelete();
            $table->foreign('servicepoint_ticket_story_point_id', 'sp_tickets_story_point_fk')->references('id')->on('servicepoint_ticket_story_points')->nullOnDelete();
            $table->foreign('servicepoint_ticket_escalation_level_id', 'sp_tickets_esc_level_fk')->references('id')->on('servicepoint_ticket_escalation_levels')->nullOnDelete();
            $table->foreign('user_id', 'sp_tickets_user_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('user_in_charge_id', 'sp_tickets_charge_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('team_id', 'sp_tickets_team_fk')->references('id')->on('teams')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_tickets');
    }
};
