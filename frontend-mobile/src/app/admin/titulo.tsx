import { useCallback, useState } from 'react';
import { StyleSheet, Switch, View, type TextInputProps } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Button } from '@/components/Button';
import { Chip } from '@/components/Chips';
import { Loading, Message, Notice } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { FormBody, Header, goBack } from '@/components/Screen';
import { Text } from '@/components/Text';
import { useResource } from '@/hooks/useResource';
import { admin } from '@/services/admin';
import { ApiError, errorMessage } from '@/services/api';
import { colors, space, touch } from '@/theme';
import type { AdminTitle, TitleInput } from '@/types/admin';
import type { Genre, Kind } from '@/types/catalog';
import { confirm } from '@/utils/confirm';

export default function AdminTitleScreen() {
  const { tipo, id } = useLocalSearchParams<{ tipo: string; id?: string }>();
  const kind: Kind = tipo === 'series' ? 'series' : 'movie';
  const { data, error, refresh } = useResource(useCallback(async () => {
    const [title, genres] = await Promise.all([id ? admin.title(kind, id) : null, admin.genres()]);

    return { title, genres };
  }, [kind, id]));
  const heading = kind === 'movie' ? (id ? 'Editar película' : 'Nueva película') : (id ? 'Editar serie' : 'Nueva serie');

  return (
    <View style={styles.screen}>
      <Header title={heading} />
      {data ? <TitleForm kind={kind} title={data.title} genres={data.genres} />
        : error ? <Message text={error} action="Reintentar" onAction={refresh} /> : <Loading />}
    </View>
  );
}

const toForm = (title: AdminTitle | null) => ({
  title: title?.title ?? '',
  synopsis: title?.synopsis ?? '',
  year: String(title?.release_year ?? title?.first_air_year ?? ''),
  runtime_minutes: String(title?.runtime_minutes ?? ''),
  rating: title?.rating ?? '',
  poster_url: title?.poster_url ?? '',
  backdrop_url: title?.backdrop_url ?? '',
  trailer_url: title?.trailer_url ?? '',
});

type Form = ReturnType<typeof toForm>;
type Errors = Partial<Record<keyof Form, string>>;
type Task = 'save' | 'publish' | 'archive' | 'genre';

const text = (value: string) => value.trim() || null;
const number = (value: string) => (value.trim() ? Number(value) : null);

