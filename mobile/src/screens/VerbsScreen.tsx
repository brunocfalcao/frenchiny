import { Ionicons } from '@expo/vector-icons';
import React, { useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, ExerciseItem, VerbTrack } from '../api/client';
import { PrimaryAction, SecondaryAction, SectionKicker, TagPill } from '../components/flat/FlatControls';
import { tabBarClearance } from '../components/GlassTabBar';
import { haptic } from '../haptics';
import { uiStrings } from '../i18n';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';

function validIconName(name: string): keyof typeof Ionicons.glyphMap {
  if (name in Ionicons.glyphMap) {
    return name as keyof typeof Ionicons.glyphMap;
  }
  return 'flash-outline';
}

export function VerbsScreen({
  tracks,
  learningLanguage,
  isOffline,
  loading,
  onRefresh,
  onStartVerbSession,
}: {
  tracks: VerbTrack[];
  learningLanguage: string;
  isOffline: boolean;
  loading: boolean;
  onRefresh: () => void;
  onStartVerbSession: (exercises: ExerciseItem[], title: string, category: string) => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);
  const [expandedKey, setExpandedKey] = useState<string | null>(tracks[0]?.key ?? null);
  const [generatingKey, setGeneratingKey] = useState<string | null>(null);
  const [statusByTrack, setStatusByTrack] = useState<Record<string, string>>({});

  React.useEffect(() => {
    setExpandedKey(tracks[0]?.key ?? null);
  }, [learningLanguage, tracks[0]?.key]);

  const handleGenerateMore = async (track: VerbTrack) => {
    if (generatingKey !== null) return;
    setGeneratingKey(track.key);
    setStatusByTrack((prev) => ({ ...prev, [track.key]: '' }));
    try {
      const res = await api.generateMore(track.ai_focus_topic);
      setStatusByTrack((prev) => ({
        ...prev,
        [track.key]: res.queued
          ? 'Nouvelles phrases en cours de création en arrière-plan…'
          : 'Une génération est déjà en cours, tire pour rafraîchir dans quelques secondes.',
      }));
      haptic.success();
    } catch {
      setStatusByTrack((prev) => ({
        ...prev,
        [track.key]: 'Connexion requise pour générer de nouvelles phrases.',
      }));
      haptic.error();
    } finally {
      setGeneratingKey(null);
    }
  };

  return (
    <ScrollView
      style={styles.screen}
      contentContainerStyle={[
        styles.content,
        { paddingTop: insets.top + gap.inset, paddingBottom: tabBarClearance(insets.bottom) },
      ]}
      refreshControl={<RefreshControl refreshing={loading} onRefresh={onRefresh} tintColor={pal.actionFace} />}
      showsVerticalScrollIndicator={false}
    >
      <View>
        <SectionKicker label={t.verbsKicker} />
        <Text style={styles.pageTitle}>{t.verbsTitle}</Text>
        <Text style={styles.subtitle}>{t.verbsSubtitle}</Text>
      </View>

      {tracks.length === 0 ? (
        <View style={[styles.card, { borderColor: pal.line }]}>
          <Text style={styles.emptyTitle}>Chargement des parcours…</Text>
          <Text style={styles.supportText}>Tire vers le bas pour synchroniser les fiches de verbes.</Text>
        </View>
      ) : (
        tracks.map((track) => {
          const isExpanded = expandedKey === track.key;
          const accentBg =
            track.accent === 'green'
              ? pal.greenSoft
              : track.accent === 'amber'
                ? pal.amberSoft
                : pal.actionSoft;
          const accentFg =
            track.accent === 'green'
              ? pal.green
              : track.accent === 'amber'
                ? pal.amberInk
                : pal.actionInk;
          const ratio = Math.min(
            100,
            Math.round((track.mastered_count / Math.max(1, track.total_exercises)) * 100),
          );
          const statusMsg = statusByTrack[track.key];

          return (
            <View key={track.key} style={[styles.card, { borderColor: pal.line }]}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={`Ouvrir le mémo ${track.title_fr}`}
                onPress={() => {
                  haptic.select();
                  setExpandedKey(isExpanded ? null : track.key);
                }}
                style={styles.cardHeader}
              >
                <View style={[styles.iconBadge, { backgroundColor: accentBg }]}>
                  <Ionicons name={validIconName(track.icon)} size={22} color={accentFg} />
                </View>

                <View style={styles.headerTextCol}>
                  <View style={styles.headerTopRow}>
                    <TagPill label={track.level} tone={track.accent} />
                    {track.due_count > 0 && (
                      <TagPill label={`${track.due_count} à revoir`} tone="amber" />
                    )}
                  </View>
                  <Text style={styles.trackTitle}>{track.title_fr}</Text>
                  <Text style={styles.trackSubtitle}>{track.subtitle_fr}</Text>
                </View>

                <Ionicons
                  name={isExpanded ? 'chevron-up' : 'chevron-down'}
                  size={20}
                  color={pal.inkSoft}
                />
              </Pressable>

              <View style={styles.progressRow}>
                <View style={styles.progressTrack}>
                  <View
                    style={[
                      styles.progressFill,
                      {
                        width: `${Math.max(ratio, track.mastered_count > 0 ? 8 : 0)}%`,
                        backgroundColor: accentFg,
                      },
                    ]}
                  />
                </View>
                <Text style={styles.progressLabel}>
                  {t.masteredOf(track.mastered_count, track.total_exercises)}
                </Text>
              </View>

              {isExpanded && (
                <View style={styles.memoSection}>
                  <View style={[styles.ruleBox, { backgroundColor: pal.paperWarm }]}>
                    <Text style={styles.ruleTitle}>{track.rule_title_fr}</Text>
                    <Text style={styles.ruleSummary}>{track.rule_summary_fr}</Text>
                  </View>

                  <View style={styles.patternsList}>
                    {track.patterns.map((pattern, idx) => (
                      <View
                        key={idx}
                        style={[styles.patternRow, { borderColor: pal.line, backgroundColor: pal.canvas }]}
                      >
                        <View style={styles.patternTop}>
                          <Text style={[styles.patternTrigger, { color: accentFg }]}>{pattern.trigger}</Text>
                          <View style={[styles.highlightPill, { backgroundColor: accentBg }]}>
                            <Text style={[styles.highlightText, { color: accentFg }]}>{pattern.highlight}</Text>
                          </View>
                        </View>
                        <Text style={styles.patternExample}>{pattern.example}</Text>
                      </View>
                    ))}
                  </View>

                  <View style={[styles.trapBox, { backgroundColor: pal.amberSoft, borderColor: pal.amber }]}>
                    <View style={styles.trapHead}>
                      <Ionicons name="warning-outline" size={16} color={pal.amberInk} />
                      <Text style={[styles.trapTitle, { color: pal.amberInk }]}>{t.watchTrap}</Text>
                    </View>
                    <Text style={styles.trapBody}>{track.trap_fr}</Text>
                  </View>
                </View>
              )}

              <View style={styles.actionsWrap}>
                <PrimaryAction
                  label={t.trainPhrases(track.exercises.length)}
                  icon="play"
                  disabled={track.exercises.length === 0}
                  onPress={() => onStartVerbSession(track.exercises, track.title_fr, track.key)}
                />
                {!isOffline && (
                  <SecondaryAction
                    label={generatingKey === track.key ? t.generating : t.generateMoreTopic}
                    icon="sparkles-outline"
                    disabled={generatingKey !== null}
                    onPress={() => void handleGenerateMore(track)}
                  />
                )}
              </View>

              {statusMsg ? (
                <Text style={[styles.statusText, { color: pal.actionInk }]}>{statusMsg}</Text>
              ) : null}
            </View>
          );
        })
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  content: { paddingHorizontal: gap.screen, gap: gap.group },
  pageTitle: { ...type.hero, marginTop: 2 },
  subtitle: { ...type.support, marginTop: 4 },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.heading,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: spacing(1.5),
  },
  iconBadge: {
    width: 44,
    height: 44,
    borderRadius: radius.control,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  headerTextCol: { flex: 1, gap: 4 },
  headerTopRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  trackTitle: { ...type.cardTitle, marginTop: 2 },
  trackSubtitle: { ...type.footnote },
  progressRow: { gap: spacing(0.75) },
  progressTrack: {
    height: 7,
    borderRadius: radius.pill,
    backgroundColor: colors.paperWarm,
    overflow: 'hidden',
  },
  progressFill: { height: '100%', borderRadius: radius.pill },
  progressLabel: { ...type.footnote, fontWeight: '600' },

  memoSection: { gap: gap.heading },
  ruleBox: {
    borderRadius: radius.control,
    padding: spacing(1.5),
    gap: spacing(0.5),
  },
  ruleTitle: { ...type.heading, fontSize: 16 },
  ruleSummary: { ...type.detail, color: colors.inkSoft },
  patternsList: { gap: spacing(1) },
  patternRow: {
    borderRadius: radius.control,
    borderWidth: 1,
    padding: spacing(1.25),
    gap: spacing(0.5),
  },
  patternTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    flexWrap: 'wrap',
    gap: spacing(0.75),
  },
  patternTrigger: { ...type.detail, fontWeight: '700' },
  highlightPill: {
    paddingHorizontal: spacing(1),
    paddingVertical: 2,
    borderRadius: radius.pill,
  },
  highlightText: { fontSize: 12, fontWeight: '700' },
  patternExample: { ...type.detail, color: colors.ink },

  trapBox: {
    borderRadius: radius.control,
    borderWidth: 1.5,
    padding: spacing(1.25),
    gap: spacing(0.5),
  },
  trapHead: { flexDirection: 'row', alignItems: 'center', gap: spacing(0.5) },
  trapTitle: { ...type.footnote, fontWeight: '700', textTransform: 'uppercase' },
  trapBody: { ...type.detail, color: colors.ink },

  actionsWrap: { gap: gap.stack },
  statusText: { ...type.footnote, fontWeight: '600' },
  emptyTitle: { ...type.cardTitle },
  supportText: { ...type.support },
});
