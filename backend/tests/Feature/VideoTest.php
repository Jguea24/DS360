<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Models\VideoSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $this->movie = Movie::create(['title' => 'La orilla', 'slug' => 'la-orilla']);
        $this->movie->publish();
    }

    private function upload(): VideoSource
    {
        $this->post('/admin/videos', [
            'target' => "movie:{$this->movie->id}", 'provider' => 'self-hosted', 'language_code' => 'es', 'is_active' => '1',
            'video_file' => UploadedFile::fake()->createWithContent('v.mp4', "\0\0\0\x18ftypmp42\0\0\0\0mp42isom".str_repeat('x', 200)),
            'subtitle_file' => UploadedFile::fake()->createWithContent('s.srt', "1\r\n00:00:01,000 --> 00:00:02,500\r\nHola\r\n"),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/videos');

        return VideoSource::firstOrFail();
    }

    public function test_uploaded_video_is_private_and_plays_only_with_a_signed_link(): void
    {
        $video = $this->upload();
        Storage::disk('public')->assertMissing(Str::after($video->source_url, 'private:'));

        $url = $this->getJson('/api/catalog/movies/la-orilla/playback')->assertOk()->json('data.0.source_url');
        $this->withHeader('Range', 'bytes=0-9')->get($url)->assertStatus(206)->assertHeader('Content-Length', 10);
        $this->get("/api/media/videos/{$video->id}")->assertForbidden();
        $this->travel(7)->hours();
        $this->get($url)->assertForbidden();
    }

    public function test_srt_subtitles_become_webvtt(): void
    {
        $vtt = Storage::disk('public')->get(Str::after($this->upload()->subtitle_url, '/storage/'));
        $this->assertStringStartsWith('WEBVTT', $vtt);
        $this->assertStringContainsString('00:00:01.000 --> 00:00:02.500', $vtt);
    }

    public function test_editing_keeps_the_file_and_deleting_removes_it(): void
    {
        $video = $this->upload();
        $path = Str::after($video->source_url, 'private:');

        $this->put("/admin/videos/{$video->id}", ['provider' => 'self-hosted', 'language_code' => 'en', 'source_url' => '', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('en', $video->fresh()->language_code);
        Storage::disk('local')->assertExists($path);

        $this->delete("/admin/videos/{$video->id}");
        Storage::disk('local')->assertMissing($path);
    }

    public function test_command_protects_videos_uploaded_before(): void
    {
        Storage::disk('public')->put('catalog/videos/old.mp4', 'contenido');
        $video = $this->movie->videoSources()->create(['provider' => 'self-hosted', 'source_url' => '/storage/catalog/videos/old.mp4', 'is_active' => true]);

        $this->artisan('catalog:secure-videos')->assertSuccessful();

        $this->assertSame('private:catalog/videos/old.mp4', $video->fresh()->source_url);
        Storage::disk('local')->assertExists('catalog/videos/old.mp4');
        Storage::disk('public')->assertMissing('catalog/videos/old.mp4');
    }
}
