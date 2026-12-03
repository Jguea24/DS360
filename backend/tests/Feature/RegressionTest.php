<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Un test por cada fallo que ya ocurrió, para que no vuelva. */
class RegressionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->forceFill(['role' => 'admin'])->save());
    }

    public function test_cached_home_keeps_genres_as_a_list(): void
    {
        config(['cache.default' => 'database']);
        $movie = Movie::create(['title' => 'A', 'slug' => 'a', 'status' => 'published', 'published_at' => now()]);
        $movie->genres()->attach(Genre::create(['name' => 'Drama', 'slug' => 'drama']));
        Banner::create(['title' => 'B', 'image_url' => '/storage/b.jpg', 'movie_id' => $movie->id]);

        foreach (['sin caché', 'con caché'] as $request) {
            $this->getJson('/api/catalog/home')->assertOk()
                ->assertJsonPath('data.banners.0.movie.genres.0.name', 'Drama');
        }
    }

    public function test_repeated_titles_get_different_slugs_even_when_archived(): void
    {
        $this->actingAs($this->admin());
        $this->postJson('/api/admin/movies', ['title' => 'Dune'])->assertCreated()->assertJsonPath('data.slug', 'dune');
        Movie::first()->delete();
        $this->postJson('/api/admin/movies', ['title' => 'Dune'])->assertCreated()->assertJsonPath('data.slug', 'dune-2');
    }

    public function test_repeated_season_and_episode_numbers_show_an_error(): void
    {
        $this->actingAs($this->admin());
        $series = Series::create(['title' => 'S', 'slug' => 's']);
        $season = $series->seasons()->create(['season_number' => 1]);
        $season->episodes()->create(['episode_number' => 1, 'title' => 'Uno'])->delete();

        $this->post("/admin/series/{$series->id}/temporadas", ['season_number' => 1])->assertSessionHasErrors('season_number', null, 'season');
        $this->post("/admin/temporadas/{$season->id}/episodios", ['episode_number' => 1, 'title' => 'Otro'])->assertSessionHasErrors('episode_number');
        $this->postJson("/api/admin/series/{$series->id}/seasons", ['season_number' => 1])->assertUnprocessable();
        $this->postJson("/api/admin/seasons/{$season->id}/episodes", ['episode_number' => 1, 'title' => 'Otro'])->assertUnprocessable();
    }

    public function test_banner_can_change_from_movie_to_series(): void
    {
        $this->actingAs($this->admin());
        $movie = Movie::create(['title' => 'A', 'slug' => 'a']);
        $series = Series::create(['title' => 'S', 'slug' => 's']);
        $banner = Banner::create(['title' => 'B', 'image_url' => '/storage/b.jpg', 'movie_id' => $movie->id]);

        $this->putJson("/api/admin/banners/{$banner->id}", ['movie_id' => null, 'series_id' => $series->id])
            ->assertOk()->assertJsonPath('data.series_id', $series->id)->assertJsonPath('data.movie_id', null);
    }

    public function test_login_blocks_after_five_failed_attempts(): void
    {
        $admin = $this->admin();
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $admin->email, 'password' => 'incorrecta']);
        }
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_web_login_from_an_unlisted_domain_is_explained(): void
    {
        $user = User::factory()->create();
        $this->withHeaders(['Origin' => 'https://otro.example', 'X-Client-Type' => 'web'])
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
    }
}
