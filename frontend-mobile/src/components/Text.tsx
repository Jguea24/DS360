import { StyleSheet, Text as NativeText, type TextProps } from 'react-native';
import { colors, fonts } from '@/theme';

type Props = TextProps & {
  variant?: keyof typeof variants;
  tone?: 'text' | 'text2' | 'muted' | 'accent' | 'onAccent' | 'ok' | 'bad';
};

export function Text({ variant = 'body', tone = 'text', style, ...props }: Props) {
  return <NativeText style={[variants[variant], { color: colors[tone] }, style]} {...props} />;
}

const variants = StyleSheet.create({
  display: { fontFamily: fonts.medium, fontSize: 36, lineHeight: 40, letterSpacing: -0.7 },
  title: { fontFamily: fonts.medium, fontSize: 28, lineHeight: 32, letterSpacing: -0.3 },
  heading: { fontFamily: fonts.medium, fontSize: 20, lineHeight: 28 },
  reading: { fontFamily: fonts.regular, fontSize: 16, lineHeight: 24 },
  body: { fontFamily: fonts.regular, fontSize: 15, lineHeight: 20 },
  label: { fontFamily: fonts.medium, fontSize: 15, lineHeight: 20 },
  small: { fontFamily: fonts.regular, fontSize: 13, lineHeight: 20, fontVariant: ['tabular-nums'] },
});
