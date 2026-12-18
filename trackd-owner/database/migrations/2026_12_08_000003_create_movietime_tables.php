<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mt_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('icon_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mt_titles', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['movie', 'series', 'live_tv', 'kids'])->default('movie');
            $table->enum('source', ['manual', 'tmdb'])->default('manual');
            $table->unsignedBigInteger('tmdb_id')->nullable()->unique();
            $table->string('title');
            $table->string('tagline')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('poster_url')->nullable();
            $table->string('backdrop_url')->nullable();
            $table->string('trailer_url')->nullable();
            $table->string('stream_url')->nullable();
            $table->string('download_url')->nullable();
            $table->string('quality', 20)->default('HD');
            $table->string('age_rating', 20)->default('16+');
            $table->decimal('imdb_rating', 3, 1)->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedInteger('duration_min')->nullable();
            $table->boolean('is_trending')->default(false);
            $table->boolean('is_nollywood')->default(false);
            $table->boolean('is_featured_hero')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('cast_crew')->nullable();
            $table->json('subtitles')->nullable();
            $table->json('audio_tracks')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'is_active']);
        });

        Schema::create('mt_category_title', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained('mt_categories')->cascadeOnDelete();
            $table->foreignId('title_id')->constrained('mt_titles')->cascadeOnDelete();
            $table->primary(['category_id', 'title_id']);
        });

        Schema::create('mt_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('mt_titles')->cascadeOnDelete();
            $table->unsignedSmallInteger('season_number')->default(1);
            $table->unsignedSmallInteger('episode_number')->default(1);
            $table->string('name');
            $table->text('synopsis')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->unsignedInteger('duration_min')->nullable();
            $table->string('stream_url')->nullable();
            $table->string('download_url')->nullable();
            $table->timestamps();
            $table->index(['title_id', 'season_number', 'episode_number']);
        });

        Schema::create('mt_watchlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('title_id')->constrained('mt_titles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'title_id']);
        });

        Schema::create('mt_watch_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('title_id')->constrained('mt_titles')->cascadeOnDelete();
            $table->foreignId('episode_id')->nullable()->constrained('mt_episodes')->nullOnDelete();
            $table->unsignedInteger('progress_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->boolean('completed')->default(false);
            $table->timestamp('last_watched_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'title_id']);
        });

        Schema::create('mt_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->enum('category', ['updates', 'new_releases', 'others'])->default('new_releases');
            $table->string('badge_label', 40)->default('New Release');
            $table->string('title');
            $table->text('body');
            $table->string('thumbnail_url')->nullable();
            $table->unsignedBigInteger('target_title_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // Seed default genres matching the MovieTime UI grid
        $now = now();
        $genres = ['Action', 'Drama', 'Comedy', 'Romance', 'Thriller', 'Horror', 'Adventure', 'Nollywood'];
        foreach ($genres as $g) {
            DB::table('mt_categories')->insert([
                'name' => $g,
                'slug' => strtolower($g),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mt_notifications');
        Schema::dropIfExists('mt_watch_history');
        Schema::dropIfExists('mt_watchlist');
        Schema::dropIfExists('mt_episodes');
        Schema::dropIfExists('mt_category_title');
        Schema::dropIfExists('mt_titles');
        Schema::dropIfExists('mt_categories');
    }
};
