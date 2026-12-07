import React, { useState } from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, ExerciseItem, MistakeItem, ProgressStats } from '../api/client';
import { PrimaryAction, SecondaryAction, SectionKicker, TagPill } from '../components/flat/FlatControls';
import { tabBarClearance } from '../components/GlassTabBar';
import { uiStrings } from '../i18n';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';

export function MistakesScreen({
  mistakes,
  progress,
  learningLanguage,
  loading,
  onRefresh,
  onStartMistakesReview,
}: {
  mistakes: MistakeItem[];
  progress: ProgressStats | null;
  learningLanguage: string;
  loading: boolean;
  onRefresh: () => void;
  onStartMistakesReview: (exercises: ExerciseItem[]) => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);
  const [launching, setLaunching] = useState(false);
  const [generating, setGenerating] = useState(false);
  const [statusMessage, setStatusMessage] = useState<string | null>(null);

  const handleReviewMistakes = async () => {
    setLaunching(true);
    setStatusMessage(null);
    try {
      const result = await api.nextPractice({ mistakesOnly: true, limit: 6 });
      if (result.exercises.length > 0) {
        onStartMistakesReview(result.exercises);
      } else {
        setStatusMessage('Aucune erreur à réviser pour le moment.');
      }
    } catch {
      setStatusMessage('Impossible de lancer la révision.');
    } finally {
      setLaunching(false);
    }
  };

  const handleGenerateMore = async () => {
    setGenerating(true);
    setStatusMessage(null);
    try {
      const res = await api.generateMore();
      setStatusMessage(
        res.queued
          ? 'Nouvelles phrases en cours de création sur ton serveur.'
          : 'Une génération est déjà en cours sur ton serveur.',
      );
    } catch {
      setStatusMessage('Impossible de lancer la génération sur le serveur.');
    } finally {
      setGenerating(false);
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
        <SectionKicker label={t.mistakesKicker} />
        <Text style={styles.pageTitle}>{t.mistakesTitle}</Text>
        <Text style={styles.subtitle}>{t.mistakesSubtitle}</Text>
      </View>

      {progress && (
        <View style={styles.statsRow}>
          <View style={[styles.statBox, { borderColor: pal.line }]}>
            <Text style={styles.statValue}>{progress.streak_days}</Text>
            <Text style={styles.statLabel}>{t.daysLabel}</Text>
          </View>
          <View style={[styles.statBox, { borderColor: pal.line }]}>
            <Text style={[styles.statValue, { color: pal.green }]}>{progress.total_mastered}</Text>
            <Text style={styles.statLabel}>{t.masteredLabel}</Text>
          </View>
          <View style={[styles.statBox, { borderColor: pal.line }]}>
            <Text style={[styles.statValue, { color: pal.amber }]}>{progress.missed_due_count}</Text>
            <Text style={styles.statLabel}>{t.toReviewLabel}</Text>
          </View>
        </View>
      )}

      <View style={styles.actionStack}>
        {mistakes.length > 0 && (
          <PrimaryAction
            label={launching ? t.loadingSession : t.reviewMistakes}
            icon="refresh"
            disabled={launching}
            onPress={() => void handleReviewMistakes()}
          />
        )}
        <SecondaryAction
          label={generating ? t.generating : t.generateNew}
          icon="sparkles-outline"
          disabled={generating}
          onPress={() => void handleGenerateMore()}
        />
        {statusMessage && <Text style={styles.statusNote}>{statusMessage}</Text>}
      </View>

      {mistakes.length === 0 ? (
        <View style={[styles.card, { borderColor: pal.line }]}>
          <TagPill label={t.allClean} tone="green" />
          <Text style={styles.emptyTitle}>{t.noMistakesTitle}</Text>
          <Text style={styles.supportText}>{t.noMistakesBody}</Text>
        </View>
      ) : (
        mistakes.map((item) => (
          <View key={item.exercise_id} style={[styles.card, { borderColor: pal.line }]}>
            <View style={styles.pillRow}>
              <TagPill label={item.category} tone="blue" />
              {item.verb_infinitive && <TagPill label={item.verb_infinitive} tone="amber" />}
            </View>
            <Text style={styles.fullSentence}>{item.full_sentence}</Text>
            <View style={styles.answerRow}>
              <Text style={[styles.correctAnswer, { color: pal.green }]}>
                {t.correctAnswerPrefix}{item.missing_word}
              </Text>
              {item.last_chosen_option && item.last_chosen_option !== item.missing_word && (
                <Text style={[styles.wrongAnswer, { color: pal.red }]}>
                  {t.yourChoicePrefix}{item.last_chosen_option}
                </Text>
              )}
            </View>
            <Text style={styles.explanation}>{item.explanation_fr}</Text>
          </View>
        ))
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  content: { paddingHorizontal: gap.screen, gap: gap.group },
  pageTitle: { ...type.hero, marginTop: 2 },
  subtitle: { ...type.support, marginTop: 4 },
  statsRow: { flexDirection: 'row', gap: gap.stack },
  statBox: {
    flex: 1,
    backgroundColor: colors.paper,
    borderRadius: radius.control,
    borderWidth: 1.5,
    paddingVertical: spacing(1.75),
    paddingHorizontal: spacing(1),
    alignItems: 'center',
    gap: 2,
  },
  statValue: { ...type.title },
  statLabel: { ...type.footnote, fontWeight: '600' },
  actionStack: { gap: gap.stack },
  statusNote: { ...type.footnote, color: colors.actionInk, fontWeight: '600' },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.stack,
  },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  fullSentence: { ...type.cardTitle },
  answerRow: { gap: 2 },
  correctAnswer: { ...type.detail, fontWeight: '700' },
  wrongAnswer: { ...type.footnote, fontWeight: '600' },
  explanation: { ...type.support },
  emptyTitle: { ...type.cardTitle },
  supportText: { ...type.support },
});
