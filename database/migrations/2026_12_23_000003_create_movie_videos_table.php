<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained('movies')->cascadeOnDelete();
            $table->string('title');
            $table->string('path')->comment('relative path on the public disk');
            $table->string('mime')->default('video/mp4');
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('type')->default('trailer')->comment('trailer|feature|teaser');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['movie_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_videos');
    }
};
