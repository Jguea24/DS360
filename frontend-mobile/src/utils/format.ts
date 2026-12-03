import type { Entry, Genre, Movie, Series } from '@/types/catalog';

const join = (parts: (string | number | null | undefined | false)[]) => parts.filter(Boolean).join(' · ');

/** La portada guardada en caché puede entregar las categorías como objeto en vez de lista. */
const genreNames = (genres: Genre[] | null) => Object.values(genres ?? {}).map((genre) => genre.name).join(', ');

export const seasonsLabel = (count: number) => (count === 1 ? '1 temporada' : `${count} temporadas`);

export const movieFacts = (movie: Movie) => join([
  movie.release_year, movie.runtime_minutes && `${movie.runtime_minutes} min`, movie.rating, genreNames(movie.genres),
]);

export const seriesFacts = (series: Series) => join([
  series.first_air_year, series.season_count > 0 && seasonsLabel(series.season_count), series.rating, genreNames(series.genres),
]);

/** Línea corta bajo el cartel en las listas. */
export const entryFacts = ({ type, content }: Entry) => (type === 'movie'
  ? join([content.release_year, content.runtime_minutes && `${content.runtime_minutes} min`])
  : join([content.first_air_year, content.season_count > 0 && seasonsLabel(content.season_count)]));

/** Hora a la que termina algo que dura `seconds` y empieza ahora. */
export function endTime(seconds: number): string {
  const end = new Date(Date.now() + seconds * 1000);

  return [end.getHours(), end.getMinutes()].map((part) => String(part).padStart(2, '0')).join(':');
}
