import type { PropsWithChildren } from 'react';
import { ScrollView, StyleSheet, View, useWindowDimensions } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { colors, measure, space } from '@/theme';
import { Backdrop } from './Backdrop';
import { Loading, Message } from './Feedback';
import { BackButton } from './Screen';
import { Text } from './Text';

type Props = PropsWithChildren<{
  title?: string;
  facts?: string;
  image?: string | null;
  error?: string;
  onRetry: () => void;
}>;

/** Ficha de una película o serie: imagen arriba, título sobre su parte oscura y el resto debajo. */
export function Detail({ title, facts, image = null, error, onRetry, children }: Props) {
  const insets = useSafeAreaInsets();
  const { height } = useWindowDimensions();

  return (
    <View style={styles.screen}>
      {title ? (
        <ScrollView contentContainerStyle={{ paddingBottom: insets.bottom + space.xxl }}>
          <View style={[styles.hero, { minHeight: image ? Math.min(height * 0.5, 480) : insets.top + 160 }]}>
            <Backdrop uri={image} />
            <Text variant="display" accessibilityRole="header" style={styles.column}>{title}</Text>
            {!!facts && <Text tone="text2" style={styles.column}>{facts}</Text>}
          </View>
          <View style={[styles.body, styles.column]}>{children}</View>
        </ScrollView>
      ) : error ? <Message text={error} action="Reintentar" onAction={onRetry} /> : <Loading />}
      <View style={[styles.back, { top: insets.top + space.sm }]}><BackButton /></View>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.page },
  hero: { justifyContent: 'flex-end', gap: space.sm, paddingHorizontal: space.lg, paddingBottom: space.lg },
  column: { width: '100%', maxWidth: measure + space.xxl },
  body: { gap: space.xl, paddingHorizontal: space.lg },
  back: { position: 'absolute', left: space.lg },
});
