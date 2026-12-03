import { fonts } from '@/theme';
import { Text } from './Text';

export function Wordmark({ size = 20 }: { size?: number }) {
  return (
    <Text accessibilityLabel="Cine360" style={{ fontFamily: fonts.semibold, fontSize: size, lineHeight: size * 1.3 }}>
      CINE<Text tone="accent" style={{ fontFamily: fonts.semibold, fontSize: size, lineHeight: size * 1.3 }}>360</Text>
    </Text>
  );
}
