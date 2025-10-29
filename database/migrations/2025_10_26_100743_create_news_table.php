<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('source')->index();
            $table->string('author', 500)->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('url')->unique();
            $table->text('urlToImage')->nullable();
            $table->timestamp('publishedAt')->nullable();
            $table->text('content')->nullable();
            $table->string('category')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};
