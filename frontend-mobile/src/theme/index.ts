/** Valores de diseño compartidos con la web de Cine360. Ninguna pantalla define colores propios. */
export const colors = {
  deep: '#0f0f10',
  page: '#141415',
  card: '#19191b',
  raised: '#232325',
  pressed: '#2d2d30',
  line: 'rgba(237, 237, 237, 0.09)',
  lineStrong: 'rgba(237, 237, 237, 0.38)',
  text: '#ededed',
  text2: '#b0b0b5',
  muted: '#929298',
  accent: '#ff6a4d',
  onAccent: '#1d0a05',
  ok: '#4cc38a',
  bad: '#ff8589',
} as const;

/** Múltiplos de 4. */
export const space = { xs: 4, sm: 8, md: 12, lg: 16, xl: 24, xxl: 32, huge: 48 } as const;

export const radius = { control: 8, card: 12 } as const;

export const fonts = {
  regular: 'InstrumentSans_400Regular',
  medium: 'InstrumentSans_500Medium',
  semibold: 'InstrumentSans_600SemiBold',
} as const;

export const icon = { size: 20, strokeWidth: 1.5 } as const;

/** Altura mínima de todo lo que se puede tocar. */
export const touch = 48;

/** Ancho máximo de lectura y de formularios en tabletas. */
export const measure = 640;
