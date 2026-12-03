export type Genre = { id: number; name: string; slug: string };

type TitleBase = {
  id: number;
  title: string;
  slug: string;
  synopsis: string | null;
  rating: string | null;
  poster_url: string | null;
  backdrop_url: string | null;
  is_featured: boolean;
  is_recommended: boolean;
  genres: Genre[];
};

export type Movie = TitleBase & {
  release_year: number | null;
  runtime_minutes: number | null;
  trailer_url: string | null;
  video_available: boolean;
};

export type Series = TitleBase & {
  first_air_year: number | null;
  season_count: number;
};

export type Episode = {
  id: number;
  episode_number: number;
  title: string;
  synopsis: string | null;
  runtime_minutes: number | null;
  still_url: string | null;
  video_available: boolean;
};

export type Season = {
  id: number;
  season_number: number;
  title: string | null;
  synopsis: string | null;
  episodes: Episode[];
};

export type SeriesDetail = Series & { seasons: Season[] };

export type Kind = 'movie' | 'series';

/** Una película o una serie en una lista. */
export type Entry = { type: 'movie'; content: Movie } | { type: 'series'; content: Series };

export type Banner = {
  id: number;
  title: string;
  subtitle: string | null;
  image_url: string | null;
  cta_label: string | null;
  movie: Movie | null;
  series: Series | null;
};

export type HomeSection = { key: string; title: string; description?: string | null; items: Entry[] };

export type Home = {
  settings: {
    banner_image_url?: string | null;
    hero_title?: string | null;
    hero_description?: string | null;
    primary_cta_label?: string | null;
  };
  hero_movie: Movie | null;
  banners: Banner[];
  sections: HomeSection[];
};

export type PlaybackSource = {
  provider: string;
  source_url: string;
  language_code: string | null;
  subtitle_url: string | null;
  subtitle_languages: string[] | null;
  quality: string | null;
  format: string | null;
};

export type Page<T> = { data: T[]; current_page: number; last_page: number; total: number };
