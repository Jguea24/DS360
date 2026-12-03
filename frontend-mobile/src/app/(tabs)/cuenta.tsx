import { useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import Constants from 'expo-constants';
import { router, type Href } from 'expo-router';
import { ChevronRight, LogOut } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Button } from '@/components/Button';
import { Notice } from '@/components/Feedback';
import { Text } from '@/components/Text';
import { useAuth } from '@/context/AuthContext';
import { errorMessage } from '@/services/api';
import { colors, icon, measure, space } from '@/theme';
import { confirm } from '@/utils/confirm';

const adminLinks: { title: string; text: string; href: Href }[] = [
  { title: 'Películas y series', text: 'Crear, editar, publicar y archivar', href: '/admin' },
  { title: 'Portada', text: 'Qué se destaca cuando no hay banners', href: '/admin/portada' },
];

export default function AccountScreen() {
  const { top } = useSafeAreaInsets();
  const { user, logout } = useAuth();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const leave = async () => {
    if (!(await confirm('¿Cerrar sesión?', 'Tendrás que volver a escribir tu contraseña para entrar.', 'Cerrar sesión'))) return;
    setBusy(true);
    setError('');
    try {
      await logout();
    } catch (issue) {
      setError(errorMessage(issue));
      setBusy(false);
    }
  };

  return (
    <ScrollView contentContainerStyle={[styles.content, { paddingTop: top + space.lg }]}>
      <View>
        <Text variant="title" accessibilityRole="header">{user?.name}</Text>
        <Text tone="text2">{user?.email}</Text>
      </View>
      {user?.role === 'admin' && (
        <View>
          <Text variant="heading" accessibilityRole="header" style={styles.heading}>Administración</Text>
          {adminLinks.map(({ title, text, href }) => (
            <Pressable key={title} accessibilityRole="link" onPress={() => router.push(href)} style={({ pressed }) => [styles.link, pressed && styles.pressed]}>
              <View style={styles.linkText}>
                <Text variant="label">{title}</Text>
                <Text variant="small" tone="muted">{text}</Text>
              </View>
              <ChevronRight size={icon.size} strokeWidth={icon.strokeWidth} color={colors.muted} />
            </Pressable>
          ))}
        </View>
      )}
      {!!error && <Notice text={error} />}
      <Button label="Cerrar sesión" icon={LogOut} busy={busy} onPress={() => { void leave(); }} style={styles.logout} />
      <Text variant="small" tone="muted">Versión {Constants.expoConfig?.version}</Text>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: { width: '100%', maxWidth: measure, gap: space.xxl, padding: space.lg },
  heading: { marginBottom: space.sm },
  link: { minHeight: 64, flexDirection: 'row', alignItems: 'center', gap: space.md, borderTopWidth: 1, borderTopColor: colors.line },
  linkText: { flex: 1 },
  pressed: { opacity: 0.7 },
  logout: { alignSelf: 'flex-start' },
});
