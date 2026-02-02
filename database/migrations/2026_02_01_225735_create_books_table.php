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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('google_book_id')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('link_image');
            $table->string('publisher');
            $table->string('pages');
            $table->string('genre');
            $table->json('authors');
            $table->date('published_date');
            $table->string('isbn')->unique();
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
