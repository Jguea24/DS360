import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { Button } from '@/components/Button';
import { Chip } from '@/components/Chips';
import { Loading, Message, Notice } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { FormBody, Header } from '@/components/Screen';
import { Text } from '@/components/Text';
import { useResource } from '@/hooks/useResource';
import { admin } from '@/services/admin';
import { errorMessage } from '@/services/api';
import { colors, space } from '@/theme';
import type { AdminTitle, HomeSettings } from '@/types/admin';

async function loadSettings() {
  const [settings, movies] = await Promise.all([admin.homeSettings(), admin.titles('movie', { status: 'published', per_page: 100 })]);

  return { settings, movies: movies.data };
}

export default function HomeSettingsScreen() {
  const { data, error, refresh } = useResource(loadSettings);

  return (
    <View style={styles.screen}>
      <Header title="Portada" />
      {data ? <SettingsForm {...data} /> : error ? <Message text={error} action="Reintentar" onAction={refresh} /> : <Loading />}
    </View>
  );
}

function SettingsForm({ settings, movies }: { settings: HomeSettings; movies: AdminTitle[] }) {
  const [form, setForm] = useState<HomeSettings>({
    hero_movie_id: settings.hero_movie_id,
    hero_title: settings.hero_title,
    hero_description: settings.hero_description,
    banner_image_url: settings.banner_image_url,
    primary_cta_label: settings.primary_cta_label,
  });
  const [result, setResult] = useState<{ text: string; tone: 'ok' | 'bad' } | null>(null);
  const [busy, setBusy] = useState(false);
  const change = (values: Partial<HomeSettings>) => {
    setForm((current) => ({ ...current, ...values }));
    setResult(null);
  };

  const save = async () => {
    setBusy(true);
    try {
      await admin.saveHomeSettings(form);
      setResult({ text: 'Portada guardada.', tone: 'ok' });
    } catch (issue) {
      setResult({ text: errorMessage(issue), tone: 'bad' });
    } finally {
      setBusy(false);
    }
  };

  return (
    <FormBody>
      <Text tone="text2">Esta película abre la portada cuando no hay banners activos.</Text>
      <View style={styles.group}>
        <Text variant="label">Película principal</Text>
        <View style={styles.chips} accessibilityRole="radiogroup">
          <Chip role="radio" label="La más reciente" selected={form.hero_movie_id === null} onPress={() => change({ hero_movie_id: null })} />
          {movies.map(({ id, title }) => (
            <Chip key={id} role="radio" label={title} selected={form.hero_movie_id === id} onPress={() => change({ hero_movie_id: id })} />
          ))}
        </View>
      </View>
      {form.hero_movie_id !== null && (
        <>
          <Text tone="text2">Deja un campo vacío para usar los datos de la película.</Text>
          <Field label="Título" value={form.hero_title ?? ''} onChangeText={(value) => change({ hero_title: value || null })} />
          <Field label="Descripción" multiline value={form.hero_description ?? ''} onChangeText={(value) => change({ hero_description: value || null })} />
          <Field
            label="Enlace de la imagen" keyboardType="url" autoCapitalize="none" autoCorrect={false}
            value={form.banner_image_url ?? ''} onChangeText={(value) => change({ banner_image_url: value || null })}
          />
          <Field label="Texto del botón" value={form.primary_cta_label ?? ''} onChangeText={(value) => change({ primary_cta_label: value || null })} />
        </>
      )}
      {result && <Notice {...result} />}
      <Button variant="primary" label="Guardar portada" busy={busy} onPress={() => { void save(); }} />
    </FormBody>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.page },
  group: { gap: space.md },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm },
});
