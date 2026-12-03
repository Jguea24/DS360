import { memo } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';
import { Link } from 'expo-router';
import { space } from '@/theme';
import type { Entry } from '@/types/catalog';
import { entryFacts } from '@/utils/format';
import { Picture } from './Picture';
import { Text } from './Text';

export const entryHref = ({ type, content }: Entry) => (type === 'movie'
  ? { pathname: '/pelicula/[slug]' as const, params: { slug: content.slug } }
  : { pathname: '/serie/[slug]' as const, params: { slug: content.slug } });

export const TitleCard = memo(function TitleCard({ entry, width }: { entry: Entry; width: number }) {
  const { content } = entry;
  const facts = entryFacts(entry);

  return (
    <Link href={entryHref(entry)} asChild>
      <Pressable accessibilityRole="link" accessibilityLabel={[content.title, facts].filter(Boolean).join(', ')} style={{ width }}>
        {({ pressed }) => (
          <View style={[styles.card, pressed && styles.pressed]}>
            <Picture uri={content.poster_url ?? content.backdrop_url} fallback={content.title} ratio={2 / 3} />
            <View>
              <Text variant="label" numberOfLines={2}>{content.title}</Text>
              {!!facts && <Text variant="small" tone="muted" numberOfLines={1}>{facts}</Text>}
            </View>
          </View>
        )}
      </Pressable>
    </Link>
  );
});

const styles = StyleSheet.create({ card: { gap: space.sm }, pressed: { opacity: 0.7 } });
