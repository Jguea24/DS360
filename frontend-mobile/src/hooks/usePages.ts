import { useCallback, useRef, useState } from 'react';
import { useFocusEffect } from 'expo-router';
import { errorMessage } from '@/services/api';
import type { Page } from '@/types/catalog';

type State<T> = { source: unknown; items: T[]; page: number; lastPage: number; error?: string };

/** Lista paginada de la API. `load` debe venir de `useCallback`: cuando cambia, la lista empieza de nuevo. */
export function usePages<T extends { id: number }>(load: (page: number) => Promise<Page<T>>) {
  const [state, setState] = useState<State<T>>({ source: null, items: [], page: 0, lastPage: 0 });
  const [refreshing, setRefreshing] = useState(false);
  const turn = useRef(0);
  const busy = useRef(false);

  const request = useCallback(async (page: number) => {
    const mine = ++turn.current;
    busy.current = true;
    try {
      const result = await load(page);
      if (mine !== turn.current) return;
      setState((last) => {
        const before = page > 1 ? last.items : [];
        const known = new Set(before.map((item) => item.id));

        return {
          source: load,
          items: [...before, ...result.data.filter((item) => !known.has(item.id))],
          page,
          lastPage: result.last_page,
        };
      });
    } catch (issue) {
      if (mine !== turn.current) return;
      setState((last) => ({ ...(last.source === load ? last : { items: [], page: 0, lastPage: 0 }), source: load, error: errorMessage(issue) }));
    } finally {
      if (mine === turn.current) busy.current = false;
    }
  }, [load]);

  useFocusEffect(useCallback(() => {
    void request(1);

    return () => { turn.current++; busy.current = false; };
  }, [request]));

  const refresh = useCallback(() => {
    setRefreshing(true);
    void request(1).finally(() => setRefreshing(false));
  }, [request]);

  const current = state.source === load;
  const more = useCallback(() => {
    if (current && !busy.current && !state.error && state.page < state.lastPage) void request(state.page + 1);
  }, [current, request, state]);

  return {
    items: current ? state.items : [],
    error: current ? state.error : undefined,
    loading: !current,
    hasMore: current && !state.error && state.page < state.lastPage,
    refreshing,
    refresh,
    more,
  };
}
