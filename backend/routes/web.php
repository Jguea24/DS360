<?php

use App\Http\Controllers\Panel;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

// Catálogo público
Route::get('/catalogo', [Site\CatalogController::class, 'index'])->name('public.catalog');
Route::get('/catalogo/peliculas/{slug}', [Site\CatalogController::class, 'movie'])->name('catalog.movie');
Route::get('/catalogo/series/{slug}', [Site\CatalogController::class, 'series'])->name('catalog.series');

// Cuenta de espectador y reproductor
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [Site\AccountController::class, 'loginForm'])->name('viewer.login');
    Route::post('/entrar', [Site\AccountController::class, 'login'])->middleware('throttle:30,1')->name('viewer.login.store');
    Route::get('/registro', [Site\AccountController::class, 'registerForm'])->name('viewer.register');
    Route::post('/registro', [Site\AccountController::class, 'register'])->middleware('throttle:10,1')->name('viewer.register.store');
});
Route::middleware('auth')->group(function () {
    Route::post('/salir', [Site\AccountController::class, 'logout'])->name('viewer.logout');
    Route::get('/ver/peliculas/{slug}', [Site\WatchController::class, 'movie'])->name('watch.movie');
    Route::get('/ver/episodios/{episode}', [Site\WatchController::class, 'episode'])->name('watch.episode');
});

// Panel de administración
Route::get('/login', [Panel\SessionController::class, 'create'])->name('login');
Route::post('/login', [Panel\SessionController::class, 'store'])->middleware('throttle:30,1')->name('admin.login');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Panel\DashboardController::class)->name('dashboard');
    Route::post('/logout', [Panel\SessionController::class, 'destroy'])->name('logout');

    // Películas y series comparten las mismas acciones
    foreach (['peliculas' => ['movies', Panel\MovieController::class], 'series' => ['series', Panel\SeriesController::class]] as $path => [$name, $controller]) {
        Route::controller($controller)->prefix($path)->whereNumber('id')->group(function () use ($name) {
            Route::get('/', 'index')->name($name);
            Route::get('/crear', 'create')->name("$name.create");
            Route::post('/', 'store')->name("$name.store");
            Route::get('/{id}/editar', 'edit')->name("$name.edit");
            Route::put('/{id}', 'update')->name("$name.update");
            Route::post('/{id}/estado', 'toggle')->name("$name.toggle");
            Route::post('/{id}/restaurar', 'restore')->name("$name.restore");
            Route::delete('/{id}', 'destroy')->name("$name.destroy");
        });
    }

    Route::post('/series/{series}/temporadas', [Panel\SeasonController::class, 'store'])->name('seasons.store');
    Route::controller(Panel\EpisodeController::class)->name('episodes.')->group(function () {
        Route::get('/temporadas/{season}/episodios/crear', 'create')->name('create');
        Route::post('/temporadas/{season}/episodios', 'store')->name('store');
        Route::get('/episodios/{episode}/editar', 'edit')->name('edit');
        Route::put('/episodios/{episode}', 'update')->name('update');
        Route::post('/episodios/{episode}/estado', 'toggle')->name('toggle');
        Route::post('/episodios/{id}/restaurar', 'restore')->whereNumber('id')->name('restore');
        Route::delete('/episodios/{episode}', 'destroy')->name('destroy');
    });

    Route::controller(Panel\BannerController::class)->prefix('banners')->group(function () {
        Route::get('/', 'index')->name('banners');
        Route::get('/crear', 'create')->name('banners.create');
        Route::post('/', 'store')->name('banners.store');
        Route::get('/{banner}/editar', 'edit')->name('banners.edit');
        Route::put('/{banner}', 'update')->name('banners.update');
        Route::post('/{banner}/estado', 'toggle')->name('banners.toggle');
        Route::delete('/{banner}', 'destroy')->name('banners.destroy');
    });

    Route::controller(Panel\VideoController::class)->prefix('videos')->group(function () {
        Route::get('/', 'index')->name('videos');
        Route::get('/crear', 'create')->name('videos.create');
        Route::post('/', 'store')->name('videos.store');
        Route::get('/{video}/editar', 'edit')->name('videos.edit');
        Route::put('/{video}', 'update')->name('videos.update');
        Route::delete('/{video}', 'destroy')->name('videos.destroy');
    });

    Route::controller(Panel\GenreController::class)->prefix('categorias')->group(function () {
        Route::get('/', 'index')->name('genres');
        Route::post('/', 'store')->name('genres.store');
        Route::put('/{genre}', 'update')->name('genres.update');
        Route::delete('/{genre}', 'destroy')->name('genres.destroy');
    });

    Route::get('/portada', [Panel\HomeSettingsController::class, 'edit'])->name('settings');
    Route::put('/portada', [Panel\HomeSettingsController::class, 'update'])->name('settings.update');
    Route::get('/perfil', [Panel\ProfileController::class, 'edit'])->name('profile');
    Route::put('/perfil', [Panel\ProfileController::class, 'update'])->name('profile.update');
});
