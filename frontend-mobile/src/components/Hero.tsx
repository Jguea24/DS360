import { useRef, useState } from 'react';
import { FlatList, StyleSheet, View, useWindowDimensions } from 'react-native';
import { router, type Href } from 'expo-router';
import { ChevronRight } from 'lucide-react-native';
import { measure, space, touch } from '@/theme';
import type { Home, Movie } from '@/types/catalog';
import { Backdrop } from './Backdrop';
import { Button } from './Button';
import { Text } from './Text';
import { entryHref } from './TitleCard';

export type Slide = { key: string; image: string | null; title: string; text: string | null; cta: string; href: Href | null };

/** Destacados de la portada, con el mismo orden de preferencia que la web. */
export function slidesFrom(home: Home, movies: Movie[]): Slide[] {
  if (home.banners.length) {
    return home.banners.map((banner) => ({
      key: String(banner.id),
      image: banner.image_url,
      title: banner.title,
      text: banner.subtitle,
      cta: banner.cta_label || 'Ver detalles',
      href: banner.movie ? entryHref({ type: 'movie', content: banner.movie })
        : banner.series ? entryHref({ type: 'series', content: banner.series }) : null,
    }));
  }
  const lead = home.hero_movie ?? movies.find((movie) => movie.backdrop_url);
  if (!lead) return [];
  const custom = home.hero_movie ? home.settings : {};

  return [{
    key: 'lead',
    image: custom.banner_image_url || lead.backdrop_url || lead.poster_url,
    title: custom.hero_title || lead.title,
    text: custom.hero_description || lead.synopsis,
    cta: custom.primary_cta_label || 'Ver detalles',
    href: entryHref({ type: 'movie', content: lead }),
  }];
}

export function Hero({ slides }: { slides: Slide[] }) {
  const { width, height } = useWindowDimensions();
  const list = useRef<FlatList<Slide>>(null);
  const [index, setIndex] = useState(0);
  const size = { width, height: Math.round(Math.min(Math.max(height * 0.64, 440), 640)) };

  const next = () => {
    const target = (index + 1) % slides.length;
    list.current?.scrollToIndex({ index: target, animated: true });
    setIndex(target);
  };

  return (
    <View>
      <FlatList
        ref={list}
        horizontal
        pagingEnabled
        data={slides}
        extraData={width}
        keyExtractor={(slide) => slide.key}
        getItemLayout={(_, position) => ({ length: width, offset: width * position, index: position })}
        onMomentumScrollEnd={({ nativeEvent }) => setIndex(Math.round(nativeEvent.contentOffset.x / width))}
        showsHorizontalScrollIndicator={false}
        renderItem={({ item }) => (
          <View style={[styles.slide, size]}>
            <Backdrop uri={item.image} />
            <Text variant="display" accessibilityRole="header" numberOfLines={3} style={styles.text}>{item.title}</Text>
            {!!item.text && <Text variant="reading" tone="text2" numberOfLines={3} style={styles.text}>{item.text}</Text>}
            <View style={styles.action}>
              {item.href && <Button variant="primary" label={item.cta} onPress={() => { if (item.href) router.push(item.href); }} />}
            </View>
          </View>
        )}
      />
      {slides.length > 1 && (
        <View style={styles.next}>
          <Text variant="small" tone="text2">{index + 1} de {slides.length}</Text>
          <Button label="Siguiente destacado" icon={ChevronRight} iconOnly onPress={next} />
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  slide: { justifyContent: 'flex-end', gap: space.md, padding: space.lg },
  text: { maxWidth: measure },
  action: { minHeight: touch, marginTop: space.xs, marginRight: 120, alignItems: 'flex-start' },
  next: { position: 'absolute', right: space.lg, bottom: space.lg, flexDirection: 'row', alignItems: 'center', gap: space.md },
});
