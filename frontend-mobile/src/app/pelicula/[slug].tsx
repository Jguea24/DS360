import { useCallback } from 'react';
import { Linking, StyleSheet, View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { ExternalLink, Play } from 'lucide-react-native';
import { Button } from '@/components/Button';
import { Detail } from '@/components/Detail';
import { EndsAt } from '@/components/EndsAt';
import { Text } from '@/components/Text';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { space } from '@/theme';
import { movieFacts } from '@/utils/format';

export default function MovieScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { data: movie, error, refresh } = useResource(useCallback(() => catalog.movie(slug), [slug]));
  const trailer = movie?.trailer_url;

  return (
    <Detail
      title={movie?.title}
      facts={movie && movieFacts(movie)}
      image={movie?.backdrop_url ?? movie?.poster_url}
      error={error}
      onRetry={refresh}
    >
      {movie && (
        <>
          <View style={styles.actions}>
            {movie.video_available
              ? <Button variant="primary" label="Ver película" icon={Play} onPress={() => router.push({ pathname: '/ver/[tipo]/[id]', params: { tipo: 'pelicula', id: slug } })} />
              : <Text tone="muted">Aún no se puede ver</Text>}
            {movie.video_available && !!movie.runtime_minutes && <EndsAt minutes={movie.runtime_minutes} />}
            {!!trailer && <Button label="Tráiler" icon={ExternalLink} onPress={() => { void Linking.openURL(trailer); }} />}
          </View>
          {!!movie.synopsis && <Text variant="reading">{movie.synopsis}</Text>}
        </>
      )}
    </Detail>
  );
}

const styles = StyleSheet.create({ actions: { gap: space.md } });
