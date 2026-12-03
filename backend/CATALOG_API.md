# Cine360 catalog API

## Setup

1. Run `php artisan migrate` against the intended MySQL database. The new migration only creates catalog tables; it does not change users or existing content.
2. Register the intended administrator using the existing application flow.
3. Assign the single administrator role from `backend/`:

   ```powershell
   php artisan catalog:make-admin correo@ejemplo.com
   ```

   The command asks for confirmation. If another account currently has the admin role, it revokes that role in the same transaction. It does not set or reset any password.
4. To enable TMDB import, put the TMDB API Read Access Token in `TMDB_READ_ACCESS_TOKEN` in Laravel's `.env`; never put it in the Expo environment.

Log in through the existing `POST /api/login` endpoint and send the returned bearer token as `Authorization: Bearer <token>` to `/api/admin/*`.

## Public read endpoints

- `GET /api/catalog/home` — home settings and visible sections, with only published content.
- `GET /api/catalog/movies?search=...&genre=...&featured=1`
- `GET /api/catalog/movies/{slug}`
- `GET /api/catalog/series?search=...&genre=...&featured=1`
- `GET /api/catalog/series/{slug}` — includes published seasons and episodes only.
- `GET /api/catalog/genres` — visible genres with published content.

These endpoints do not include video source URLs or provider credentials. They only indicate whether an item has an active playback source. Video references are encrypted in the database and returned only from administrator endpoints.

## Administrator endpoints

All endpoints below require a valid Sanctum token and the `admin` role. They are rate limited and write operations are added to `/api/admin/activity-logs`.

- Dashboard and audit: `GET /api/admin/dashboard`, `GET /api/admin/activity-logs`
- Movies: `GET|POST /api/admin/movies`, `GET|PUT|PATCH|DELETE /api/admin/movies/{id}`, `POST /api/admin/movies/{id}/publish|unpublish|restore`
- Genres: `GET|POST /api/admin/genres`, `PUT|PATCH|DELETE /api/admin/genres/{id}`
- Series: `GET|POST /api/admin/series`, `GET|PUT|PATCH|DELETE /api/admin/series/{id}`, `POST /api/admin/series/{id}/publish|unpublish|restore`
- Seasons: `GET|POST /api/admin/series/{id}/seasons`, `PUT|PATCH|DELETE /api/admin/seasons/{id}`
- Episodes: `GET|POST /api/admin/seasons/{id}/episodes`, `GET|PUT|PATCH|DELETE /api/admin/episodes/{id}`, `POST /api/admin/episodes/{id}/publish|unpublish`
- Video sources: `GET|POST /api/admin/videos`, `GET|PUT|PATCH|DELETE /api/admin/videos/{id}`, `POST /api/admin/videos/{id}/activate|deactivate`
- Home page: `GET|PUT|PATCH /api/admin/settings/home`
- TMDB: `GET /api/admin/tmdb/movies/search?query=...`, `POST /api/admin/tmdb/movies/import`, `GET /api/admin/tmdb/series/search?query=...`, `POST /api/admin/tmdb/series/import`

New catalog items start as drafts. Publishing and unpublishing uses explicit actions; deleting a movie or series archives it with soft deletes. Admin writes invalidate the cached home response.

## Example payloads

Create a movie:

```json
{
  "title": "Título",
  "synopsis": "Sinopsis",
  "release_year": 2025,
  "runtime_minutes": 110,
  "rating": "PG-13",
  "poster_url": "https://images.example/poster.jpg",
  "backdrop_url": "https://images.example/backdrop.jpg",
  "genre_ids": [1]
}
```

Create a playback source for a movie (use `episode_id` instead for an episode):

```json
{
  "movie_id": 1,
  "provider": "authorized-provider",
  "provider_asset_id": "asset-reference",
  "source_url": "https://stream.example/asset.m3u8",
  "language_code": "es",
  "subtitle_languages": ["es", "en"],
  "quality": "1080p",
  "format": "hls"
}
```

Video files uploaded from the admin panel are stored privately. Signed-in users get playback links from these endpoints:

- `GET /api/catalog/movies/{slug}/playback`
- `GET /api/catalog/episodes/{id}/playback`

Links to private files expire after 6 hours, so request them again instead of storing them. Anyone holding a link can use it until it expires. External URLs are returned as they were saved.
