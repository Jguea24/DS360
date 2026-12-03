import { ActivityIndicator, Pressable, StyleSheet, type StyleProp, type ViewStyle } from 'react-native';
import type { LucideIcon } from 'lucide-react-native';
import { colors, icon, radius, space, touch } from '@/theme';
import { Text } from './Text';

type Props = {
  label: string;
  onPress: () => void;
  variant?: 'primary' | 'secondary' | 'danger';
  icon?: LucideIcon;
  busy?: boolean;
  /** Muestra solo el icono; el texto queda para el lector de pantalla. */
  iconOnly?: boolean;
  style?: StyleProp<ViewStyle>;
};

const tones = { primary: 'onAccent', secondary: 'text', danger: 'bad' } as const;

export function Button({ label, onPress, variant = 'secondary', icon: Icon, busy = false, iconOnly = false, style }: Props) {
  const tone = tones[variant];

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      accessibilityState={{ busy, disabled: busy }}
      disabled={busy}
      onPress={onPress}
      style={({ pressed }) => [
        styles.button,
        iconOnly && styles.iconOnly,
        { backgroundColor: variant === 'primary' ? colors.accent : pressed ? colors.pressed : colors.raised },
        variant === 'primary' && pressed && styles.pressed,
        style,
      ]}
    >
      {busy
        ? <ActivityIndicator color={colors[tone]} />
        : Icon && <Icon size={icon.size} strokeWidth={icon.strokeWidth} color={colors[tone]} />}
      {!iconOnly && <Text variant="label" tone={tone} numberOfLines={1} style={styles.label}>{label}</Text>}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  button: {
    minHeight: touch, paddingHorizontal: space.xl, borderRadius: radius.control,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: space.sm,
  },
  iconOnly: { width: touch, paddingHorizontal: 0 },
  pressed: { opacity: 0.85 },
  label: { flexShrink: 1 },
});
