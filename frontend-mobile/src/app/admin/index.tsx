import { useCallback, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, View } from 'react-native';
import { router } from 'expo-router';
import { Plus } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Button } from '@/components/Button';
import { Chips } from '@/components/Chips';
import { Loading, Message, Notice } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { Picture } from '@/components/Picture';
import { Header } from '@/components/Screen';
import { Text } from '@/components/Text';
import { useDebounced } from '@/hooks/useDebounced';
import { usePages } from '@/hooks/usePages';
import { admin } from '@/services/admin';
import { errorMessage } from '@/services/api';
import { colors, measure, space } from '@/theme';
import type { AdminTitle } from '@/types/admin';
import type { Kind } from '@/types/catalog';

const kinds: { value: Kind; label: string }[] = [{ value: 'movie', label: 'Películas' }, { value: 'series', label: 'Series' }];

export default function AdminTitles() {
  const { bottom } = useSafeAreaInsets();
  const [kind, setKind] = useState<Kind>('movie');
  const [text, setText] = useState('');
  const [restoring, setRestoring] = useState<number | null>(null);
  const [problem, setProblem] = useState('');
  const search = useDebounced(text.trim());
  const { items, error, loading, refreshing, refresh, more } = usePages(useCallback(
    (page: number) => admin.titles(kind, { search, page, per_page: 30, include_archived: 1 }),
    [kind, search],
  ));

  const restore = async (id: number) => {
    setRestoring(id);
    setProblem('');
    try {
      await admin.restore(kind, id);
      refresh();
    } catch (issue) {
      setProblem(errorMessage(issue));
    } finally {
      setRestoring(null);
    }
  };

  return (
    <View style={styles.screen}>
      <Header title="Películas y series">
        <Button
          label={kind === 'movie' ? 'Nueva película' : 'Nueva serie'} icon={Plus} iconOnly variant="primary"
          onPress={() => router.push({ pathname: '/admin/titulo', params: { tipo: kind } })}
        />
      </Header>
      <FlatList
        data={items}
        keyExtractor={(item) => String(item.id)}
        renderItem={({ item }) => <Row item={item} kind={kind} restoring={restoring === item.id} onRestore={() => { void restore(item.id); }} />}
        contentContainerStyle={[styles.content, { paddingBottom: bottom + space.xxl }]}
        ListHeaderComponent={(
          <View style={styles.head}>
            <Chips label="Tipo" value={kind} onChange={setKind} options={kinds} />
            <Field label="Buscar por título" value={text} onChangeText={setText} inputMode="search" autoCorrect={false} clearButtonMode="while-editing" />
            {!!(problem || (items.length && error)) && <Notice text={problem || error || ''} />}
          </View>
        )}
        ListEmptyComponent={loading ? <Loading /> : error
          ? <Message text={error} action="Reintentar" onAction={refresh} />
          : <Message text={search ? `No hay títulos con «${search}».` : 'Todavía no has creado ningún título.'} />}
        onEndReached={more}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor={colors.text2} />}
      />
    </View>
  );
}

function Row({ item, kind, restoring, onRestore }: { item: AdminTitle; kind: Kind; restoring: boolean; onRestore: () => void }) {
  const archived = !!item.deleted_at;
  const published = item.status === 'published';

  return (
    <View style={styles.row}>
      <Pressable
        accessibilityRole="link"
        accessibilityHint={archived ? undefined : 'Abre la edición'}
        disabled={archived}
        onPress={() => router.push({ pathname: '/admin/titulo', params: { tipo: kind, id: String(item.id) } })}
        style={({ pressed }) => [styles.link, pressed && styles.pressed]}
      >
        <Picture uri={item.poster_url} ratio={2 / 3} style={styles.poster} />
        <View style={styles.text}>
          <Text variant="label" numberOfLines={2}>{item.title}</Text>
          <Text variant="small" tone={!archived && published ? 'ok' : 'muted'}>{archived ? 'Archivado' : published ? 'Publicado' : 'Borrador'}</Text>
        </View>
      </Pressable>
      {archived && <Button label="Restaurar" busy={restoring} onPress={onRestore} />}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.page },
  content: { flexGrow: 1, width: '100%', maxWidth: measure + space.xxl, paddingHorizontal: space.lg },
  head: { gap: space.lg, paddingVertical: space.sm, marginBottom: space.lg },
  row: { flexDirection: 'row', alignItems: 'center', gap: space.md, borderTopWidth: 1, borderTopColor: colors.line, paddingVertical: space.md },
  link: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: space.md },
  pressed: { opacity: 0.7 },
  poster: { width: 44 },
  text: { flex: 1 },
});
