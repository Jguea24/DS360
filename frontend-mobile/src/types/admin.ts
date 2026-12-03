import type { Genre } from './catalog';

/** Película o serie tal como la entrega la administración. */
export type AdminTitle = {
  id: number;
  title: string;
  synopsis: string | null;
  release_year?: number | null;
  first_air_year?: number | null;
  runtime_minutes?: number | null;
  rating: string | null;
  poster_url: string | null;
  backdrop_url: string | null;
  trailer_url?: string | null;
  is_featured: boolean;
  is_recommended: boolean;
  status: 'draft' | 'published';
  deleted_at: string | null;
  genres: Genre[];
};

export type TitleInput = Omit<AdminTitle, 'id' | 'status' | 'deleted_at' | 'genres'> & { genre_ids: number[] };

export type HomeSettings = {
  hero_movie_id: number | null;
  hero_title: string | null;
  hero_description: string | null;
  banner_image_url: string | null;
  primary_cta_label: string | null;
};
