import type { PropsWithChildren, ReactNode } from 'react';
import { KeyboardAvoidingView, ScrollView, StyleSheet, View } from 'react-native';
import { router } from 'expo-router';
import { ArrowLeft } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { colors, measure, space, touch } from '@/theme';
import { Button } from './Button';
import { Text } from './Text';

export function goBack() {
  if (router.canGoBack()) router.back();
  else router.replace('/');
}

export function BackButton() {
  return <Button label="Volver" icon={ArrowLeft} iconOnly onPress={goBack} />;
}

/** Cabecera con botón para volver. */
export function Header({ title, children }: { title: string; children?: ReactNode }) {
  const { top } = useSafeAreaInsets();

  return (
    <View style={[styles.header, { paddingTop: top + space.sm }]}>
      <BackButton />
      <Text variant="heading" accessibilityRole="header" numberOfLines={1} style={styles.title}>{title}</Text>
      {children}
    </View>
  );
}

/** Contenido de un formulario: se desplaza y deja sitio al teclado. */
export function FormBody({ children, centered = false }: PropsWithChildren<{ centered?: boolean }>) {
  const insets = useSafeAreaInsets();

  return (
    <KeyboardAvoidingView behavior="padding" style={styles.fill}>
      <ScrollView
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={[
          styles.form,
          { paddingBottom: insets.bottom + space.xxl },
          centered && [styles.centered, { paddingTop: insets.top + space.xxl }],
        ]}
      >
        <View style={[styles.column, centered && styles.narrow]}>{children}</View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1, backgroundColor: colors.page },
  header: { flexDirection: 'row', alignItems: 'center', gap: space.md, paddingHorizontal: space.lg, paddingBottom: space.sm, minHeight: touch },
  title: { flex: 1 },
  form: { flexGrow: 1, paddingHorizontal: space.lg, paddingTop: space.sm },
  centered: { justifyContent: 'center' },
  column: { width: '100%', maxWidth: measure, alignSelf: 'center', gap: space.xl },
  narrow: { maxWidth: 400 },
});
