import { useEffect, useRef, useState } from 'react';
import { StyleSheet, View, useWindowDimensions } from 'react-native';
import { useEvent, useEventListener } from 'expo';
import { router } from 'expo-router';
import { VideoView, useVideoPlayer, type VideoPlayer, type VideoSource } from 'expo-video';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { progress } from '@/services/progress';
import { colors, space } from '@/theme';
import type { PlaybackSource } from '@/types/catalog';
import { endTime } from '@/utils/format';
import { parseSubtitles, type Cue } from '@/utils/subtitles';
import { Button } from './Button';
import { Chips } from './Chips';
import { Message } from './Feedback';
import { BackButton, Header } from './Screen';
import { Text } from './Text';

type Props = {
  /** Identifica el video para recordar dónde se quedó. */
  video: string;
  series?: string;
  sources: PlaybackSource[];
  title: string;
  context?: string;
  next?: { id: string; title: string };
};

const languages: Record<string, string> = { es: 'Español', en: 'Inglés', fr: 'Francés' };

const versionLabel = ({ language_code: code, quality }: PlaybackSource, index: number) => (
  [code && (languages[code] ?? code), quality].filter(Boolean).join(' · ') || `Versión ${index + 1}`
);

const toVideoSource = ({ source_url: uri, format }: PlaybackSource): VideoSource => (
  { uri, contentType: format === 'hls' || /\.m3u8(\?|$)/i.test(uri) ? 'hls' : 'auto' }
);

export function Player({ video, series, sources: initial, title, context, next }: Props) {
  const { width, height } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  // Los enlaces se renuevan al volver a la pantalla; el video en curso sigue con los suyos.
  const [sources] = useState(initial);
  const [version, setVersion] = useState(0);
  const source = sources[version];

  const [resumeAt] = useState(() => progress.get(video));
  const [firstSource] = useState(() => toVideoSource(sources[0]));
  const player = useVideoPlayer(firstSource, (created) => {
    created.timeUpdateEventInterval = 0.5;
    created.play();
  });
  // Punto en el que debe seguir el video que se está cargando.
  const startAt = useRef<number | null>(resumeAt);
  useEventListener(player, 'statusChange', ({ status: current }) => {
    if (current !== 'readyToPlay' || startAt.current === null) return;
    player.seekBy(startAt.current);
    player.play();
    startAt.current = null;
  });
  const { status } = useEvent(player, 'statusChange', { status: player.status });
  const remaining = useSavedProgress(player, video);

  const changeVersion = async (index: number) => {
    startAt.current = player.currentTime;
    setVersion(index);
    await player.replaceAsync(toVideoSource(sources[index]));
  };

  // Tumbado, el video ocupa toda la pantalla y solo queda el botón para volver.
  const immersive = width > height && height < 600;

  return (
    <View style={styles.screen}>
      {!immersive && <Header title={title} />}
      <View style={styles.stage}>
        {status === 'error'
          ? <Message text="No se pudo reproducir este video. Vuelve a abrirlo o prueba otra versión." />
          : (
            <View style={immersive ? styles.fill : [styles.frame, { maxHeight: height * 0.7 }]}>
              <VideoView
                player={player}
                style={styles.fill}
                contentFit="contain"
                accessibilityLabel={title}
                // En la pantalla completa del sistema no se pueden dibujar los subtítulos.
                fullscreenOptions={{ enable: !source.subtitle_url && !immersive, orientation: 'landscape' }}
              />
              {!!source.subtitle_url && <Subtitles key={source.subtitle_url} url={source.subtitle_url} player={player} />}
            </View>
          )}
      </View>
      {immersive ? <View style={[styles.back, { top: insets.top + space.sm, left: insets.left + space.sm }]}><BackButton /></View> : (
        <View style={[styles.footer, { paddingBottom: insets.bottom + space.lg }]}>
          {!!context && <Text tone="text2">{context}</Text>}
          {remaining !== null && <Text tone="text2" style={styles.time}>Termina a las {endTime(remaining)}</Text>}
          {sources.length > 1 && (
            <Chips
              label="Versión"
              value={version}
              onChange={(index) => { void changeVersion(index); }}
              options={sources.map((item, value) => ({ value, label: versionLabel(item, value) }))}
            />
          )}
          {next && (
            <Button
              label={`Siguiente: ${next.title}`}
              onPress={() => router.replace({ pathname: '/ver/[tipo]/[id]', params: { tipo: 'episodio', id: next.id, serie: series } })}
            />
          )}
        </View>
      )}
    </View>
  );
}

/** Guarda la posición cada pocos segundos y devuelve cuántos segundos faltan. */
function useSavedProgress(player: VideoPlayer, video: string): number | null {
  const [saved, setSaved] = useState(-5);
  const [remaining, setRemaining] = useState<number | null>(null);

  useEventListener(player, 'timeUpdate', ({ currentTime }) => {
    if (!player.duration || Math.abs(currentTime - saved) < 5) return;
    const left = player.duration - currentTime;
    setSaved(currentTime);
    setRemaining(left);
    // Casi terminado cuenta como visto: la próxima vez empieza desde el principio.
    progress.save(video, left > 30 ? currentTime : 0);
  });
  useEventListener(player, 'playToEnd', () => progress.save(video, 0));

  return remaining;
}

function Subtitles({ url, player }: { url: string; player: VideoPlayer }) {
  const [cues, setCues] = useState<Cue[]>([]);
  const [time, setTime] = useState(0);
  useEventListener(player, 'timeUpdate', ({ currentTime }) => setTime(currentTime));

  useEffect(() => {
    let active = true;
    fetch(url)
      .then((response) => (response.ok ? response.text() : ''))
      .then((file) => { if (active) setCues(parseSubtitles(file)); })
      .catch(() => undefined);

    return () => { active = false; };
  }, [url]);

  const text = cues.filter(({ start, end }) => time >= start && time < end).map((cue) => cue.text).join('\n');

  return text ? <View style={styles.subtitles}><Text variant="reading" style={styles.subtitle}>{text}</Text></View> : null;
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.deep },
  stage: { flex: 1, justifyContent: 'center' },
  frame: { width: '100%', aspectRatio: 16 / 9, alignSelf: 'center' },
  fill: { width: '100%', height: '100%' },
  back: { position: 'absolute' },
  footer: { gap: space.md, paddingHorizontal: space.lg, paddingTop: space.lg },
  time: { fontVariant: ['tabular-nums'] },
  subtitles: { position: 'absolute', left: space.lg, right: space.lg, bottom: space.huge, alignItems: 'center', pointerEvents: 'none' },
  subtitle: { paddingHorizontal: space.sm, textAlign: 'center', backgroundColor: 'rgba(15, 15, 16, 0.75)' },
});
