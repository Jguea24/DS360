import { useEffect, useState } from 'react';
import { endTime } from '@/utils/format';
import { Text } from './Text';

/** "Si empiezas ahora, termina a las 23:10". */
export function EndsAt({ minutes }: { minutes: number }) {
  const [time, setTime] = useState(() => endTime(minutes * 60));
  useEffect(() => {
    const timer = setInterval(() => setTime(endTime(minutes * 60)), 15000);

    return () => clearInterval(timer);
  }, [minutes]);

  return <Text tone="text2" style={{ fontVariant: ['tabular-nums'] }}>Si empiezas ahora, termina a las {time}</Text>;
}
