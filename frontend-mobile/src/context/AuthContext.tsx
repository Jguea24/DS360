import { createContext, use, useCallback, useEffect, useMemo, useState, type PropsWithChildren } from 'react';
import { ApiError, errorMessage, session, setSessionExpiredHandler } from '@/services/api';
import { auth } from '@/services/auth';
import type { AuthUser, RegisterInput } from '@/types/auth';

type AuthValue = {
  user: AuthUser | null;
  loading: boolean;
  /** No se pudo comprobar la sesión guardada; sigue ahí para el próximo intento. */
  startError: string | null;
  retry: () => void;
  login: (email: string, password: string) => Promise<void>;
  register: (input: RegisterInput) => Promise<void>;
  logout: () => Promise<void>;
};

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: PropsWithChildren) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [loading, setLoading] = useState(true);
  const [startError, setStartError] = useState<string | null>(null);
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    setSessionExpiredHandler(() => {
      void session.clear();
      setUser(null);
    });
  }, []);

  useEffect(() => {
    auth.currentUser()
      .then(setUser)
      .catch((issue) => {
        const expired = issue instanceof ApiError && issue.status === 401;
        setStartError(expired ? null : errorMessage(issue));
      })
      .finally(() => setLoading(false));
  }, [attempt]);

  const retry = useCallback(() => {
    setLoading(true);
    setStartError(null);
    setAttempt((current) => current + 1);
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    setUser(await auth.login(email, password));
  }, []);

  const register = useCallback(async (input: RegisterInput) => {
    await auth.register(input);
    setUser(await auth.login(input.email, input.password));
  }, []);

  const logout = useCallback(async () => {
    await auth.logout();
    setUser(null);
  }, []);

  const value = useMemo(
    () => ({ user, loading, startError, retry, login, register, logout }),
    [user, loading, startError, retry, login, register, logout],
  );

  return <AuthContext value={value}>{children}</AuthContext>;
}

export function useAuth(): AuthValue {
  const value = use(AuthContext);
  if (!value) throw new Error('useAuth debe usarse dentro de AuthProvider.');

  return value;
}
