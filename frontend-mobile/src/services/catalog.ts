import type { Genre, Home, Movie, Page, PlaybackSource, Series, SeriesDetail } from '@/types/catalog';
import { api } from './api';

export type TitleFilters = { search?: string; genre?: string; page?: number; per_page?: number };

const unwrap = async <T>(request: Promise<{ data: T }>) => (await request).data;

export const catalog = {
  home: () => unwrap(api<{ data: Home }>('/catalog/home')),
  genres: () => unwrap(api<{ data: Genre[] }>('/catalog/genres')),
  movies: (query: TitleFilters) => api<Page<Movie>>('/catalog/movies', { query }),
  series: (query: TitleFilters) => api<Page<Series>>('/catalog/series', { query }),
  movie: (slug: string) => unwrap(api<{ data: Movie }>(`/catalog/movies/${encodeURIComponent(slug)}`)),
  serie: (slug: string) => unwrap(api<{ data: SeriesDetail }>(`/catalog/series/${encodeURIComponent(slug)}`)),

  /** Los enlaces de reproducción caducan: se piden cada vez que se abre el reproductor. */
  moviePlayback: (slug: string) => playback(`/catalog/movies/${encodeURIComponent(slug)}/playback`),
  episodePlayback: (id: string) => playback(`/catalog/episodes/${encodeURIComponent(id)}/playback`),
};

async function playback(path: string): Promise<PlaybackSource[]> {
  const sources = await unwrap(api<{ data: PlaybackSource[] }>(path));

  return sources.filter((source) => source.source_url);
}
