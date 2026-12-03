<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_shows_only_published_titles_and_searches(): void
    {
        $this->get('/catalogo')->assertOk()->assertSee('Todavía no hay títulos publicados');

        Movie::create(['title' => 'La orilla', 'slug' => 'la-orilla'])->publish();
        Movie::create(['title' => 'Borrador oculto', 'slug' => 'borrador']);

        $this->get('/catalogo')->assertSee('La orilla')->assertDontSee('Borrador oculto');
        $this->get('/catalogo?q=orilla')->assertSee('La orilla');
        $this->get('/catalogo?q=nada')->assertSee('No encontramos títulos');
        $this->get('/catalogo/peliculas/la-orilla')->assertOk();
        $this->get('/catalogo/peliculas/borrador')->assertNotFound();
    }

    public function test_viewer_signs_up_and_returns_to_the_movie(): void
    {
        $movie = Movie::create(['title' => 'La orilla', 'slug' => 'la-orilla']);
        $movie->publish();
        $movie->videoSources()->create(['provider' => 'cdn', 'source_url' => 'https://cdn.example/a.m3u8', 'is_active' => true]);

        $this->get('/ver/peliculas/la-orilla')->assertRedirect('/entrar');
        $this->post('/registro', [
            'first_name' => 'Ana', 'last_name' => 'Pérez', 'email' => 'ANA@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/ver/peliculas/la-orilla');
        $this->assertDatabaseHas('users', ['email' => 'ana@example.test', 'role' => 'user']);
        $this->get('/ver/peliculas/la-orilla')->assertOk()->assertSee('data-player', false);
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_episode_player_links_to_the_next_episode_across_seasons(): void
    {
        $series = Series::create(['title' => 'Faro', 'slug' => 'faro']);
        $series->publish();
        $first = $series->seasons()->create(['season_number' => 1])->episodes()->create(['episode_number' => 1, 'title' => 'Niebla']);
        $second = $series->seasons()->create(['season_number' => 2])->episodes()->create(['episode_number' => 1, 'title' => 'Marea']);
        $first->publish();
        $second->publish();

        $this->get('/catalogo/series/faro')->assertOk()->assertSee('Niebla')->assertSee('Marea');
        $this->actingAs(User::factory()->create());
        $this->get("/ver/episodios/{$first->id}")->assertOk()->assertSee('Siguiente: Marea');
        $series->unpublish();
        $this->get("/ver/episodios/{$first->id}")->assertNotFound();
    }
}
