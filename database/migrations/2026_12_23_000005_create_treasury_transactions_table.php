<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('direction')->comment('in|out');
            $table->string('category')->comment('movie_booking|game_booking|club_booking|cafe_booking|expense|withdrawal|adjustment');
            $table->decimal('amount', 10, 2);
            $table->string('reference')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('occurred_on');
            $table->timestamps();

            $table->index(['direction', 'occurred_on']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_transactions');
    }
};
