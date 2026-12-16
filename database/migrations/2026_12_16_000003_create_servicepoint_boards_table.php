<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_boards')) {
            return;
        }

        Schema::create('servicepoint_boards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('servicepoint_board_sla_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('servicepoint_board_sla_id', 'servicepoint_boards_servicepoint_board_sla_id_foreign');
            $table->index(['team_id', 'last_viewed_at'], 'servicepoint_boards_team_last_viewed_idx');
            $table->index('user_id', 'servicepoint_boards_user_id_foreign');
            $table->unique('uuid', 'servicepoint_boards_uuid_unique');

            $table->foreign('servicepoint_board_sla_id', 'servicepoint_boards_servicepoint_board_sla_id_foreign')->references('id')->on('servicepoint_board_slas')->nullOnDelete();
            $table->foreign('team_id', 'servicepoint_boards_team_id_foreign')->references('id')->on('teams')->nullOnDelete();
            $table->foreign('user_id', 'servicepoint_boards_user_id_foreign')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_boards');
    }
};
