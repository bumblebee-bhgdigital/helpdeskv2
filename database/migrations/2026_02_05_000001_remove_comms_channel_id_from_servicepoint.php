<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicepoint_boards', function (Blueprint $table) {
            if (Schema::hasColumn('servicepoint_boards', 'comms_channel_id')) {
                $table->dropColumn('comms_channel_id');
            }
        });

        Schema::table('servicepoint_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('servicepoint_tickets', 'comms_channel_id')) {
                $table->dropColumn('comms_channel_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('servicepoint_boards', function (Blueprint $table) {
            $table->string('comms_channel_id')->nullable();
        });

        Schema::table('servicepoint_tickets', function (Blueprint $table) {
            $table->string('comms_channel_id')->nullable();
        });
    }
};
