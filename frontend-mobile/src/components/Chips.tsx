import { Pressable, ScrollView, StyleSheet } from 'react-native';
import { colors, radius, space, touch } from '@/theme';
import { Text } from './Text';

type Props<T> = { label: string; options: { value: T; label: string }[]; value: T; onChange: (value: T) => void };

/** Fila de opciones de la que se elige una. */
export function Chips<T extends string | number | null>({ label, options, value, onChange }: Props<T>) {
  return (
    <ScrollView
      horizontal
      accessibilityRole="radiogroup"
      accessibilityLabel={label}
      showsHorizontalScrollIndicator={false}
      keyboardShouldPersistTaps="handled"
      style={styles.scroll}
      contentContainerStyle={styles.row}
    >
      {options.map((option) => <Chip key={String(option.value)} role="radio" label={option.label} selected={option.value === value} onPress={() => onChange(option.value)} />)}
    </ScrollView>
  );
}

export function Chip({ label, selected, role, onPress }: { label: string; selected: boolean; role: 'radio' | 'checkbox'; onPress: () => void }) {
  return (
    <Pressable
      accessibilityRole={role}
      accessibilityState={{ checked: selected }}
      onPress={onPress}
      style={({ pressed }) => [styles.chip, selected && styles.selected, pressed && styles.pressed]}
    >
      <Text variant="label" tone={selected ? 'text' : 'text2'}>{label}</Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  scroll: { flexGrow: 0, marginHorizontal: -space.lg },
  row: { paddingHorizontal: space.lg, gap: space.sm },
  chip: {
    minHeight: touch, paddingHorizontal: space.lg, justifyContent: 'center', borderRadius: radius.control,
    borderWidth: 1, borderColor: colors.line,
  },
  selected: { backgroundColor: colors.raised, borderColor: colors.lineStrong },
  pressed: { backgroundColor: colors.pressed },
});
