import { useCallback, useState } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { Play } from 'lucide-react-native';
import { Chips } from '@/components/Chips';
import { Detail } from '@/components/Detail';
import { Picture } from '@/components/Picture';
import { Text } from '@/components/Text';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { colors, icon, space } from '@/theme';
import type { Episode } from '@/types/catalog';
import { seriesFacts } from '@/utils/format';

export default function SeriesScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { data: series, error, refresh } = useResource(useCallback(() => catalog.serie(slug), [slug]));
  const [chosen, setChosen] = useState<number | null>(null);
  const seasons = series?.seasons ?? [];
  const season = seasons.find(({ id }) => id === chosen) ?? seasons[0];

  return (
    <Detail
      title={series?.title}
      facts={series && seriesFacts(series)}
      image={series?.backdrop_url ?? series?.poster_url}
      error={error}
      onRetry={refresh}
    >
      {!!series?.synopsis && <Text variant="reading">{series.synopsis}</Text>}
      {season ? (
        <View style={styles.season}>
          {seasons.length > 1 && (
            <Chips label="Temporada" value={season.id} onChange={setChosen} options={seasons.map(({ id, season_number }) => ({ value: id, label: `Temporada ${season_number}` }))} />
          )}
          <Text variant="heading" accessibilityRole="header">
            Temporada {season.season_number}{season.title ? `: ${season.title}` : ''}
          </Text>
          <View>
            {season.episodes.map((episode) => <EpisodeRow key={episode.id} episode={episode} series={slug} />)}
          </View>
        </View>
      ) : <Text tone="text2">Todavía no hay episodios publicados.</Text>}
    </Detail>
  );
}

function EpisodeRow({ episode, series }: { episode: Episode; series: string }) {
  const { id, episode_number: number, title, synopsis, runtime_minutes: minutes, still_url: still, video_available: available } = episode;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: !available }}
      accessibilityLabel={`${available ? 'Ver episodio' : 'Episodio'} ${number}, ${title}${available ? '' : ', aún no se puede ver'}`}
      disabled={!available}
      onPress={() => router.push({ pathname: '/ver/[tipo]/[id]', params: { tipo: 'episodio', id: String(id), serie: series } })}
      style={({ pressed }) => [styles.episode, pressed && styles.pressed]}
    >
      <View style={styles.episodeHead}>
        <Picture uri={still} ratio={16 / 9} style={styles.still} />
        <View style={styles.episodeText}>
          <Text variant="label">{number}. {title}</Text>
          <Text variant="small" tone="muted">{available ? minutes ? `${minutes} min` : '' : 'Aún no se puede ver'}</Text>
        </View>
        {available && <Play size={icon.size} strokeWidth={icon.strokeWidth} color={colors.accent} />}
      </View>
      {!!synopsis && <Text tone="text2" numberOfLines={3}>{synopsis}</Text>}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  season: { gap: space.lg },
  episode: { gap: space.md, paddingVertical: space.lg, borderTopWidth: 1, borderTopColor: colors.line },
  pressed: { opacity: 0.7 },
  episodeHead: { flexDirection: 'row', alignItems: 'center', gap: space.md },
  still: { width: 120 },
  episodeText: { flex: 1 },
});
