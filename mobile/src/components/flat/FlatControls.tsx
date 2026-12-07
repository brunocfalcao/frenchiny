import { Ionicons } from '@expo/vector-icons';
import React from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';

import { haptic } from '../../haptics';
import { getLanguageMeta, uiStrings } from '../../i18n';
import { colors, gap, radius, spacing, tap, type, usePalette } from '../../theme';
import { RIBBON_ROOM, TapEnd } from './SlantEnd';

export function PrimaryAction({
  label,
  icon = 'arrow-forward',
  disabled = false,
  onPress,
}: {
  label: string;
  icon?: keyof typeof Ionicons.glyphMap;
  disabled?: boolean;
  onPress: () => void;
}) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      disabled={disabled}
      onPress={() => {
        haptic.tap();
        onPress();
      }}
      style={({ pressed }) => [
        styles.primaryAction,
        disabled && styles.disabled,
        pressed && !disabled && styles.pressed,
      ]}
    >
      <Text style={styles.primaryLabel}>{label}</Text>
      <TapEnd height={tap.comfortable} tone="action" icon={icon} />
    </Pressable>
  );
}

export function SecondaryAction({
  label,
  icon = 'sparkles-outline',
  disabled = false,
  onPress,
}: {
  label: string;
  icon?: keyof typeof Ionicons.glyphMap;
  disabled?: boolean;
  onPress: () => void;
}) {
  const pal = usePalette();

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      disabled={disabled}
      onPress={() => {
        haptic.tap();
        onPress();
      }}
      style={({ pressed }) => [
        styles.secondaryAction,
        { borderColor: pal.line },
        disabled && styles.disabled,
        pressed && !disabled && styles.pressed,
      ]}
    >
      <Text style={styles.secondaryLabel}>{label}</Text>
      <TapEnd height={tap.minimum} tone="paper" icon={icon} />
    </Pressable>
  );
}

export type ChoiceState = 'idle' | 'correct' | 'wrong' | 'dimmed';

export function ChoiceCard({
  letter,
  label,
  state,
  disabled,
  onPress,
}: {
  letter: string;
  label: string;
  state: ChoiceState;
  disabled: boolean;
  onPress: () => void;
}) {
  const pal = usePalette();

  const backgroundColor =
    state === 'correct'
      ? pal.greenSoft
      : state === 'wrong'
        ? pal.redSoft
        : pal.paper;

  const borderColor =
    state === 'correct'
      ? pal.green
      : state === 'wrong'
        ? pal.red
        : pal.line;

  const badgeBg =
    state === 'correct'
      ? pal.green
      : state === 'wrong'
        ? pal.red
        : pal.paperWarm;

  const badgeTextColor =
    state === 'correct' || state === 'wrong'
      ? pal.inkInverse
      : pal.ink;

  const endTone = state === 'correct' ? 'green' : state === 'wrong' ? 'red' : 'paper';
  const endIcon: keyof typeof Ionicons.glyphMap | null =
    state === 'correct'
      ? 'checkmark'
      : state === 'wrong'
        ? 'close'
        : 'chevron-forward';

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      disabled={disabled}
      onPress={() => {
        haptic.select();
        onPress();
      }}
      style={({ pressed }) => [
        styles.choiceCard,
        { backgroundColor, borderColor },
        state === 'dimmed' && styles.choiceDimmed,
        pressed && !disabled && styles.pressed,
      ]}
    >
      <View style={[styles.letterBadge, { backgroundColor: badgeBg }]}>
        <Text style={[styles.letterText, { color: badgeTextColor }]}>{letter}</Text>
      </View>
      <Text style={styles.choiceLabel}>{label}</Text>
      <TapEnd height={tap.comfortable} tone={endTone} icon={endIcon} />
    </Pressable>
  );
}

export function TagPill({
  label,
  tone = 'neutral',
}: {
  label: string;
  tone?: 'neutral' | 'blue' | 'green' | 'amber' | 'night';
}) {
  const pal = usePalette();

  const bg =
    tone === 'blue'
      ? pal.actionSoft
      : tone === 'green'
        ? pal.greenSoft
        : tone === 'amber'
          ? pal.amberSoft
          : tone === 'night'
            ? pal.nightCard
            : pal.paperWarm;

  const fg =
    tone === 'blue'
      ? pal.actionInk
      : tone === 'green'
        ? pal.green
        : tone === 'amber'
          ? pal.amberInk
          : tone === 'night'
            ? pal.inkInverse
            : pal.inkSoft;

  return (
    <View style={[styles.pill, { backgroundColor: bg }]}>
      <Text style={[styles.pillText, { color: fg }]}>{label}</Text>
    </View>
  );
}

export function SectionKicker({ label }: { label: string }) {
  return <Text style={styles.kicker}>{label}</Text>;
}

