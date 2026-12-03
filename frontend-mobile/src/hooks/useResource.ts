import { useCallback, useState } from 'react';
import { useFocusEffect } from 'expo-router';
import { errorMessage } from '@/services/api';

type State<T> = { source: unknown; data?: T; error?: string };

/**
 * Pide datos a la API cada vez que la pantalla se muestra y descarta las respuestas que llegan tarde.
 * `load` debe venir de `useCallback`: cuando cambia, se considera otro contenido.
 */
export function useResource<T>(load: () => Promise<T>) {
  const [state, setState] = useState<State<T>>({ source: null });
  const [refreshing, setRefreshing] = useState(false);

  const request = useCallback(() => {
    let active = true;
    const done = load().then(
      (data) => { if (active) setState({ source: load, data }); },
      (issue) => {
        if (active) setState((last) => ({ source: load, data: last.source === load ? last.data : undefined, error: errorMessage(issue) }));
      },
    );

    return { done, cancel: () => { active = false; } };
  }, [load]);

  useFocusEffect(useCallback(() => request().cancel, [request]));

  const refresh = useCallback(() => {
    setRefreshing(true);
    void request().done.finally(() => setRefreshing(false));
  }, [request]);

  const current = state.source === load;

  return {
    data: current ? state.data : undefined,
    error: current ? state.error : undefined,
    loading: !current,
    refreshing,
    refresh,
  };
}
