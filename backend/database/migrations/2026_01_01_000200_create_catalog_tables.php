<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });

        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('language', 8)->default('id');
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedTinyInteger('age_rating')->default(13);
            $table->boolean('is_completed')->default(false);
            $table->unsignedBigInteger('popularity')->default(0)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['status', 'popularity']);
        });

        Schema::create('book_genres', function (Blueprint $table) {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['book_id', 'genre_id']);
            $table->index('genre_id');
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('chapter_number');
            $table->string('title', 200);
            $table->longText('content_html')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_free')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['book_id', 'chapter_number']);
            $table->index(['book_id', 'status']);
            $table->index('status');
        });

        Schema::create('chapter_audios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('storage_key', 500);
            $table->string('source_type', 30)->default('human_narration');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('bitrate')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->string('status', 20)->default('uploading')->index();
            $table->string('tts_provider', 60)->nullable();
            $table->string('voice_id', 80)->nullable();
            $table->string('language', 8)->nullable();
            $table->string('model_version', 60)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('chapter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_audios');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('book_genres');
        Schema::dropIfExists('books');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('authors');
    }
};
