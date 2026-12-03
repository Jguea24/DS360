import { useEffect, useState } from 'react';

/** Devuelve el valor cuando deja de cambiar, para no llamar a la API en cada tecla. */
export function useDebounced<T>(value: T, delay = 300): T {
  const [settled, setSettled] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setSettled(value), delay);

    return () => clearTimeout(timer);
  }, [value, delay]);

  return settled;
}