function TitleForm({ kind, title, genres: initialGenres }: { kind: Kind; title: AdminTitle | null; genres: Genre[] }) {
  const [form, setForm] = useState(() => toForm(title));
  const [featured, setFeatured] = useState(title?.is_featured ?? false);
  const [recommended, setRecommended] = useState(title?.is_recommended ?? false);
  const [genreIds, setGenreIds] = useState(() => title?.genres.map((genre) => genre.id) ?? []);
  const [genres, setGenres] = useState(initialGenres);
  const [newGenre, setNewGenre] = useState('');
  const [errors, setErrors] = useState<Errors>({});
  const [problem, setProblem] = useState('');
  const [task, setTask] = useState<Task | null>(null);
  const isMovie = kind === 'movie';
  const published = title?.status === 'published';

  const run = async (name: Task, action: () => Promise<unknown>) => {
    if (task) return;
    setTask(name);
    setProblem('');
    try {
      await action();
    } catch (issue) {
      setProblem(errorMessage(issue));
      if (issue instanceof ApiError) {
        const { release_year: release, first_air_year: firstAir, ...others } = issue.fields;
        setErrors({ ...Object.fromEntries(Object.entries(others).map(([key, messages]) => [key, messages[0]])), year: (release ?? firstAir)?.[0] });
      }
    } finally {
      setTask(null);
    }
  };

  const save = () => run('save', async () => {
    if (!form.title.trim()) {
      setErrors({ title: 'Escribe el título.' });
      return;
    }
    const common = {
      title: form.title.trim(),
      synopsis: text(form.synopsis),
      rating: text(form.rating),
      poster_url: text(form.poster_url),
      backdrop_url: text(form.backdrop_url),
      is_featured: featured,
      is_recommended: recommended,
      genre_ids: genreIds,
    };
    const body: TitleInput = isMovie
      ? { ...common, release_year: number(form.year), runtime_minutes: number(form.runtime_minutes), trailer_url: text(form.trailer_url) }
      : { ...common, first_air_year: number(form.year) };
    await admin.saveTitle(kind, title ? String(title.id) : undefined, body);
    goBack();
  });

  const togglePublished = (id: number) => run('publish', async () => {
    await (published ? admin.unpublish(kind, id) : admin.publish(kind, id));
    goBack();
  });

  const archive = async (id: number) => {
    if (!(await confirm('¿Archivar este título?', 'Dejará de verse en el catálogo. Puedes restaurarlo desde la lista.', 'Archivar'))) return;
    await run('archive', async () => {
      await admin.archive(kind, id);
      goBack();
    });
  };

  const addGenre = () => run('genre', async () => {
    if (!newGenre.trim()) return;
    const genre = await admin.createGenre(newGenre.trim());
    setGenres((current) => [...current, genre]);
    setGenreIds((current) => [...current, genre.id]);
    setNewGenre('');
  });

  const field = (name: keyof Form) => ({
    value: form[name],
    error: errors[name],
    onChangeText: (value: string) => {
      setForm((current) => ({ ...current, [name]: value }));
      setErrors((current) => ({ ...current, [name]: undefined }));
    },
  });
  const url: TextInputProps = { keyboardType: 'url', autoCapitalize: 'none', autoCorrect: false };

  return (
    <FormBody>
      {!title && <Text tone="text2">Se guarda como borrador. Después puedes publicarlo.</Text>}
      <Field label="Título" {...field('title')} />
      <Field label="Sinopsis" {...field('synopsis')} multiline />
      <Field label={isMovie ? 'Año de estreno' : 'Año de inicio'} {...field('year')} keyboardType="number-pad" maxLength={4} />
      {isMovie && <Field label="Duración en minutos" {...field('runtime_minutes')} keyboardType="number-pad" />}
      <Field label="Clasificación" hint="Por ejemplo, PG-13" {...field('rating')} />
      <Field label="Enlace del cartel" hint="Imagen vertical" {...field('poster_url')} {...url} />
      <Field label="Enlace de la imagen de fondo" hint="Imagen horizontal" {...field('backdrop_url')} {...url} />
      {isMovie && <Field label="Enlace del tráiler" {...field('trailer_url')} {...url} />}

      <View style={styles.group}>
        <Text variant="label">Categorías</Text>
        <View style={styles.chips}>
          {genres.map(({ id, name }) => (
            <Chip
              key={id}
              role="checkbox"
              label={name}
              selected={genreIds.includes(id)}
              onPress={() => setGenreIds((current) => (current.includes(id) ? current.filter((other) => other !== id) : [...current, id]))}
            />
          ))}
        </View>
        <Field label="Nueva categoría" value={newGenre} onChangeText={setNewGenre} />
        {!!newGenre.trim() && <Button label="Añadir categoría" busy={task === 'genre'} onPress={() => { void addGenre(); }} />}
      </View>

      <View>
        <Toggle label="Destacado" value={featured} onChange={setFeatured} />
        <Toggle label="Recomendado" value={recommended} onChange={setRecommended} />
      </View>

      {!!problem && <Notice text={problem} />}
      <View style={styles.group}>
        <Button variant="primary" label={title ? 'Guardar cambios' : 'Crear borrador'} busy={task === 'save'} onPress={() => { void save(); }} />
        {title && (
          <>
            <Button label={published ? 'Retirar del catálogo' : 'Publicar'} busy={task === 'publish'} onPress={() => { void togglePublished(title.id); }} />
            <Button variant="danger" label="Archivar" busy={task === 'archive'} onPress={() => { void archive(title.id); }} />
          </>
        )}
      </View>
    </FormBody>
  );
}

function Toggle({ label, value, onChange }: { label: string; value: boolean; onChange: (value: boolean) => void }) {
  return (
    <View style={styles.toggle}>
      <Text variant="label">{label}</Text>
      <Switch
        accessibilityLabel={label} value={value} onValueChange={onChange}
        trackColor={{ true: colors.accent, false: colors.pressed }} thumbColor={colors.text}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.page },
  group: { gap: space.md },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm },
  toggle: { minHeight: touch, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
});
