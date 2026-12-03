import { useId } from 'react';
import { Image } from 'expo-image';
import { StyleSheet, View } from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';
import { colors } from '@/theme';

/** Imagen de fondo que se funde con la página para que el texto de abajo se lea. */
export function Backdrop({ uri }: { uri: string | null }) {
  const id = `fade${useId().replace(/\W/g, '')}`;

  return (
    <View style={styles.fill} importantForAccessibility="no-hide-descendants" aria-hidden>
      {!!uri && <Image source={uri} style={StyleSheet.absoluteFill} contentFit="cover" contentPosition="top" priority="high" transition={200} />}
      <Svg width="100%" height="100%" style={StyleSheet.absoluteFill}>
        <Defs>
          <LinearGradient id={id} x1="0" y1="0" x2="0" y2="1">
            <Stop offset="0" stopColor={colors.page} stopOpacity={0.7} />
            <Stop offset="0.22" stopColor={colors.page} stopOpacity={0.05} />
            <Stop offset="0.4" stopColor={colors.page} stopOpacity={0.1} />
            <Stop offset="0.72" stopColor={colors.page} stopOpacity={0.82} />
            <Stop offset="1" stopColor={colors.page} stopOpacity={1} />
          </LinearGradient>
        </Defs>
        <Rect width="100%" height="100%" fill={`url(#${id})`} />
      </Svg>
    </View>
  );
}

const styles = StyleSheet.create({ fill: { ...StyleSheet.absoluteFill, overflow: 'hidden' } });
