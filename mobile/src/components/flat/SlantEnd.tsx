import { Ionicons } from '@expo/vector-icons';
import React from 'react';
import { ColorValue, StyleSheet, View } from 'react-native';

import { colors } from '../../theme';

const SLANT = 19 / 58;
const SLANT_CLEAR = 4;

export const RIBBON = 74;
export const RIBBON_ROOM = RIBBON + 12;

export type TapEndTone = 'paper' | 'action' | 'night' | 'green' | 'red';

export function SlantEnd({
  height,
  color,
  children,
}: {
  height: number;
  color: ColorValue;
  children?: React.ReactNode;
}) {
  const [laidOut, setLaidOut] = React.useState(0);
  const tall = Math.max(height, laidOut);
  const middle = RIBBON - (height * SLANT) / 2;
  const run = Math.max(
    height * SLANT,
    Math.min(tall * SLANT, 2 * (RIBBON_ROOM - SLANT_CLEAR - middle), 2 * (middle - SLANT_CLEAR)),
  );
  const lean = `${(Math.atan(run / tall) * 180) / Math.PI}deg`;
  const overshoot = 40;

  return (
    <>
      <View
        pointerEvents="none"
        onLayout={(event) => setLaidOut(Math.round(event.nativeEvent.layout.height * 100) / 100)}
        style={[
          styles.slantFill,
          { right: -overshoot, width: middle + overshoot, backgroundColor: color, transform: [{ skewX: lean }] },
        ]}
      />
      <View pointerEvents="none" style={[styles.slantContent, { width: middle - 4 }]}>
        {children}
      </View>
    </>
  );
}

export function TapEnd({
  height,
  tone = 'paper',
  icon,
  children,
}: {
  height: number;
  tone?: TapEndTone;
  icon?: keyof typeof Ionicons.glyphMap | null;
  children?: React.ReactNode;
}) {
  const fill =
    tone === 'action'
      ? colors.actionEnd
      : tone === 'night'
        ? colors.nightEnd
        : tone === 'green'
          ? colors.greenPlateEnd
          : tone === 'red'
            ? colors.redSoft
            : colors.paperKey;

  const ink =
    tone === 'paper'
      ? colors.ink
      : tone === 'red'
        ? colors.redDeep
        : colors.inkInverse;

  return (
    <SlantEnd height={height} color={fill}>
      {children ?? (icon ? <Ionicons name={icon} size={18} color={ink as string} /> : null)}
    </SlantEnd>
  );
}

const styles = StyleSheet.create({
  slantFill: { position: 'absolute', top: 0, bottom: 0 },
  slantContent: { position: 'absolute', top: 0, bottom: 0, right: 0, alignItems: 'center', justifyContent: 'center' },
});
