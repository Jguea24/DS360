import { Image, type ImageProps } from 'expo-image';
import { StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import { colors, radius, space } from '@/theme';
import { Text } from './Text';

type Props = {
  uri: string | null;
  /** Se muestra cuando no hay imagen. */
  fallback?: string;
  ratio: number;
  style?: StyleProp<ViewStyle>;
  priority?: ImageProps['priority'];
};

/** Cartel o fotograma con espacio reservado. El texto que lo acompaña ya dice qué es. */
export function Picture({ uri, fallback, ratio, style, priority }: Props) {
  return (
    <View style={[styles.frame, { aspectRatio: ratio }, style]} importantForAccessibility="no-hide-descendants" aria-hidden>
      {uri
        ? <Image source={uri} style={StyleSheet.absoluteFill} contentFit="cover" transition={150} priority={priority} recyclingKey={uri} />
        : !!fallback && <Text variant="label" tone="text2" numberOfLines={4} style={styles.fallback}>{fallback}</Text>}
      <View style={styles.edge} />
    </View>
  );
}

const styles = StyleSheet.create({
  frame: { overflow: 'hidden', borderRadius: radius.control, backgroundColor: colors.raised, justifyContent: 'flex-end' },
  fallback: { padding: space.md },
  edge: { ...StyleSheet.absoluteFill, borderWidth: StyleSheet.hairlineWidth, borderColor: colors.line, borderRadius: radius.control },
});
