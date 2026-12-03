<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('movies', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedSmallInteger('runtime_minutes')->nullable();
            $table->string('rating', 30)->nullable();
            $table->text('poster_url')->nullable();
            $table->text('backdrop_url')->nullable();
            $table->text('trailer_url')->nullable();
            $table->unsignedBigInteger('tmdb_id')->nullable()->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_recommended')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('movie_genre', function (Blueprint $table) {
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['movie_id', 'genre_id']);
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('first_air_year')->nullable();
            $table->string('rating', 30)->nullable();
            $table->text('poster_url')->nullable();
            $table->text('backdrop_url')->nullable();
            $table->unsignedBigInteger('tmdb_id')->nullable()->unique();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_recommended')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('series_genre', function (Blueprint $table) {
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['series_id', 'genre_id']);
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('season_number');
            $table->string('title', 200)->nullable();
            $table->text('synopsis')->nullable();
            $table->timestamps();
            $table->unique(['series_id', 'season_number']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('episode_number');
            $table->string('title', 200);
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('runtime_minutes')->nullable();
            $table->text('still_url')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->unique(['season_id', 'episode_number']);
        });

        Schema::create('video_sources', function (Blueprint $table) {
            $table->id();
            $table->morphs('sourceable');
            $table->string('provider', 80);
            $table->string('provider_asset_id', 255)->nullable();
            $table->text('source_url')->nullable();
            $table->string('language_code', 12)->default('es');
            $table->json('subtitle_languages')->nullable();
            $table->string('quality', 30)->nullable();
            $table->string('format', 30)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('home_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hero_movie_id')->nullable()->constrained('movies')->nullOnDelete();
            $table->text('banner_image_url')->nullable();
            $table->text('cover_image_url')->nullable();
            $table->string('hero_title', 200)->nullable();
            $table->text('hero_description')->nullable();
            $table->string('primary_cta_label', 80)->nullable();
            $table->string('primary_cta_action', 255)->nullable();
            $table->json('sections')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('home_settings');
        Schema::dropIfExists('video_sources');
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('series_genre');
        Schema::dropIfExists('series');
        Schema::dropIfExists('movie_genre');
        Schema::dropIfExists('movies');
        Schema::dropIfExists('genres');
    }
};
