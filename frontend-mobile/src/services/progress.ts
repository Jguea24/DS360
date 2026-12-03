import 'expo-sqlite/localStorage/install';

/** Punto en el que se quedó cada video, guardado en este dispositivo. */
const keyFor = (video: string) => `cine360:${video}`;

export const progress = {
  get(video: string): number {
    try { return Number(localStorage.getItem(keyFor(video))) || 0; } catch { return 0; }
  },
  save(video: string, seconds: number) {
    try { localStorage.setItem(keyFor(video), String(Math.floor(seconds))); } catch { /* sin espacio: no es grave */ }
  },
};
