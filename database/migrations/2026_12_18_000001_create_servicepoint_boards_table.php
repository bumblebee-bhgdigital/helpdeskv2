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
            $table->timestamps();
            $table->softDeletes();

            $table->unique('uuid', 'sp_boards_uuid_unique');
            $table->index(['team_id', 'order'], 'sp_boards_team_order_idx');
            $table->index('user_id', 'sp_boards_user_idx');

            $table->foreign('team_id', 'sp_boards_team_fk')->references('id')->on('teams')->nullOnDelete();
            $table->foreign('user_id', 'sp_boards_user_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_boards');
    }
};
