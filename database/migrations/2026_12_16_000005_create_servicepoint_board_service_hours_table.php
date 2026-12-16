<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servicepoint_board_service_hours')) {
            return;
        }

        Schema::create('servicepoint_board_service_hours', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('servicepoint_board_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('service_hours')->nullable();
            $table->text('auto_message_inside')->nullable();
            $table->text('auto_message_outside')->nullable();
            $table->boolean('use_auto_messages')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('servicepoint_board_id', 'servicepoint_board_service_hours_servicepoint_board_id_foreign');
            $table->unique('uuid', 'servicepoint_board_service_hours_uuid_unique');

            $table->foreign('servicepoint_board_id', 'servicepoint_board_service_hours_servicepoint_board_id_foreign')->references('id')->on('servicepoint_boards')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicepoint_board_service_hours');
    }
};
