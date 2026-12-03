import type { AuthUser, RegisterInput } from '@/types/auth';
import { api, ApiError, prepareWebSession, session } from './api';

export const auth = {
  async login(email: string, password: string): Promise<AuthUser> {
    await prepareWebSession();
    const result = await api<{ token?: string; user: AuthUser }>('/login', { method: 'POST', body: { email, password } });
    if (result.token) await session.saveToken(result.token);

    return result.user;
  },

  async register(input: RegisterInput): Promise<void> {
    await prepareWebSession();
    await api('/register', { method: 'POST', body: input });
  },

  async currentUser(): Promise<AuthUser | null> {
    return (await session.mayExist()) ? (await api<{ user: AuthUser }>('/user')).user : null;
  },

  async logout(): Promise<void> {
    try {
      await api('/logout', { method: 'POST' });
    } catch (issue) {
      // En el teléfono basta con borrar el token. En la web solo el servidor puede cerrar la sesión.
      if (session.livesInCookie && !(issue instanceof ApiError && issue.status === 401)) throw issue;
    }
    await session.clear();
  },
};
