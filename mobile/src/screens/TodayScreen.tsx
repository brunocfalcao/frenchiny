import { Ionicons } from '@expo/vector-icons';
import React, { useMemo, useState } from 'react';
import { ActivityIndicator, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AnswerResponse, api, DailyWord, ExerciseItem, ProgressStats } from '../api/client';
import { ChoiceCard, ChoiceState, LanguageSwitch, PrimaryAction, SecondaryAction, SectionKicker, SpeakButton, TagPill } from '../components/flat/FlatControls';
import { TapEnd } from '../components/flat/SlantEnd';
import { tabBarClearance } from '../components/GlassTabBar';
import { haptic } from '../haptics';
import { enqueuePendingAnswer } from '../offline';
import { playExerciseSpeech, stopSpeech } from '../speech';
import { colors, gap, gloss, radius, spacing, type, usePalette } from '../theme';

const LETTERS = ['A', 'B', 'C'] as const;

export function TodayScreen({
  dailyWord,
  initialExercises,
  progress,
  isOffline,
  loading,
  error,
  onRefresh,
  onProgressUpdated,
  onOfflineAnswerQueued,
  externalSession,
  onClearExternalSession,
}: {
  dailyWord: DailyWord | null;
  initialExercises: ExerciseItem[];
  progress: ProgressStats | null;
  isOffline: boolean;
  loading: boolean;
  error: string | null;
  onRefresh: () => void;
  onProgressUpdated: (next: ProgressStats) => void;
  onOfflineAnswerQueued: (exercise: ExerciseItem, chosen: string, correct: boolean) => void;
  externalSession: ExerciseItem[] | null;
  onClearExternalSession: () => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();

  const [inSession, setInSession] = useState(false);
  const [queue, setQueue] = useState<ExerciseItem[]>([]);
  const [index, setIndex] = useState(0);
  const [submitting, setSubmitting] = useState(false);
  const [answer, setAnswer] = useState<AnswerResponse | null>(null);
  const [sessionScore, setSessionScore] = useState({ total: 0, correct: 0 });
  const [loadingMore, setLoadingMore] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [showEnglish, setShowEnglish] = useState(false);
  const [speechState, setSpeechState] = useState<'idle' | 'loading' | 'playing'>('idle');

  React.useEffect(() => {
    if (externalSession && externalSession.length > 0) {
      setQueue(externalSession);
      setIndex(0);
      setAnswer(null);
      setSubmitError(null);
      setSessionScore({ total: 0, correct: 0 });
      setInSession(true);
      onClearExternalSession();
    }
  }, [externalSession, onClearExternalSession]);

  const current = queue[index] ?? null;
  const sessionFinished = inSession && queue.length > 0 && index >= queue.length;

  React.useEffect(() => {
    setShowEnglish(false);
    stopSpeech();
    setSpeechState('idle');
  }, [current?.id, index, inSession]);

  React.useEffect(() => {
    return () => {
      stopSpeech();
    };
  }, []);

  const handleSpeak = async () => {
    if (!current) return;
    if (speechState !== 'idle') {
      stopSpeech();
      setSpeechState('idle');
      return;
    }

    setSpeechState('loading');
    setSubmitError(null);
    try {
      const mode = answer ? 'full' : 'blank';
      const lang = showEnglish && current.sentence_en ? 'en' : 'fr';
      const started = await playExerciseSpeech(current.id, mode, lang, () => {
        setSpeechState('idle');
      });
      setSpeechState(started ? 'playing' : 'idle');
    } catch {
      setSpeechState('idle');
      setSubmitError('Impossible de lire la phrase pour le moment.');
    }
  };

  const startDailySession = () => {
    const goal = progress?.daily_goal ?? 6;
    const remaining = Math.max(1, goal - (progress?.daily_completed ?? 0));
    const slice = initialExercises.slice(0, Math.min(initialExercises.length, remaining));
    if (slice.length === 0) {
      void startExtraPractice();
      return;
    }
    setQueue(slice);
    setIndex(0);
    setAnswer(null);
    setSubmitError(null);
    setSessionScore({ total: 0, correct: 0 });
    setInSession(true);
  };

  const startExtraPractice = async () => {
    setLoadingMore(true);
    setSubmitError(null);
    const seenIds = queue.map((item) => item.id);
    try {
      const result = await api.nextPractice({ excludeIds: seenIds, limit: 10 });
      onProgressUpdated(result.progress);
      if (result.exercises.length > 0) {
        setQueue(result.exercises.slice(0, 5));
        setIndex(0);
        setAnswer(null);
        setSessionScore({ total: 0, correct: 0 });
        setInSession(true);
      }
    } catch {
      const cachedNext = initialExercises.filter((ex) => !seenIds.includes(ex.id)).slice(0, 5);
      const fallback = cachedNext.length > 0 ? cachedNext : initialExercises.slice(0, 5);
      if (fallback.length > 0) {
        setQueue(fallback);
        setIndex(0);
        setAnswer(null);
        setSessionScore({ total: 0, correct: 0 });
        setInSession(true);
      } else {
        setSubmitError('Aucune phrase disponible hors ligne.');
      }
    } finally {
      setLoadingMore(false);
    }
  };

  const handleChoose = async (option: string) => {
    if (!current || submitting || answer) return;
    setSubmitting(true);
    setSubmitError(null);
    try {
      const res = await api.submitAnswer(current.id, option);
      setAnswer(res);
      onProgressUpdated(res.progress);
      setSessionScore((prev) => ({
        total: prev.total + 1,
        correct: prev.correct + (res.correct ? 1 : 0),
      }));
      if (res.correct) {
        haptic.success();
      } else {
        haptic.error();
      }
    } catch {
      // Offline fallback: grade locally from cached exercise data and queue for server sync.
      const isCorrect = option.trim().toLowerCase() === current.missing_word.trim().toLowerCase();
      enqueuePendingAnswer(current.id, option);
      onOfflineAnswerQueued(current, option, isCorrect);

      const nextCompleted = (progress?.daily_completed ?? 0) + 1;
      const nextGoal = progress?.daily_goal ?? 6;
      const localProgress: ProgressStats = {
        daily_goal: nextGoal,
        daily_completed: nextCompleted,
        daily_correct: (progress?.daily_correct ?? 0) + (isCorrect ? 1 : 0),
        daily_done: nextCompleted >= nextGoal,
        streak_days: Math.max(1, progress?.streak_days ?? 0),
        missed_due_count: (progress?.missed_due_count ?? 0) + (isCorrect ? 0 : 1),
        total_mastered: progress?.total_mastered ?? 0,
        is_generating: false,
      };

      setAnswer({
        correct: isCorrect,
        chosen_option: option,
        missing_word: current.missing_word,
        full_sentence: current.full_sentence,
        explanation_fr: current.explanation_fr,
        verb_infinitive: current.verb_infinitive,
        category: current.category,
        mastery_level: isCorrect ? 1 : 0,
        progress: localProgress,
      });
      onProgressUpdated(localProgress);
      setSessionScore((prev) => ({
        total: prev.total + 1,
        correct: prev.correct + (isCorrect ? 1 : 0),
      }));
      if (isCorrect) {
        haptic.success();
      } else {
        haptic.error();
      }
    } finally {
      setSubmitting(false);
    }
  };

  const handleNext = () => {
    setAnswer(null);
    setSubmitError(null);
    setIndex((prev) => prev + 1);
  };

  const sentenceParts = useMemo(() => {
    if (!current) return ['', ''];
    const split = current.sentence_with_blank.split('___');
    return [split[0] ?? '', split.slice(1).join('___')];
  }, [current]);

  if (loading && !dailyWord) {
    return (
      <View style={[styles.centered, { paddingTop: insets.top }]}>
        <ActivityIndicator size="large" color={pal.actionFace} />
        <Text style={styles.loadingLabel}>Préparation de ta séance…</Text>
      </View>
    );
  }

  if (error && !dailyWord) {
    return (
      <View style={[styles.centered, { paddingTop: insets.top, paddingHorizontal: gap.screen }]}>
        <Text style={styles.errorTitle}>Serveur local inaccessible</Text>
        <Text style={styles.errorBody}>{error}</Text>
        <View style={styles.fullWidth}>
          <PrimaryAction label="Réessayer" icon="refresh" onPress={onRefresh} />
        </View>
      </View>
    );
  }

  if (inSession) {
    return (
      <ScrollView
        style={styles.screen}
        contentContainerStyle={[
          styles.content,
          { paddingTop: insets.top + gap.inset, paddingBottom: tabBarClearance(insets.bottom) },
        ]}
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.sessionHeader}>
          <SectionKicker
            label={
              sessionFinished
                ? 'SÉANCE TERMINÉE'
                : `PHRASE ${Math.min(index + 1, queue.length)} SUR ${queue.length}`
            }
          />
          <SecondaryAction
            label="Quitter"
            icon="close"
            onPress={() => {
              setInSession(false);
              setAnswer(null);
              onRefresh();
            }}
          />
        </View>

        {sessionFinished ? (
          <View style={[styles.card, { borderColor: pal.line }]}>
            <TagPill label="BIEN JOUÉ" tone="green" />
            <Text style={styles.finishTitle}>Séance terminée !</Text>
            <Text style={styles.finishScore}>
              {sessionScore.correct} bonne{sessionScore.correct > 1 ? 's' : ''} réponse
              {sessionScore.correct > 1 ? 's' : ''} sur {sessionScore.total}.
            </Text>
            <Text style={styles.supportText}>
              Les phrases manquées reviendront automatiquement pour ancrer les bons réflexes.
            </Text>
            <View style={styles.actionStack}>
              <PrimaryAction
                label={loadingMore ? 'Chargement…' : 'Continuer à pratiquer'}
                icon="arrow-forward"
                disabled={loadingMore}
                onPress={() => void startExtraPractice()}
              />
              <SecondaryAction
                label="Retour à aujourd’hui"
                icon="home-outline"
                onPress={() => {
                  setInSession(false);
                  setAnswer(null);
                  onRefresh();
                }}
              />
            </View>
          </View>
        ) : current ? (
          <>
            <View style={styles.progressTrack}>
              <View
                style={[
                  styles.progressFill,
                  {
                    width: `${Math.round(((index + (answer ? 1 : 0)) / Math.max(1, queue.length)) * 100)}%`,
                    backgroundColor: pal.actionFace,
                  },
                ]}
              />
            </View>

            <View style={[styles.sentenceCard, { borderColor: pal.line }]}>
              <View style={styles.pillRow}>
                <TagPill label={current.category} tone="blue" />
                <TagPill label={current.difficulty} tone="neutral" />
                {current.verb_infinitive && <TagPill label={current.verb_infinitive} tone="amber" />}
              </View>

              {showEnglish && current.sentence_en ? (
                <Text style={[styles.sentenceText, styles.sentenceEnglish]}>{current.sentence_en}</Text>
              ) : (
                <Text style={styles.sentenceText}>
                  {sentenceParts[0]}
                  <Text
                    style={[
                      styles.blankInline,
                      answer
                        ? answer.correct
                          ? { color: pal.green }
                          : { color: pal.red }
                        : { color: pal.actionInk },
                    ]}
                  >
                    {answer ? ` ${answer.missing_word} ` : ' ______ '}
                  </Text>
                  {sentenceParts[1]}
                </Text>
              )}

              <View style={styles.sentenceFooter}>
                <SpeakButton state={speechState} onPress={() => void handleSpeak()} />
                {current.sentence_en && (
                  <LanguageSwitch
                    showingEnglish={showEnglish}
                    onToggle={() => {
                      stopSpeech();
                      setSpeechState('idle');
                      setShowEnglish((prev) => !prev);
                    }}
                  />
                )}
              </View>
            </View>

            <View style={styles.choicesStack}>
              {current.options.map((opt, i) => {
                let state: ChoiceState = 'idle';
                if (answer) {
                  if (opt === answer.missing_word) {
                    state = 'correct';
                  } else if (opt === answer.chosen_option && !answer.correct) {
                    state = 'wrong';
                  } else {
                    state = 'dimmed';
                  }
                }

                return (
                  <ChoiceCard
                    key={opt}
                    letter={LETTERS[i] ?? '?'}
                    label={opt}
                    state={state}
                    disabled={submitting || answer !== null}
                    onPress={() => void handleChoose(opt)}
                  />
                );
              })}
            </View>

            {submitError && <Text style={[styles.inlineError, { color: pal.red }]}>{submitError}</Text>}

            {answer && (
              <View
                style={[
                  styles.explanationCard,
                  {
                    backgroundColor: answer.correct ? pal.greenSoft : pal.redSoft,
                    borderColor: answer.correct ? pal.green : pal.red,
                  },
                ]}
              >
                <View style={styles.explanationHead}>
                  <Ionicons
                    name={answer.correct ? 'checkmark-circle' : 'alert-circle'}
                    size={22}
                    color={answer.correct ? pal.green : pal.red}
                  />
                  <Text
                    style={[
                      styles.explanationTitle,
                      { color: answer.correct ? pal.green : pal.redDeep },
                    ]}
                  >
                    {answer.correct ? 'Exact !' : `La bonne forme : « ${answer.missing_word} »`}
                  </Text>
                </View>
                <Text style={styles.explanationBody}>{answer.explanation_fr}</Text>
                <View style={styles.nextWrap}>
                  <PrimaryAction
                    label={index + 1 < queue.length ? 'Phrase suivante' : 'Voir le bilan'}
                    icon="arrow-forward"
                    onPress={handleNext}
                  />
                </View>
              </View>
            )}
          </>
        ) : null}
      </ScrollView>
    );
  }

  const dailyGoal = progress?.daily_goal ?? 6;
  const dailyDoneCount = Math.min(progress?.daily_completed ?? 0, dailyGoal);
  const ratio = Math.min(100, Math.round((dailyDoneCount / Math.max(1, dailyGoal)) * 100));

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
      <View style={styles.topRow}>
        <View>
          <SectionKicker label="FRENCHINY" />
          <Text style={styles.pageTitle}>Aujourd’hui</Text>
        </View>
        <View style={styles.topBadges}>
          {isOffline && <TagPill label={`Hors ligne · ${initialExercises.length}`} tone="amber" />}
          {progress && progress.streak_days > 0 && (
            <TagPill label={`${progress.streak_days} j de suite`} tone="amber" />
          )}
        </View>
      </View>

      {dailyWord && (
        <View style={styles.wordPlate}>
          <TapEnd height={180} tone="night" icon={null} />
          <View style={styles.wordPlateTop}>
            <Text style={styles.wordKicker}>MOT DU JOUR</Text>
            <TagPill label={dailyWord.level} tone="night" />
          </View>
          <Text style={styles.wordHeadline}>{dailyWord.word}</Text>
          <Text style={styles.wordPos}>{dailyWord.part_of_speech}</Text>
          <Text style={styles.wordDefinition}>{dailyWord.definition_fr}</Text>
          <View style={styles.wordExampleBox}>
            <Text style={styles.wordExample}>« {dailyWord.example_sentence_fr} »</Text>
          </View>
          <Text style={styles.wordNote}>{dailyWord.usage_note_fr}</Text>
        </View>
      )}

      <View style={[styles.card, { borderColor: pal.line }]}>
        <View style={styles.cardHeaderRow}>
          <SectionKicker label="SÉRIE DU JOUR" />
          <Text style={styles.ratioText}>
            {dailyDoneCount} / {dailyGoal}
          </Text>
        </View>

        <Text style={styles.cardHeading}>
          {progress?.daily_done
            ? 'Objectif du jour atteint !'
            : 'Phrases réelles & verbes en contexte'}
        </Text>
        <Text style={styles.supportText}>
          {progress?.daily_done
            ? 'Tu as terminé ta série du jour. Envie de continuer sur ta lancée ?'
            : 'Choisis le bon mot parmi 3 propositions et vois tout de suite pourquoi.'}
        </Text>

        <View style={styles.progressTrack}>
          <View
            style={[
              styles.progressFill,
              {
                width: `${ratio}%`,
                backgroundColor: progress?.daily_done ? pal.green : pal.actionFace,
              },
            ]}
          />
        </View>

        {progress && progress.missed_due_count > 0 && (
          <Text style={[styles.dueHint, { color: pal.amberInk }]}>
            {progress.missed_due_count} phrase{progress.missed_due_count > 1 ? 's' : ''} manquée
            {progress.missed_due_count > 1 ? 's' : ''} incluse
            {progress.missed_due_count > 1 ? 's' : ''} dans ta révision.
          </Text>
        )}

        <View style={styles.ctaWrap}>
          <PrimaryAction
            label={
              progress?.daily_done
                ? 'Continuer à pratiquer'
                : dailyDoneCount > 0
                  ? 'Reprendre la séance'
                  : 'Commencer la séance'
            }
            icon="arrow-forward"
            disabled={loadingMore}
            onPress={() => {
              if (progress?.daily_done) {
                void startExtraPractice();
              } else {
                startDailySession();
              }
            }}
          />
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  content: { paddingHorizontal: gap.screen, gap: gap.group },
  centered: { flex: 1, backgroundColor: colors.canvas, alignItems: 'center', justifyContent: 'center', gap: gap.heading },
  loadingLabel: { ...type.support },
  errorTitle: { ...type.title, textAlign: 'center' },
  errorBody: { ...type.support, textAlign: 'center' },
  fullWidth: { alignSelf: 'stretch', marginTop: gap.stack },

  topRow: { flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', gap: gap.stack },
  topBadges: { flexDirection: 'row', alignItems: 'center', gap: spacing(0.75) },
  pageTitle: { ...type.hero, marginTop: 2 },

  wordPlate: {
    backgroundColor: colors.night,
    borderRadius: radius.plate,
    padding: gap.inset + 4,
    overflow: 'hidden',
    gap: gap.stack,
  },
  wordPlateTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  wordKicker: { ...type.kicker, color: gloss.onNight },
  wordHeadline: { ...type.wordTitle, marginTop: 2 },
  wordPos: { ...type.detail, color: gloss.onNight, fontStyle: 'italic' },
  wordDefinition: { ...type.body, color: gloss.onNightStrong, marginTop: 4 },
  wordExampleBox: {
    backgroundColor: colors.nightCard,
    borderRadius: radius.control,
    padding: spacing(1.5),
    marginTop: 4,
    borderLeftWidth: 3,
    borderLeftColor: colors.actionFace,
  },
  wordExample: { ...type.body, color: colors.inkInverse },
  wordNote: { ...type.footnote, color: gloss.onNight, marginTop: 2 },

  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.heading,
  },
  cardHeaderRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  ratioText: { ...type.cardTitle, color: colors.actionInk },
  cardHeading: { ...type.cardTitle },
  supportText: { ...type.support },
  dueHint: { ...type.footnote, fontWeight: '600' },
  ctaWrap: { marginTop: 4 },

  progressTrack: {
    height: 8,
    borderRadius: radius.pill,
    backgroundColor: colors.paperWarm,
    overflow: 'hidden',
  },
  progressFill: { height: '100%', borderRadius: radius.pill },

  sessionHeader: { gap: gap.stack },
  sentenceCard: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 4,
    gap: gap.heading,
  },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  sentenceText: { ...type.lead },
  sentenceEnglish: { fontStyle: 'italic', color: colors.inkSoft },
  sentenceFooter: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    alignItems: 'center',
    gap: spacing(1),
    marginTop: spacing(0.25),
  },
  blankInline: { fontWeight: '800', textDecorationLine: 'underline' },
  choicesStack: { gap: gap.stack },
  inlineError: { ...type.footnote, fontWeight: '600' },

  explanationCard: {
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.stack,
  },
  explanationHead: { flexDirection: 'row', alignItems: 'center', gap: spacing(1) },
  explanationTitle: { ...type.cardTitle, flex: 1 },
  explanationBody: { ...type.body },
  nextWrap: { marginTop: gap.stack },

  finishTitle: { ...type.title },
  finishScore: { ...type.cardTitle, color: colors.green },
  actionStack: { gap: gap.stack, marginTop: gap.stack },
});
