<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use App\Models\VideoSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    public function test_catalog_admin_routes_require_sanctum_and_admin_role(): void
    {
        $this->getJson('/api/admin/movies')->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/movies')->assertForbidden();

        $admin = $this->admin();
        $adminToken = $admin->createToken('test')->plainTextToken;
        app('auth')->forgetGuards();
        $this->withToken($adminToken)->getJson('/api/admin/movies')->assertOk();
    }

    public function test_artisan_command_promotes_only_the_requested_existing_user(): void
    {
        $formerAdmin = $this->admin();
        $newAdmin = User::factory()->create();

        $this->artisan('catalog:make-admin', ['email' => $newAdmin->email])
            ->expectsConfirmation("Esto asignará el rol admin a {$newAdmin->email} y revocará el rol admin de 1 cuenta(s). ¿Continuar?", 'yes')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', ['id' => $newAdmin->id, 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['id' => $formerAdmin->id, 'role' => 'user']);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'admin.promoted', 'subject_id' => $newAdmin->id]);
    }

    public function test_admin_can_create_and_publish_audited_movie_and_public_catalog_filters_drafts(): void
    {
        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;
        Cache::put('catalog.home', ['stale' => true], now()->addMinute());

        $response = $this->withToken($token)->postJson('/api/admin/movies', [
            'title' => 'Película de prueba',
            'synopsis' => 'Descripción',
            'release_year' => 2024,
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $movieId = $response->json('data.id');
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'movie.created', 'subject_id' => $movieId]);
        $this->assertNull(Cache::get('catalog.home'));
        $this->getJson('/api/catalog/movies')->assertOk()->assertJsonCount(0, 'data');

        $this->withToken($token)->postJson("/api/admin/movies/{$movieId}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');

        $publicResponse = $this->getJson('/api/catalog/movies')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame('Película de prueba', $publicResponse->json('data.0.title'));
    }

    public function test_public_catalog_never_returns_video_source_urls(): void
    {
        $movie = Movie::create([
            'title' => 'Publicado', 'slug' => 'publicado', 'status' => 'published', 'published_at' => now(),
        ]);
        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/admin/videos', [
            'movie_id' => $movie->id,
            'provider' => 'authorized-provider',
            'source_url' => 'https://video.example.test/private?token=private-value',
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('data.source_url', 'https://video.example.test/private?token=private-value');

        $response = $this->getJson('/api/catalog/movies/publicado')->assertOk()
            ->assertJsonPath('data.video_available', true)
            ->assertJsonMissingPath('data.video_sources')
            ->assertJsonMissingPath('data.source_url');

        $this->assertStringNotContainsString('private-value', $response->getContent());
        $stored = VideoSource::firstOrFail()->getRawOriginal('source_url');
        $this->assertStringNotContainsString('private-value', $stored);
    }

    public function test_admin_can_manage_series_seasons_and_episode_publication(): void
    {
        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;
        $series = $this->withToken($token)->postJson('/api/admin/series', [
            'title' => 'Serie de prueba', 'synopsis' => 'Sinopsis',
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->json('data');

        $season = $this->postJson("/api/admin/series/{$series['id']}/seasons", ['season_number' => 1])
            ->assertCreated()->json('data');
        $episode = $this->postJson("/api/admin/seasons/{$season['id']}/episodes", [
            'episode_number' => 1, 'title' => 'Primer episodio',
        ])->assertCreated()->json('data');

        $this->postJson("/api/admin/series/{$series['id']}/publish")->assertOk();
        $this->getJson('/api/catalog/series/serie-de-prueba')->assertOk()->assertJsonCount(0, 'data.seasons');

        $this->postJson("/api/admin/episodes/{$episode['id']}/publish")->assertOk();
        $this->getJson('/api/catalog/series/serie-de-prueba')
            ->assertOk()->assertJsonPath('data.seasons.0.episodes.0.title', 'Primer episodio');
    }

    public function test_tmdb_search_uses_backend_token_and_returns_metadata_only(): void
    {
        config(['services.tmdb.read_access_token' => 'server-only-test-token']);
        Http::fake(['https://api.themoviedb.org/3/search/movie*' => Http::response([
            'page' => 1,
            'total_pages' => 1,
            'results' => [[
                'id' => 123,
                'title' => 'Resultado TMDB',
                'overview' => 'Sinopsis importable',
                'release_date' => '2024-01-01',
                'poster_path' => '/poster.jpg',
                'backdrop_path' => '/backdrop.jpg',
            ]],
        ])]);

        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/tmdb/movies/search?query=prueba')
            ->assertOk()
            ->assertJsonPath('data.0.tmdb_id', 123)
            ->assertJsonPath('data.0.poster_url', 'https://image.tmdb.org/t/p/w500/poster.jpg')
            ->assertJsonMissing(['server-only-test-token']);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer server-only-test-token'));
    }

    public function test_tmdb_import_creates_a_draft_movie_instead_of_publishing_it(): void
    {
        config(['services.tmdb.read_access_token' => 'server-only-test-token']);
        Http::fake([
            'https://api.themoviedb.org/3/movie/456*' => Http::response([
                'id' => 456,
                'title' => 'Importada',
                'overview' => 'Sinopsis TMDB',
                'release_date' => '2023-06-01',
                'runtime' => 98,
                'poster_path' => '/poster.jpg',
                'backdrop_path' => '/backdrop.jpg',
                'genres' => [['id' => 12, 'name' => 'Aventura']],
                'adult' => false,
            ]),
        ]);
        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/admin/tmdb/movies/import', ['tmdb_id' => 456])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.tmdb_id', 456)
            ->assertJsonPath('data.genres.0.name', 'Aventura');

        $this->getJson('/api/catalog/movies')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_home_settings_drive_the_public_home_sections(): void
    {
        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $movie = Movie::create([
            'title' => 'Home destacado', 'slug' => 'home-destacado', 'status' => 'published', 'published_at' => now(),
        ]);
        $movie->genres()->attach($genre);
        $series = Series::create([
            'title' => 'Serie home', 'slug' => 'serie-home', 'status' => 'published', 'published_at' => now(),
        ]);

        $admin = $this->admin();
        $token = $admin->createToken('test')->plainTextToken;
        $this->withToken($token)->putJson('/api/admin/settings/home', [
            'hero_movie_id' => $movie->id,
            'hero_title' => 'Novedad de la semana',
            'sections' => [[
                'key' => 'seleccion',
                'title' => 'Selección editorial',
                'content_type' => 'mixed',
                'source' => 'manual',
                'visible' => true,
                'sort_order' => 1,
                'items' => [
                    ['type' => 'series', 'id' => $series->id],
                    ['type' => 'movie', 'id' => $movie->id],
                ],
            ]],
        ])->assertOk();

        $this->getJson('/api/catalog/home')
            ->assertOk()
            ->assertJsonPath('data.settings.hero_title', 'Novedad de la semana')
            ->assertJsonPath('data.hero_movie.slug', 'home-destacado')
            ->assertJsonPath('data.sections.0.items.0.type', 'series')
            ->assertJsonPath('data.sections.0.items.1.content.slug', 'home-destacado');
    }
}
