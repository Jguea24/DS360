import { useState, type ComponentRef, type Ref } from 'react';
import { Pressable, StyleSheet, TextInput, View, type TextInputProps } from 'react-native';
import { Eye, EyeOff } from 'lucide-react-native';
import { colors, fonts, icon, radius, space, touch } from '@/theme';
import { Text } from './Text';

type Props = TextInputProps & { label: string; error?: string; hint?: string; ref?: Ref<ComponentRef<typeof TextInput>> };

export function Field({ label, error, hint, secureTextEntry, multiline, style, ref, ...input }: Props) {
  const [focused, setFocused] = useState(false);
  const [visible, setVisible] = useState(false);
  const Icon = visible ? EyeOff : Eye;

  return (
    <View style={styles.field}>
      <Text variant="label">{label}</Text>
      <View style={[styles.box, focused && styles.focused, !!error && styles.invalid]}>
        <TextInput
          ref={ref}
          accessibilityLabel={label}
          accessibilityHint={error ?? hint}
          placeholderTextColor={colors.muted}
          selectionColor={colors.accent}
          keyboardAppearance="dark"
          secureTextEntry={secureTextEntry && !visible}
          multiline={multiline}
          {...input}
          onFocus={(event) => { setFocused(true); input.onFocus?.(event); }}
          onBlur={(event) => { setFocused(false); input.onBlur?.(event); }}
          style={[styles.input, multiline && styles.multiline, style]}
        />
        {secureTextEntry && (
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={visible ? 'Ocultar contraseña' : 'Mostrar contraseña'}
            onPress={() => setVisible(!visible)}
            style={styles.toggle}
          >
            <Icon size={icon.size} strokeWidth={icon.strokeWidth} color={colors.text2} />
          </Pressable>
        )}
      </View>
      {error
        ? <Text variant="small" tone="bad" accessibilityLiveRegion="polite">{error}</Text>
        : !!hint && <Text variant="small" tone="muted">{hint}</Text>}
    </View>
  );
}

const styles = StyleSheet.create({
  field: { gap: space.sm },
  box: {
    minHeight: touch, flexDirection: 'row', borderWidth: 1, borderColor: colors.lineStrong,
    borderRadius: radius.control, backgroundColor: colors.deep,
  },
  focused: { borderColor: colors.accent },
  invalid: { borderColor: colors.bad },
  input: {
    flex: 1, minWidth: 0, paddingHorizontal: space.md, paddingVertical: space.md, color: colors.text,
    fontFamily: fonts.regular, fontSize: 16, outlineStyle: 'solid', outlineWidth: 0,
  },
  multiline: { minHeight: 120, textAlignVertical: 'top' },
  toggle: { width: touch, alignItems: 'center', justifyContent: 'center' },
});