export function LanguageSwitch({
  showingFallback,
  learningLanguage = 'fr',
  fallbackLanguage = 'en',
  loading = false,
  onToggle,
}: {
  showingFallback: boolean;
  learningLanguage?: string;
  fallbackLanguage?: string;
  loading?: boolean;
  onToggle: () => void;
}) {
  const pal = usePalette();
  const learningMeta = getLanguageMeta(learningLanguage);
  const fallbackMeta = getLanguageMeta(fallbackLanguage);
  const label = loading
    ? uiStrings(learningLanguage).translating
    : showingFallback
      ? learningMeta.nativeName
      : fallbackMeta.nativeName;

  return (
    <Pressable
      accessibilityRole="switch"
      accessibilityLabel={label}
      accessibilityState={{ checked: showingFallback }}
      disabled={loading}
      hitSlop={8}
      onPress={() => {
        haptic.select();
        onToggle();
      }}
      style={({ pressed }) => [
        styles.langSwitch,
        {
          backgroundColor: showingFallback ? pal.actionSoft : pal.paperWarm,
          borderColor: showingFallback ? pal.actionFace : pal.line,
        },
        loading && styles.disabled,
        pressed && styles.pressed,
      ]}
    >
      {loading ? (
        <ActivityIndicator size="small" color={pal.actionInk} />
      ) : (
        <Ionicons
          name="language-outline"
          size={15}
          color={showingFallback ? pal.actionInk : pal.inkSoft}
        />
      )}
      <Text
        style={[
          styles.langSwitchLabel,
          { color: showingFallback ? pal.actionInk : pal.ink },
        ]}
      >
        {label}
      </Text>
    </Pressable>
  );
}

export function SpeakButton({
  state,
  lang = 'fr',
  onPress,
}: {
  state: 'idle' | 'loading' | 'playing';
  lang?: string;
  onPress: () => void;
}) {
  const pal = usePalette();
  const active = state !== 'idle';
  const copy = uiStrings(lang);
  const label = state === 'loading' ? copy.audioLoading : state === 'playing' ? copy.stop : copy.listen;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={state === 'playing' ? 'Arrêter la lecture' : 'Écouter la phrase'}
      hitSlop={8}
      onPress={() => {
        haptic.select();
        onPress();
      }}
      style={({ pressed }) => [
        styles.langSwitch,
        {
          backgroundColor: active ? pal.actionSoft : pal.paperWarm,
          borderColor: active ? pal.actionFace : pal.line,
        },
        pressed && styles.pressed,
      ]}
    >
      {state === 'loading' ? (
        <ActivityIndicator size="small" color={pal.actionInk} />
      ) : (
        <Ionicons
          name={state === 'playing' ? 'stop-circle-outline' : 'volume-high-outline'}
          size={16}
          color={active ? pal.actionInk : pal.inkSoft}
        />
      )}
      <Text
        style={[
          styles.langSwitchLabel,
          { color: active ? pal.actionInk : pal.ink },
        ]}
      >
        {label}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  primaryAction: {
    minHeight: tap.comfortable,
    borderRadius: radius.control,
    backgroundColor: colors.actionFace,
    overflow: 'hidden',
    justifyContent: 'center',
    paddingLeft: gap.inset,
    paddingRight: RIBBON_ROOM,
    paddingVertical: spacing(1.5),
  },
  primaryLabel: {
    ...type.action,
    color: colors.inkInverse,
  },
  secondaryAction: {
    minHeight: tap.minimum,
    borderRadius: radius.control,
    backgroundColor: colors.paper,
    borderWidth: 1.5,
    overflow: 'hidden',
    justifyContent: 'center',
    paddingLeft: gap.inset,
    paddingRight: RIBBON_ROOM,
    paddingVertical: spacing(1.25),
  },
  secondaryLabel: {
    ...type.label,
    color: colors.ink,
  },
  choiceCard: {
    minHeight: tap.comfortable,
    borderRadius: radius.control,
    borderWidth: 1.5,
    overflow: 'hidden',
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(1.5),
    paddingLeft: spacing(1.5),
    paddingRight: RIBBON_ROOM,
    paddingVertical: spacing(1.5),
  },
  choiceDimmed: {
    opacity: 0.48,
  },
  letterBadge: {
    width: 30,
    height: 30,
    borderRadius: radius.stamp,
    alignItems: 'center',
    justifyContent: 'center',
  },
  letterText: {
    ...type.badge,
  },
  choiceLabel: {
    ...type.heading,
    flex: 1,
  },
  pill: {
    alignSelf: 'flex-start',
    paddingHorizontal: spacing(1.25),
    paddingVertical: spacing(0.5),
    borderRadius: radius.pill,
  },
  pillText: {
    ...type.badge,
  },
  kicker: {
    ...type.kicker,
    color: colors.inkSoft,
  },
  langSwitch: {
    minHeight: 36,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.5),
    paddingVertical: spacing(0.5),
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(0.75),
  },
  langSwitchLabel: {
    ...type.detail,
    fontWeight: '700',
  },
  pressed: {
    opacity: 0.88,
  },
  disabled: {
    opacity: 0.5,
  },
});
