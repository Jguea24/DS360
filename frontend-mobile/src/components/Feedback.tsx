import { ActivityIndicator, StyleSheet, View } from 'react-native';
import { colors, measure, radius, space } from '@/theme';
import { Button } from './Button';
import { Text } from './Text';

export function Loading() {
  return <View style={styles.center}><ActivityIndicator color={colors.text2} accessibilityLabel="Cargando" /></View>;
}

/** Estado vacío o fallo de toda una pantalla. */
export function Message({ text, action, onAction }: { text: string; action?: string; onAction?: () => void }) {
  return (
    <View style={styles.center}>
      <Text variant="reading" tone="text2" style={styles.text} accessibilityLiveRegion="polite">{text}</Text>
      {action && onAction && <Button label={action} onPress={onAction} />}
    </View>
  );
}

/** Aviso dentro de una pantalla que ya tiene contenido. */
export function Notice({ text, tone = 'bad' }: { text: string; tone?: 'bad' | 'ok' }) {
  return (
    <View accessibilityRole="alert" accessibilityLiveRegion="polite" style={styles.notice}>
      <Text tone={tone}>{text}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  center: { flexGrow: 1, minHeight: 240, alignItems: 'center', justifyContent: 'center', gap: space.xl, padding: space.xxl },
  text: { maxWidth: measure / 2, textAlign: 'center' },
  notice: { paddingHorizontal: space.lg, paddingVertical: space.md, borderRadius: radius.control, backgroundColor: colors.raised },
});
