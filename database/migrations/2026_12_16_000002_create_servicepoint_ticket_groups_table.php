<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_ticket_groups')) {
            return;
        }

        Schema::create('servicepoint_ticket_groups', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('team_id', 'servicepoint_ticket_groups_team_id_foreign');
            $table->index('user_id', 'servicepoint_ticket_groups_user_id_foreign');
            $table->unique('uuid', 'servicepoint_ticket_groups_uuid_unique');

            $table->foreign('team_id', 'servicepoint_ticket_groups_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
            $table->foreign('user_id', 'servicepoint_ticket_groups_user_id_foreign')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_ticket_groups');
    }
};
