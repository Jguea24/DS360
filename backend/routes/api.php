<?php

use App\Http\Controllers\Api\Admin\ActivityLogController;
use App\Http\Controllers\Api\Admin\BannerController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\EpisodeController;
use App\Http\Controllers\Api\Admin\GenreController;
use App\Http\Controllers\Api\Admin\HomeSettingsController;
use App\Http\Controllers\Api\Admin\MovieController;
use App\Http\Controllers\Api\Admin\SeasonController;
use App\Http\Controllers\Api\Admin\SeriesController;
use App\Http\Controllers\Api\Admin\TmdbController;
use App\Http\Controllers\Api\Admin\VideoSourceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::get('/media/videos/{video}', [MediaController::class, 'video'])->middleware('signed:relative')->name('media.video');

Route::prefix('catalog')->middleware('throttle:120,1')->group(function () {
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/genres', [CatalogController::class, 'genres']);
    Route::get('/movies', [CatalogController::class, 'movies']);
    Route::get('/movies/{slug}', [CatalogController::class, 'movie']);
    Route::get('/series', [CatalogController::class, 'series']);
    Route::get('/series/{slug}', [CatalogController::class, 'serie']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/movies/{slug}/playback', [CatalogController::class, 'moviePlayback']);
        Route::get('/episodes/{episode}/playback', [CatalogController::class, 'episodePlayback']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::prefix('admin')->middleware(['auth:sanctum', 'admin', 'throttle:120,1'])->group(function () {
    Route::get('/dashboard', DashboardController::class);
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);

    Route::get('/banners', [BannerController::class, 'index']);
    Route::post('/banners', [BannerController::class, 'store']);
    Route::put('/banners/{banner}', [BannerController::class, 'update']);
    Route::patch('/banners/{banner}', [BannerController::class, 'update']);
    Route::delete('/banners/{banner}', [BannerController::class, 'destroy']);
    Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggle']);

    Route::get('/movies', [MovieController::class, 'index']);
    Route::post('/movies', [MovieController::class, 'store']);
    Route::get('/movies/{movie}', [MovieController::class, 'show']);
    Route::put('/movies/{movie}', [MovieController::class, 'update']);
    Route::patch('/movies/{movie}', [MovieController::class, 'update']);
    Route::delete('/movies/{movie}', [MovieController::class, 'destroy']);
    Route::post('/movies/{movie}/publish', [MovieController::class, 'publish']);
    Route::post('/movies/{movie}/unpublish', [MovieController::class, 'unpublish']);
    Route::post('/movies/{movie}/restore', [MovieController::class, 'restore']);

    Route::apiResource('/genres', GenreController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/series', [SeriesController::class, 'index']);
    Route::post('/series', [SeriesController::class, 'store']);
    Route::get('/series/{series}', [SeriesController::class, 'show']);
    Route::put('/series/{series}', [SeriesController::class, 'update']);
    Route::patch('/series/{series}', [SeriesController::class, 'update']);
    Route::delete('/series/{series}', [SeriesController::class, 'destroy']);
    Route::post('/series/{series}/publish', [SeriesController::class, 'publish']);
    Route::post('/series/{series}/unpublish', [SeriesController::class, 'unpublish']);
    Route::post('/series/{series}/restore', [SeriesController::class, 'restore']);
    Route::get('/series/{series}/seasons', [SeasonController::class, 'index']);
    Route::post('/series/{series}/seasons', [SeasonController::class, 'store']);
    Route::put('/seasons/{season}', [SeasonController::class, 'update']);
    Route::patch('/seasons/{season}', [SeasonController::class, 'update']);
    Route::delete('/seasons/{season}', [SeasonController::class, 'destroy']);
    Route::get('/seasons/{season}/episodes', [EpisodeController::class, 'index']);
    Route::post('/seasons/{season}/episodes', [EpisodeController::class, 'store']);
    Route::get('/episodes/{episode}', [EpisodeController::class, 'show']);
    Route::put('/episodes/{episode}', [EpisodeController::class, 'update']);
    Route::patch('/episodes/{episode}', [EpisodeController::class, 'update']);
    Route::delete('/episodes/{episode}', [EpisodeController::class, 'destroy']);
    Route::post('/episodes/{episode}/publish', [EpisodeController::class, 'publish']);
    Route::post('/episodes/{episode}/unpublish', [EpisodeController::class, 'unpublish']);

    Route::get('/videos', [VideoSourceController::class, 'index']);
    Route::post('/videos', [VideoSourceController::class, 'store']);
    Route::get('/videos/{video}', [VideoSourceController::class, 'show']);
    Route::put('/videos/{video}', [VideoSourceController::class, 'update']);
    Route::patch('/videos/{video}', [VideoSourceController::class, 'update']);
    Route::delete('/videos/{video}', [VideoSourceController::class, 'destroy']);
    Route::post('/videos/{video}/activate', [VideoSourceController::class, 'activate']);
    Route::post('/videos/{video}/deactivate', [VideoSourceController::class, 'deactivate']);

    Route::get('/settings/home', [HomeSettingsController::class, 'show']);
    Route::put('/settings/home', [HomeSettingsController::class, 'update']);
    Route::patch('/settings/home', [HomeSettingsController::class, 'update']);

    Route::get('/tmdb/movies/search', [TmdbController::class, 'search'])->middleware('throttle:20,1');
    Route::post('/tmdb/movies/import', [TmdbController::class, 'import'])->middleware('throttle:20,1');
    Route::get('/tmdb/series/search', [TmdbController::class, 'searchSeries'])->middleware('throttle:20,1');
    Route::post('/tmdb/series/import', [TmdbController::class, 'importSeries'])->middleware('throttle:20,1');
});
