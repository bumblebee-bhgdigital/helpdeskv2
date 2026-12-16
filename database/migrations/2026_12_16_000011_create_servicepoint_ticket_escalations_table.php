<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_ticket_escalations')) {
            return;
        }

        Schema::create('servicepoint_ticket_escalations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('servicepoint_ticket_id');
            $table->enum('escalation_level', ['warning', 'escalated', 'critical', 'urgent']);
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('escalated_by_user_id')->nullable();
            $table->unsignedBigInteger('resolved_by_user_id')->nullable();
            $table->timestamp('escalated_at')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('resolved_at')->nullable();
            $table->json('notification_sent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('escalated_by_user_id', 'servicepoint_ticket_escalations_escalated_by_user_id_foreign');
            $table->index('resolved_by_user_id', 'servicepoint_ticket_escalations_resolved_by_user_id_foreign');
            $table->index('servicepoint_ticket_id', 'servicepoint_ticket_escalations_servicepoint_ticket_id_foreign');

            $table->foreign('escalated_by_user_id', 'servicepoint_ticket_escalations_escalated_by_user_id_foreign')->references('id')->on('users')->nullOnDelete();
            $table->foreign('resolved_by_user_id', 'servicepoint_ticket_escalations_resolved_by_user_id_foreign')->references('id')->on('users')->nullOnDelete();
            $table->foreign('servicepoint_ticket_id', 'servicepoint_ticket_escalations_servicepoint_ticket_id_foreign')->references('id')->on('servicepoint_tickets')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_ticket_escalations');
    }
};
