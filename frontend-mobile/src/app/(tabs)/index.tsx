import { RefreshControl, ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Loading, Message, Notice } from '@/components/Feedback';
import { Hero, slidesFrom } from '@/components/Hero';
import { TitleRow } from '@/components/TitleRow';
import { Wordmark } from '@/components/Wordmark';
import { useResource } from '@/hooks/useResource';
import { catalog } from '@/services/catalog';
import { colors, space } from '@/theme';
import type { Entry } from '@/types/catalog';

async function loadHome() {
  const [home, movies, series] = await Promise.all([catalog.home(), catalog.movies({ per_page: 24 }), catalog.series({ per_page: 24 })]);

  return {
    slides: slidesFrom(home, movies.data),
    sections: home.sections.filter((section) => section.items.length),
    movies: movies.data.map((content): Entry => ({ type: 'movie', content })),
    series: series.data.map((content): Entry => ({ type: 'series', content })),
  };
}

export default function HomeScreen() {
  const { top } = useSafeAreaInsets();
  const { data, error, refreshing, refresh } = useResource(loadHome);

  if (!data) return error ? <Message text={error} action="Reintentar" onAction={refresh} /> : <Loading />;

  const hasTitles = data.movies.length + data.series.length > 0;

  return (
    <View style={styles.screen}>
      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor={colors.text2} progressViewOffset={top} />}
      >
        <View>
          {data.slides.length > 0 ? <Hero slides={data.slides} /> : <View style={{ height: top + space.huge }} />}
          <View style={[styles.brand, { top: top + space.md }]}><Wordmark /></View>
        </View>
        {!!error && <View style={styles.notice}><Notice text={error} /></View>}
        {data.sections.map((section) => (
          <TitleRow key={section.key} heading={section.title} description={section.description} entries={section.items} />
        ))}
        <TitleRow heading="Películas" entries={data.movies} />
        <TitleRow heading="Series" entries={data.series} />
        {!hasTitles && <Message text="Todavía no hay títulos publicados." />}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { gap: space.xxl, paddingBottom: space.xxl },
  notice: { paddingHorizontal: space.lg },
  brand: { position: 'absolute', left: space.lg, pointerEvents: 'none' },
});
