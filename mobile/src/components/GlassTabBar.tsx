import { Ionicons } from '@expo/vector-icons';
import { BlurView } from 'expo-blur';
import { GlassView, isLiquidGlassAvailable } from 'expo-glass-effect';
import React, { useEffect, useRef, useState } from 'react';
import { Animated, LayoutChangeEvent, Pressable, StyleSheet, Text, useColorScheme, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { haptic } from '../haptics';
import { colors, gap, palette, spacing, type } from '../theme';

export interface GlassTab {
  key: string;
  label: string;
  icon: keyof typeof Ionicons.glyphMap;
  activeIcon: keyof typeof Ionicons.glyphMap;
  badge?: number;
}

const barHeight = 62;

function barOffset(bottomInset: number): number {
  return Math.max(bottomInset - spacing(1.5), spacing(1.5));
}

export function tabBarClearance(bottomInset: number): number {
  return barOffset(bottomInset) + barHeight + spacing(2);
}

export function GlassTabBar({
  tabs,
  activeKey,
  onSelect,
}: {
  tabs: GlassTab[];
  activeKey: string;
  onSelect: (key: string) => void;
}) {
  const insets = useSafeAreaInsets();
  const scheme = useColorScheme() === 'dark' ? 'dark' : 'light';
  const [width, setWidth] = useState(0);
  const activeIndex = Math.max(0, tabs.findIndex((t) => t.key === activeKey));
  const slot = width > 0 ? (width - spacing(1)) / tabs.length : 0;
  const offset = useRef(new Animated.Value(0)).current;
  const placed = useRef(false);
  const target = spacing(0.5) + activeIndex * slot;

  useEffect(() => {
    if (slot === 0) return;
    if (!placed.current) {
      offset.setValue(target);
      placed.current = true;
      return;
    }
    Animated.spring(offset, {
      toValue: target,
      useNativeDriver: true,
      damping: 18,
      stiffness: 190,
      mass: 0.9,
    }).start();
  }, [offset, slot, target]);

  return (
    <>
      <View style={[styles.band, { height: barOffset(insets.bottom) + barHeight }]} />
      <View
        pointerEvents="box-none"
        style={[
          styles.wrap,
          { bottom: barOffset(insets.bottom), left: insets.left + gap.screen, right: insets.right + gap.screen },
        ]}
      >
        <Material scheme={scheme} style={styles.bar}>
          <View
            accessibilityRole="tablist"
            style={styles.items}
            onLayout={(e: LayoutChangeEvent) => setWidth(e.nativeEvent.layout.width)}
          >
            {slot > 0 && (
              <Animated.View
                pointerEvents="none"
                style={[
                  styles.bubble,
                  {
                    width: slot,
                    backgroundColor: palette[scheme].tabHighlight,
                    transform: [{ translateX: offset }],
                  },
                ]}
              />
            )}
            {tabs.map((tab) => {
              const active = tab.key === activeKey;
              return (
                <Pressable
                  key={tab.key}
                  accessibilityRole="tab"
                  accessibilityLabel={tab.label}
                  accessibilityState={{ selected: active }}
                  onPress={() => {
                    if (!active) haptic.select();
                    onSelect(tab.key);
                  }}
                  style={styles.item}
                >
                  <View>
                    <Ionicons
                      name={active ? tab.activeIcon : tab.icon}
                      size={22}
                      color={active ? palette[scheme].actionInk : palette[scheme].ink}
                    />
                    {tab.badge !== undefined && tab.badge > 0 && (
                      <View style={[styles.badge, { backgroundColor: palette[scheme].red }]}>
                        <Text style={styles.badgeText}>{tab.badge > 99 ? '99+' : tab.badge}</Text>
                      </View>
                    )}
                  </View>
                  <Text
                    numberOfLines={1}
                    style={[
                      styles.label,
                      { color: active ? palette[scheme].actionInk : palette[scheme].inkSoft },
                    ]}
                  >
                    {tab.label}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </Material>
      </View>
    </>
  );
}

function Material({
  scheme,
  style,
  children,
}: {
  scheme: 'light' | 'dark';
  style: object;
  children: React.ReactNode;
}) {
  if (isLiquidGlassAvailable()) {
    return (
      <GlassView glassEffectStyle="regular" isInteractive={false} colorScheme={scheme} style={style}>
        {children}
      </GlassView>
    );
  }

  return (
    <BlurView
      tint="systemChromeMaterial"
      intensity={100}
      style={[style, styles.frosted, { borderColor: palette[scheme].line }]}
    >
      {children}
    </BlurView>
  );
}

const styles = StyleSheet.create({
  wrap: { position: 'absolute' },
  band: { position: 'absolute', left: 0, right: 0, bottom: 0, backgroundColor: colors.canvas },
  bar: { height: barHeight, borderRadius: barHeight / 2, borderCurve: 'continuous', overflow: 'hidden' },
  frosted: { borderWidth: StyleSheet.hairlineWidth },
  items: { flex: 1, flexDirection: 'row', alignItems: 'center', paddingHorizontal: spacing(0.5) },
  bubble: { position: 'absolute', left: 0, top: 5, bottom: 5, borderRadius: (barHeight - 10) / 2, borderCurve: 'continuous' },
  item: { flex: 1, minWidth: 0, height: '100%', alignItems: 'center', justifyContent: 'center', gap: 2 },
  label: { ...type.tabLabel },
  badge: {
    position: 'absolute',
    top: -4,
    right: -12,
    minWidth: 18,
    height: 18,
    borderRadius: 9,
    paddingHorizontal: 4,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgeText: { color: '#FFFFFF', fontSize: 10.5, fontWeight: '700' },
});
