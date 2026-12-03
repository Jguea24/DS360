import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';

const isWeb = Platform.OS === 'web';
const API_URL = (
  (isWeb ? process.env.EXPO_PUBLIC_API_URL_WEB : process.env.EXPO_PUBLIC_API_URL_NATIVE)
  ?? 'https://grefa.vivirconubuntu.com/api'
).replace(/\/$/, '');

const TOKEN_KEY = 'ds360_access_token';
const TIMEOUT_MS = 15000;

type Query = Record<string, string | number | undefined>;
type Options = { method?: 'GET' | 'POST' | 'PUT' | 'DELETE'; body?: object; query?: Query };

/** `status` es 0 cuando no hubo respuesta del servidor. */
export class ApiError extends Error {
  constructor(message: string, readonly status: number, readonly fields: Record<string, string[]> = {}) {
    super(message);
  }
}

export function errorMessage(issue: unknown): string {
  return issue instanceof ApiError ? issue.message : 'Algo salió mal. Inténtalo de nuevo.';
}

/** En la web la sesión vive en una cookie; en el teléfono, en un token cifrado. */
export const session = {
  livesInCookie: isWeb,
  getToken: async () => (isWeb ? null : SecureStore.getItemAsync(TOKEN_KEY)),
  saveToken: async (token: string) => { if (!isWeb) await SecureStore.setItemAsync(TOKEN_KEY, token); },
  clear: async () => { if (!isWeb) await SecureStore.deleteItemAsync(TOKEN_KEY); },
  /** Sin token guardado, un teléfono no tiene ninguna sesión que recuperar. */
  mayExist: async () => isWeb || (await session.getToken()) !== null,
};

let onSessionExpired: () => void = () => undefined;

export function setSessionExpiredHandler(handler: () => void) {
  onSessionExpired = handler;
}

/** Laravel pide esta cookie antes de iniciar sesión desde un navegador. */
export async function prepareWebSession(): Promise<void> {
  if (isWeb) await send(`${API_URL.replace(/\/api$/, '')}/sanctum/csrf-cookie`, { headers: { Accept: 'application/json' } });
}

export async function api<T>(path: string, { method = 'GET', body, query }: Options = {}): Promise<T> {
  const token = await session.getToken();
  const headers: Record<string, string> = { Accept: 'application/json' };
  if (body) headers['Content-Type'] = 'application/json';
  if (token) headers.Authorization = `Bearer ${token}`;
  if (isWeb) {
    headers['X-Client-Type'] = 'web';
    const csrf = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1];
    if (csrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(csrf);
  }

  const response = await send(`${API_URL}${path}${queryString(query)}`, {
    method,
    headers,
    body: body && JSON.stringify(body),
  });
  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    if (response.status === 401) onSessionExpired();
    const fields: Record<string, string[]> = payload?.errors ?? {};
    throw new ApiError(Object.values(fields).flat()[0] ?? messageFor(response.status, payload?.message), response.status, fields);
  }
  if (payload === null) throw new ApiError('El servidor respondió algo inesperado. Inténtalo de nuevo.', response.status);

  return payload as T;
}

async function send(url: string, init: RequestInit): Promise<Response> {
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), TIMEOUT_MS);
  try {
    return await fetch(url, { ...init, credentials: 'include', signal: controller.signal });
  } catch {
    throw new ApiError(
      controller.signal.aborted
        ? 'El servidor tardó demasiado en responder. Inténtalo de nuevo.'
        : 'No hay conexión con Cine360. Revisa tu internet e inténtalo de nuevo.',
      0,
    );
  } finally {
    clearTimeout(timeout);
  }
}

function queryString(query: Query = {}): string {
  const pairs = Object.entries(query)
    .filter(([, value]) => value !== undefined && value !== '')
    .map(([key, value]) => `${key}=${encodeURIComponent(String(value))}`);

  return pairs.length ? `?${pairs.join('&')}` : '';
}

function messageFor(status: number, message?: string): string {
  if (status === 401) return 'Tu sesión terminó. Inicia sesión de nuevo.';
  if (status === 404) return 'Este contenido ya no está disponible.';
  if (status === 429) return 'Demasiados intentos. Espera un minuto y vuelve a probar.';
  if (status >= 500) return 'El servidor tuvo un problema. Inténtalo de nuevo en unos minutos.';

  return message || 'No se pudo completar la acción.';
}
