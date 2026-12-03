import { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Loading, Message } from '@/components/Feedback';
import { Player } from '@/components/Player';
import { Header } from '@/components/Screen';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { colors } from '@/theme';
import type { PlaybackSource } from '@/types/catalog';

type Watch = { sources: PlaybackSource[]; title: string; context?: string; next?: { id: string; title: string } };

async function loadMovie(slug: string): Promise<Watch> {
  const [sources, movie] = await Promise.all([catalog.moviePlayback(slug), catalog.movie(slug)]);

  return { sources, title: movie.title };
}

async function loadEpisode(id: string, slug?: string): Promise<Watch> {
  const [sources, series] = await Promise.all([catalog.episodePlayback(id), slug ? catalog.serie(slug) : null]);
  const episodes = series?.seasons.flatMap((season) => season.episodes.map((episode) => ({ ...episode, season: season.season_number }))) ?? [];
  const at = episodes.findIndex((episode) => String(episode.id) === id);
  if (!series || at < 0) return { sources, title: 'Episodio' };
  const next = episodes.slice(at + 1).find((episode) => episode.video_available);

  return {
    sources,
    title: episodes[at].title,
    context: `${series.title}, temporada ${episodes[at].season}, episodio ${episodes[at].episode_number}`,
    next: next && { id: String(next.id), title: next.title },
  };
}

export default function WatchScreen() {
  const { tipo, id, serie } = useLocalSearchParams<{ tipo: string; id: string; serie?: string }>();
  const { data, error, refresh } = useResource(useCallback(
    () => (tipo === 'episodio' ? loadEpisode(id, serie) : loadMovie(id)),
    [tipo, id, serie],
  ));

  if (data?.sources.length) return <Player key={`${tipo}:${id}`} video={`${tipo}:${id}`} series={serie} {...data} />;

  return (
    <View style={styles.screen}>
      <Header title={data?.title ?? ''} />
      {data ? <Message text="Este título todavía no tiene un video disponible." />
        : error ? <Message text={error} action="Reintentar" onAction={refresh} /> : <Loading />}
    </View>
  );
}

const styles = StyleSheet.create({ screen: { flex: 1, backgroundColor: colors.page } });
