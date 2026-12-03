<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_and_open_the_private_panel(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret-password']);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Panel de administración');
    }

    public function test_regular_user_cannot_sign_in_to_admin_panel(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test', 'password' => 'secret-password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_admin_management_pages_render(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        $movie = Movie::create(['title' => 'A', 'slug' => 'a', 'status' => 'published']);
        $archived = Movie::create(['title' => 'B', 'slug' => 'b']);
        $archived->delete();
        $series = Series::create(['title' => 'S', 'slug' => 's']);
        $season = $series->seasons()->create(['season_number' => 1]);
        $episode = $season->episodes()->create(['episode_number' => 1, 'title' => 'E', 'status' => 'published']);
        $video = $episode->videoSources()->create(['provider' => 'cdn', 'source_url' => 'https://cdn.example/a.mp4']);
        $banner = Banner::create(['title' => 'B', 'image_url' => '/storage/b.jpg', 'movie_id' => $movie->id]);
        Genre::create(['name' => 'Drama', 'slug' => 'drama']);

        foreach ([
            '/admin', '/admin/peliculas', '/admin/peliculas?archivadas=1', '/admin/peliculas/crear', "/admin/peliculas/{$movie->id}/editar",
            '/admin/series', '/admin/series/crear', "/admin/series/{$series->id}/editar",
            "/admin/temporadas/{$season->id}/episodios/crear", "/admin/episodios/{$episode->id}/editar",
            '/admin/videos', '/admin/videos/crear', "/admin/videos/{$video->id}/editar",
            '/admin/banners', '/admin/banners/crear', "/admin/banners/{$banner->id}/editar",
            '/admin/categorias', '/admin/portada', '/admin/perfil',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_admin_can_create_and_publish_a_movie_from_the_panel(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        $this->post('/admin/peliculas', [
            'title' => 'Película desde el panel', 'release_year' => 2025,
            'poster_url' => '/storage/catalog/images/cover.jpg',
        ])
            ->assertRedirect('/admin/peliculas');
        $movie = Movie::firstOrFail();
        $this->post("/admin/peliculas/{$movie->id}/estado")->assertRedirect();
        $this->getJson('/api/catalog/movies')->assertOk()
            ->assertJsonPath('data.0.title', 'Película desde el panel')
            ->assertJsonPath('data.0.poster_url', 'http://localhost/storage/catalog/images/cover.jpg');
    }
}
