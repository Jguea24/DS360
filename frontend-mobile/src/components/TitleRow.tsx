import { FlatList, StyleSheet, View } from 'react-native';
import { space } from '@/theme';
import type { Entry } from '@/types/catalog';
import { Text } from './Text';
import { TitleCard } from './TitleCard';

const CARD_WIDTH = 128;

export function TitleRow({ heading, description, entries }: { heading: string; description?: string | null; entries: Entry[] }) {
  if (!entries.length) return null;

  return (
    <View style={styles.row}>
      <View style={styles.head}>
        <Text variant="heading" accessibilityRole="header">{heading}</Text>
        {!!description && <Text tone="text2">{description}</Text>}
      </View>
      <FlatList
        horizontal
        data={entries}
        keyExtractor={({ type, content }) => `${type}-${content.id}`}
        renderItem={({ item }) => <TitleCard entry={item} width={CARD_WIDTH} />}
        initialNumToRender={4}
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.list}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  row: { gap: space.md },
  head: { paddingHorizontal: space.lg },
  list: { paddingHorizontal: space.lg, gap: space.md },
});
