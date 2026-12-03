import { useCallback, useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { usePages } from '@/hooks/usePages';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { space } from '@/theme';
import type { Entry, Kind, Movie, Page, Series } from '@/types/catalog';
import { Chips } from './Chips';
import { Loading, Message, Notice } from './Feedback';
import { Text } from './Text';
import { TitleGrid } from './TitleGrid';

/** Todas las películas o todas las series, con filtro por categoría. */
export function CatalogScreen({ kind, title }: { kind: Kind; title: string }) {
  const { top } = useSafeAreaInsets();
  const [genre, setGenre] = useState('');
  const { data: genres = [] } = useResource(catalog.genres);
  const { items, error, loading, hasMore, refreshing, refresh, more } = usePages<Movie | Series>(useCallback(
    (page: number): Promise<Page<Movie | Series>> => {
      const query = { genre, page, per_page: 30 };

      return kind === 'movie' ? catalog.movies(query) : catalog.series(query);
    },
    [genre, kind],
  ));

  return (
    <TitleGrid
      entries={items.map((content) => ({ type: kind, content }) as Entry)}
      refreshing={refreshing}
      onRefresh={refresh}
      hasMore={hasMore}
      onMore={more}
      header={(
        <View style={[styles.head, { paddingTop: top + space.lg }]}>
          <Text variant="title" accessibilityRole="header">{title}</Text>
          {genres.length > 0 && (
            <Chips
              label="Categoría"
              value={genre}
              onChange={setGenre}
              options={[{ value: '', label: 'Todas' }, ...genres.map(({ slug, name }) => ({ value: slug, label: name }))]}
            />
          )}
          {!!error && items.length > 0 && <Notice text={error} />}
        </View>
      )}
      empty={loading ? <Loading /> : error
        ? <Message text={error} action="Reintentar" onAction={refresh} />
        : <Message text={genre ? 'No hay títulos en esta categoría.' : 'Todavía no hay títulos publicados.'} />}
    />
  );
}

const styles = StyleSheet.create({ head: { gap: space.lg } });
