import type { ReactElement } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, useWindowDimensions } from 'react-native';
import { colors, space } from '@/theme';
import type { Entry } from '@/types/catalog';
import { TitleCard } from './TitleCard';

type Props = {
  entries: Entry[];
  header?: ReactElement;
  empty: ReactElement;
  refreshing?: boolean;
  onRefresh?: () => void;
  hasMore?: boolean;
  onMore?: () => void;
};

export function TitleGrid({ entries, header, empty, refreshing = false, onRefresh, hasMore, onMore }: Props) {
  const { width } = useWindowDimensions();
  const columns = Math.max(2, Math.floor((width - space.lg) / (width < 600 ? 116 : 164)));
  const cardWidth = Math.floor((width - space.lg * 2 - space.md * (columns - 1)) / columns);

  return (
    <FlatList
      key={columns}
      numColumns={columns}
      data={entries}
      keyExtractor={({ type, content }) => `${type}-${content.id}`}
      renderItem={({ item }) => <TitleCard entry={item} width={cardWidth} />}
      columnWrapperStyle={styles.row}
      contentContainerStyle={styles.content}
      ListHeaderComponent={header}
      ListEmptyComponent={empty}
      ListFooterComponent={hasMore ? <ActivityIndicator color={colors.text2} accessibilityLabel="Cargando más títulos" /> : undefined}
      onEndReached={onMore}
      onEndReachedThreshold={0.6}
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="on-drag"
      refreshControl={onRefresh && <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.text2} />}
    />
  );
}

const styles = StyleSheet.create({
  row: { gap: space.md },
  content: { flexGrow: 1, gap: space.xl, paddingHorizontal: space.lg, paddingBottom: space.xxl },
});
