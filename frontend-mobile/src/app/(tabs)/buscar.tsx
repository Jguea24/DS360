import { useCallback, useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Loading, Message } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { TitleGrid } from '@/components/TitleGrid';
import { useDebounced } from '@/hooks/useDebounced';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { colors, measure, space } from '@/theme';
import type { Entry } from '@/types/catalog';

async function find(search: string): Promise<Entry[]> {
  if (!search) return [];
  const query = { search, per_page: 50 };
  const [movies, series] = await Promise.all([catalog.movies(query), catalog.series(query)]);

  return [
    ...movies.data.map((content): Entry => ({ type: 'movie', content })),
    ...series.data.map((content): Entry => ({ type: 'series', content })),
  ];
}

export default function SearchScreen() {
  const { top } = useSafeAreaInsets();
  const [text, setText] = useState('');
  const search = useDebounced(text.trim());
  const { data = [], error, loading, refresh } = useResource(useCallback(() => find(search), [search]));

  return (
    <View style={styles.screen}>
      <View style={[styles.head, { paddingTop: top + space.lg }]}>
        <Field
          label="Buscar película o serie" value={text} onChangeText={setText} inputMode="search" returnKeyType="search"
          autoCorrect={false} clearButtonMode="while-editing"
        />
      </View>
      <TitleGrid
        entries={data}
        empty={loading ? <Loading /> : error
          ? <Message text={error} action="Reintentar" onAction={refresh} />
          : <Message text={search ? `No encontramos títulos con «${search}».` : 'Escribe parte del título para encontrarlo.'} />}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.page },
  head: { width: '100%', maxWidth: measure + space.xxl, paddingHorizontal: space.lg, paddingBottom: space.xl },
});
