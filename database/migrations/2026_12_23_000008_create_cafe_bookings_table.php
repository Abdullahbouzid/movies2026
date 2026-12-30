<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();
            $table->string('package_name');
            $table->string('occasion');
            $table->date('event_date');
            $table->unsignedInteger('guests');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('notes')->nullable();
            $table->string('full_name');
            $table->string('country_name')->default('ليبيا');
            $table->string('country_code', 8)->default('+218');
            $table->string('phone');
            $table->string('whatsapp_country_code', 8)->default('+218');
            $table->string('whatsapp');
            $table->string('payment_status')->default('pending')->comment('pending|paid');
            $table->string('attendance_status')->default('pending')->comment('pending|attended');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_bookings');
    }
};
