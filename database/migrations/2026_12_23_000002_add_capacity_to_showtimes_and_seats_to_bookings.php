<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('showtimes', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->default(60)->after('end_time');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('seats')->default(1)->after('show_date');
            $table->index(['showtime_id', 'show_date']);
        });

        Schema::table('game_bookings', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('play_date');
        });
    }

    public function down(): void
    {
        Schema::table('game_bookings', function (Blueprint $table) {
            $table->dropColumn('start_time');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['showtime_id', 'show_date']);
            $table->dropColumn('seats');
        });

        Schema::table('showtimes', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
};
