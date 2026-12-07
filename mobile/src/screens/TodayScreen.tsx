import { Ionicons } from '@expo/vector-icons';
import React, { useMemo, useState } from 'react';
import { ActivityIndicator, Animated, Dimensions, Easing, PanResponder, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AnswerResponse, api, DailyHistoryDay, DailyWord, ExerciseItem, ProgressStats } from '../api/client';
import { ChoiceCard, ChoiceState, LanguageSwitch, PrimaryAction, SecondaryAction, SectionKicker, SpeakButton, TagPill } from '../components/flat/FlatControls';
import { TapEnd } from '../components/flat/SlantEnd';
import { tabBarClearance } from '../components/GlassTabBar';
import { WordArtwork } from '../components/WordArtwork';
import { formatFrenchDate, WordDetailModal } from '../components/WordDetailModal';
import { haptic } from '../haptics';
import { getLanguageMeta, uiStrings } from '../i18n';
import { enqueuePendingAnswer } from '../offline';
import { playExerciseSpeech, playWordSpeech, stopSpeech } from '../speech';
import { colors, gap, gloss, radius, spacing, type, usePalette } from '../theme';

const LETTERS = ['A', 'B', 'C'] as const;

export interface ExternalPracticeSession {
  exercises: ExerciseItem[];
  title?: string;
  category?: string;
}

export function TodayScreen({
  dailyWord,
  pastWords,
  initialExercises,
  progress,
  learningLanguage,
  fallbackLanguage,
  isOffline,
  loading,
  error,
  onRefresh,
  onProgressUpdated,
  onOfflineAnswerQueued,
  onOpenWordsTab,
  onOpenLanguagePicker,
  onWordUpdated,
  onExerciseUpdated,
  externalSession,
  onClearExternalSession,
}: {
  dailyWord: DailyWord | null;
  pastWords: DailyWord[];
  initialExercises: ExerciseItem[];
  progress: ProgressStats | null;
  learningLanguage: string;
  fallbackLanguage: string;
  isOffline: boolean;
  loading: boolean;
  error: string | null;
  onRefresh: () => void;
  onProgressUpdated: (next: ProgressStats) => void;
  onOfflineAnswerQueued: (exercise: ExerciseItem, chosen: string, correct: boolean) => void;
  onOpenWordsTab: () => void;
  onOpenLanguagePicker: () => void;
  onWordUpdated: (updated: DailyWord) => void;
  onExerciseUpdated: (updated: ExerciseItem) => void;
  externalSession: ExternalPracticeSession | null;
  onClearExternalSession: () => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);
  const learningMeta = getLanguageMeta(learningLanguage);
  const fallbackMeta = getLanguageMeta(fallbackLanguage);

  const [inSession, setInSession] = useState(false);
  const [sessionTitle, setSessionTitle] = useState<string | null>(null);
  const [sessionCategory, setSessionCategory] = useState<string | null>(null);
  const [queue, setQueue] = useState<ExerciseItem[]>([]);
  const [index, setIndex] = useState(0);
  const [submitting, setSubmitting] = useState(false);
  const [answer, setAnswer] = useState<AnswerResponse | null>(null);
  const [sessionScore, setSessionScore] = useState({ total: 0, correct: 0 });
  const [loadingMore, setLoadingMore] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [showFallback, setShowFallback] = useState(false);
  const [translatingExercise, setTranslatingExercise] = useState(false);
  const [speechState, setSpeechState] = useState<'idle' | 'loading' | 'playing'>('idle');

  const [wordShowFallback, setWordShowFallback] = useState(false);
  const [translatingWord, setTranslatingWord] = useState(false);
  const [wordSpeechState, setWordSpeechState] = useState<'idle' | 'loading' | 'playing'>('idle');
  const [selectedWord, setSelectedWord] = useState<DailyWord | null>(null);

  // Last 7 days (oldest first, today last). selectedDate null means today.
  const [history, setHistory] = useState<DailyHistoryDay[] | null>(null);
  const [selectedDate, setSelectedDate] = useState<string | null>(null);
  const historyRequest = React.useRef(0);

  const loadHistory = React.useCallback(async () => {
    const token = ++historyRequest.current;
    try {
      const res = await api.getDailyHistory();
      if (token !== historyRequest.current || res.language !== learningLanguage) return;
      setHistory(Array.isArray(res.days) ? res.days : []);
    } catch {
      // Keep the last loaded days; the swipe range simply stays as it was.
    }
  }, [learningLanguage]);

  React.useEffect(() => {
    historyRequest.current++;
    setHistory(null);
    setSelectedDate(null);
  }, [learningLanguage, fallbackLanguage]);

  React.useEffect(() => {
    if (!loading && !isOffline) {
      void loadHistory();
    }
  }, [loading, isOffline, loadHistory, fallbackLanguage]);

  // While a past day's word is still being generated on the server, check again shortly.
  React.useEffect(() => {
    if (isOffline || !history?.some((d) => d.word_status === 'generating')) return;
    const timer = setTimeout(() => void loadHistory(), 20000);
    return () => clearTimeout(timer);
  }, [history, isOffline, loadHistory]);

  React.useEffect(() => {
    return () => {
      historyRequest.current++;
    };
  }, []);

  const historyDays = history ?? [];
  const selectedDay = selectedDate ? historyDays.find((d) => d.date === selectedDate) ?? null : null;
  const viewingPast = selectedDay !== null && !selectedDay.is_today;
  const shownWord: DailyWord | null = viewingPast ? selectedDay.daily_word : dailyWord;
  const dayPosition = viewingPast ? historyDays.indexOf(selectedDay) : historyDays.length - 1;

  const goToDay = (position: number) => {
    const day = historyDays[position];
    if (!day) return;
    haptic.select();
    setSelectedDate(day.is_today ? null : day.date);
  };

  // Swipe on the word card: left = newer day, right = older day. No wrap-around.
  // The responder is created once, so it reads the latest range from this ref.
  const swipeState = React.useRef({ position: 0, last: 0, enabled: false, go: (_position: number) => {} });
  swipeState.current = {
    position: dayPosition,
    last: historyDays.length - 1,
    enabled: historyDays.length > 1,
    go: goToDay,
  };

  // The card follows the finger, then slides out and the next day slides in from the other side.
  const slideX = React.useRef(new Animated.Value(0)).current;
  const settleBack = () => {
    Animated.spring(slideX, { toValue: 0, useNativeDriver: true, bounciness: 0, speed: 18 }).start();
  };

  const swipeResponder = React.useRef(
    PanResponder.create({
      // Claim the touch only when the move is clearly horizontal; this also cancels taps on the buttons inside.
      onMoveShouldSetPanResponderCapture: (_event, gesture) =>
        swipeState.current.enabled && Math.abs(gesture.dx) > 12 && Math.abs(gesture.dx) > 2 * Math.abs(gesture.dy),
      onPanResponderTerminationRequest: () => false,
      onPanResponderMove: (_event, gesture) => {
        const state = swipeState.current;
        const atEdge = (gesture.dx > 0 && state.position === 0) || (gesture.dx < 0 && state.position === state.last);
        // Resist past the first and last day so the edge is felt, not crossed.
        slideX.setValue(atEdge ? gesture.dx * 0.25 : gesture.dx);
      },
      onPanResponderTerminate: settleBack,
      onPanResponderRelease: (_event, gesture) => {
        const state = swipeState.current;
        const distance = Math.abs(gesture.dx);
        const fling = distance > 20 && Math.abs(gesture.vx) > 0.5;
        const target = state.position + (gesture.dx < 0 ? 1 : -1);
        if (!state.enabled || (distance <= 60 && !fling) || target < 0 || target > state.last) {
          settleBack();
          return;
        }
        const width = Dimensions.get('window').width;
        const direction = gesture.dx < 0 ? -1 : 1;
        Animated.timing(slideX, {
          toValue: direction * width,
          duration: 160,
          easing: Easing.out(Easing.cubic),
          useNativeDriver: true,
        }).start(() => {
          state.go(target);
          slideX.setValue(-direction * width);
          Animated.timing(slideX, {
            toValue: 0,
            duration: 220,
            easing: Easing.out(Easing.cubic),
            useNativeDriver: true,
          }).start();
        });
      },
    }),
  ).current;

  React.useEffect(() => {
    return () => {
      swipeState.current.enabled = false;
    };
  }, []);

  React.useEffect(() => {
    stopSpeech();
    setWordSpeechState('idle');
    setWordShowFallback(false);
  }, [selectedDate]);

  React.useEffect(() => {
    setWordShowFallback(false);
    setShowFallback(false);
    setInSession(false);
    setAnswer(null);
  }, [learningLanguage, fallbackLanguage]);

  React.useEffect(() => {
    if (externalSession && externalSession.exercises.length > 0) {
      setQueue(externalSession.exercises);
      setSessionTitle(externalSession.title ?? null);
      setSessionCategory(externalSession.category ?? null);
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
    setShowFallback(false);
    setTranslatingExercise(false);
    stopSpeech();
    setSpeechState('idle');
    setWordSpeechState('idle');
  }, [current?.id, index, inSession]);

  React.useEffect(() => {
    return () => {
      stopSpeech();
    };
  }, []);

  const handleToggleExerciseFallback = async () => {
    if (!current) return;
    stopSpeech();
    setSpeechState('idle');

    if (showFallback) {
      setShowFallback(false);
      return;
    }

    const alreadyTranslated =
      current.fallback_language === fallbackLanguage && Boolean(current.sentence_en);

    if (alreadyTranslated) {
      setShowFallback(true);
      return;
    }

    setTranslatingExercise(true);
    try {
      const res = await api.translateExercise(current.id);
      setQueue((prev) => prev.map((ex) => (ex.id === res.exercise.id ? res.exercise : ex)));
      onExerciseUpdated(res.exercise);
      setShowFallback(true);
    } catch {
      setShowFallback(Boolean(current.sentence_en));
    } finally {
      setTranslatingExercise(false);
    }
  };

  const handleToggleWordFallback = async () => {
    const word = shownWord;
    if (!word) return;
    stopSpeech();
    setWordSpeechState('idle');

    if (wordShowFallback) {
      setWordShowFallback(false);
      return;
    }

    const alreadyTranslated =
      word.fallback_language === fallbackLanguage &&
      Boolean(word.word_en || word.definition_en || word.example_en);

    if (alreadyTranslated) {
      setWordShowFallback(true);
      return;
    }

    setTranslatingWord(true);
    try {
      const res = await api.translateWord(word.id);
      onWordUpdated(res.word);
      setHistory((prev) =>
        prev ? prev.map((d) => (d.daily_word?.id === res.word.id ? { ...d, daily_word: res.word } : d)) : prev,
      );
      setWordShowFallback(true);
    } catch {
      setWordShowFallback(Boolean(word.word_en || word.example_en));
    } finally {
      setTranslatingWord(false);
    }
  };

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
      const exLang = current.language || learningLanguage;
      const lang = showFallback && current.sentence_en ? fallbackLanguage : exLang;
      const started = await playExerciseSpeech(current.id, mode, lang, () => {
        setSpeechState('idle');
      });
      setSpeechState(started ? 'playing' : 'idle');
    } catch {
      setSpeechState('idle');
      setSubmitError('Audio indisponible.');
    }
  };

  const handleSpeakDailyWord = async () => {
    const word = shownWord;
    if (!word) return;
    if (wordSpeechState !== 'idle') {
      stopSpeech();
      setWordSpeechState('idle');
      return;
    }

    setWordSpeechState('loading');
    try {
      const wLang = word.language || learningLanguage;
      const lang = wordShowFallback && (word.example_en || word.word_en) ? fallbackLanguage : wLang;
      const started = await playWordSpeech(word.id, 'example', lang, () => {
        setWordSpeechState('idle');
      });
      setWordSpeechState(started ? 'playing' : 'idle');
    } catch {
      setWordSpeechState('idle');
    }
  };

  const startDailySession = () => {
    const goal = progress?.daily_goal ?? 6;
    const remaining = Math.max(1, goal - (progress?.daily_completed ?? 0));
    const slice = initialExercises.slice(0, Math.min(initialExercises.length, remaining));
    if (slice.length === 0) {
      void startExtraPractice(null);
      return;
    }
    setQueue(slice);
    setSessionTitle(null);
    setSessionCategory(null);
    setIndex(0);
    setAnswer(null);
    setSubmitError(null);
    setSessionScore({ total: 0, correct: 0 });
    setInSession(true);
  };

  const startExtraPractice = async (categoryOverride?: string | null) => {
    const targetCategory = categoryOverride !== undefined ? categoryOverride : sessionCategory;
    setLoadingMore(true);
    setSubmitError(null);
    const seenIds = queue.map((item) => item.id);
    try {
      const result = await api.nextPractice({
        excludeIds: seenIds,
        category: targetCategory ?? undefined,
        limit: 10,
      });
      onProgressUpdated(result.progress);
      if (result.exercises.length > 0) {
        setQueue(result.exercises.slice(0, 5));
        setIndex(0);
        setAnswer(null);
        setSessionScore({ total: 0, correct: 0 });
        setInSession(true);
      }
    } catch {
      const pool = targetCategory
        ? initialExercises.filter((ex) => ex.category === targetCategory)
        : initialExercises;
      const cachedNext = pool.filter((ex) => !seenIds.includes(ex.id)).slice(0, 5);
      const fallback = cachedNext.length > 0 ? cachedNext : pool.slice(0, 5);
      if (fallback.length > 0) {
        setQueue(fallback);
        setIndex(0);
        setAnswer(null);
        setSessionScore({ total: 0, correct: 0 });
        setInSession(true);
      } else {
        setSubmitError('Offline.');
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
        explanation_en: current.explanation_en,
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

  if (loading && !dailyWord && initialExercises.length === 0) {
    return (
      <View style={[styles.centered, { paddingTop: insets.top }]}>
        <ActivityIndicator size="large" color={pal.actionFace} />
        <Text style={styles.loadingLabel}>{t.loadingSession}</Text>
      </View>
    );
  }

  if (error && !dailyWord && initialExercises.length === 0) {
    return (
      <View style={[styles.centered, { paddingTop: insets.top, paddingHorizontal: gap.screen }]}>
        <Text style={styles.errorTitle}>{t.offlineLabel}</Text>
        <Text style={styles.errorBody}>{error}</Text>
        <View style={styles.fullWidth}>
          <PrimaryAction label="Réessayer" icon="refresh" onPress={onRefresh} />
        </View>
      </View>
    );
  }

  if (inSession) {
    const activeCopy = uiStrings(showFallback ? fallbackLanguage : learningLanguage);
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
                ? t.sessionDone
                : `${sessionTitle ? `${sessionTitle.toUpperCase()} · ` : ''}${t.sentenceOf(Math.min(index + 1, queue.length), queue.length)}`
            }
          />
          <SecondaryAction
            label={t.sessionQuit}
            icon="close"
            onPress={() => {
              setInSession(false);
              setSessionTitle(null);
              setSessionCategory(null);
              setAnswer(null);
              onRefresh();
            }}
          />
        </View>

        {sessionFinished ? (
          <View style={[styles.card, { borderColor: pal.line }]}>
            <TagPill label={t.wellDone} tone="green" />
            <Text style={styles.finishTitle}>{t.sessionDone}</Text>
            <Text style={styles.finishScore}>
              {sessionScore.correct} / {sessionScore.total}
            </Text>
            <View style={styles.actionStack}>
              <PrimaryAction
                label={loadingMore ? t.loadingSession : t.keepPracticing}
                icon="arrow-forward"
                disabled={loadingMore}
                onPress={() => void startExtraPractice()}
              />
              <SecondaryAction
                label={t.backToday}
                icon="home-outline"
                onPress={() => {
                  setInSession(false);
                  setSessionTitle(null);
                  setSessionCategory(null);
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

              {showFallback && current.sentence_en ? (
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
                <SpeakButton
                  state={speechState}
                  lang={showFallback && current.sentence_en ? fallbackLanguage : current.language || learningLanguage}
                  onPress={() => void handleSpeak()}
                />
                <LanguageSwitch
                  showingFallback={showFallback}
                  learningLanguage={current.language || learningLanguage}
                  fallbackLanguage={fallbackLanguage}
                  loading={translatingExercise}
                  onToggle={() => void handleToggleExerciseFallback()}
                />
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
                    {answer.correct
                      ? activeCopy.exact
                      : `${activeCopy.correctAnswerPrefix}${answer.missing_word}`}
                  </Text>
                </View>
                <Text style={styles.explanationBody}>
                  {showFallback && (answer.explanation_en || current.explanation_en)
                    ? (answer.explanation_en || current.explanation_en)
                    : answer.explanation_fr}
                </Text>
                <View style={styles.nextWrap}>
                  <PrimaryAction
                    label={index + 1 < queue.length ? t.nextSentence : t.seeSummary}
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
  const wordCopy = uiStrings(wordShowFallback ? fallbackLanguage : learningLanguage);
  const hasWordArea = Boolean(shownWord) || (viewingPast && selectedDay !== null) || (!viewingPast && !loading && !error);

  return (
    <>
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
            <Text style={styles.pageTitle}>{t.todayTitle}</Text>
          </View>
          <View style={styles.topBadges}>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Switch language"
              onPress={() => {
                haptic.select();
                onOpenLanguagePicker();
              }}
              style={({ pressed }) => [
                styles.langBadgeBtn,
                { backgroundColor: pal.paper, borderColor: pal.line },
                pressed && styles.pressed,
              ]}
            >
              <Text style={styles.langBadgeText}>
                {learningMeta.flag} {learningLanguage.toUpperCase()} → {fallbackLanguage.toUpperCase()}
              </Text>
              <Ionicons name="chevron-down" size={13} color={pal.inkSoft} />
            </Pressable>
            {isOffline && <TagPill label={`${t.offlineLabel} · ${initialExercises.length}`} tone="amber" />}
            {!isOffline && progress && progress.streak_days > 0 && (
              <TagPill label={`${progress.streak_days} ${t.streakSuffix}`} tone="amber" />
            )}
          </View>
        </View>

        {hasWordArea && (
          <Animated.View style={[styles.swipeArea, { transform: [{ translateX: slideX }] }]} {...swipeResponder.panHandlers}>
            {viewingPast && selectedDay && !shownWord && (
              <View style={[styles.card, { borderColor: pal.line }]}>
                <SectionKicker label={t.wordOfTheDay} />
                <Text style={styles.cardHeading}>
                  {selectedDay.word_status === 'generating' ? t.wordPreparingDay : t.noWordTitle}
                </Text>
                {selectedDay.word_status !== 'generating' && <Text style={styles.supportText}>{t.noWordBody}</Text>}
              </View>
            )}

            {!viewingPast && !dailyWord && !loading && !error && (
              <Text style={[styles.preparingText, { color: pal.actionInk }]}>
                {`${getLanguageMeta(learningLanguage).flag}  ${t.contentPreparing}`}
              </Text>
            )}

            {shownWord && (
              <View style={styles.wordPlate}>
                <TapEnd height={210} tone="night" icon={null} />

                <Pressable
                  accessibilityRole="button"
                  onPress={() => {
                    haptic.tap();
                    stopSpeech();
                    setWordSpeechState('idle');
                    setSelectedWord(shownWord);
                  }}
                >
                  <WordArtwork
                    wordId={shownWord.id}
                    hasImage={Boolean(shownWord.has_image)}
                    language={shownWord.language || learningLanguage}
                    wordLabel={shownWord.word}
                    height={178}
                    style={styles.wordArt}
                  />
                </Pressable>

                <View style={styles.wordPlateTop}>
                  <Text style={styles.wordKicker}>{wordCopy.wordOfTheDay}</Text>
                  <TagPill label={shownWord.level} tone="night" />
                </View>
                <Text style={styles.wordHeadline}>
                  {wordShowFallback && shownWord.word_en ? shownWord.word_en : shownWord.word}
                </Text>
                <Text style={styles.wordPos}>
                  {wordShowFallback && shownWord.part_of_speech_en
                    ? shownWord.part_of_speech_en
                    : shownWord.part_of_speech}
                </Text>
                <Text style={styles.wordDefinition}>
                  {wordShowFallback && shownWord.definition_en
                    ? shownWord.definition_en
                    : shownWord.definition_fr}
                </Text>
                <View style={styles.wordExampleBox}>
                  <Text style={styles.wordExample}>
                    {wordShowFallback && shownWord.example_en
                      ? `“${shownWord.example_en}”`
                      : learningLanguage === 'fr'
                        ? `« ${shownWord.example_sentence_fr} »`
                        : `“${shownWord.example_sentence_fr}”`}
                  </Text>
                </View>

                <View style={styles.wordActionsRow}>
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => {
                      haptic.select();
                      void handleSpeakDailyWord();
                    }}
                    style={({ pressed }) => [styles.nightPillBtn, pressed && styles.pressed]}
                  >
                    {wordSpeechState === 'loading' ? (
                      <ActivityIndicator size="small" color={colors.inkInverse} />
                    ) : (
                      <Ionicons
                        name={wordSpeechState === 'playing' ? 'stop-circle-outline' : 'volume-high-outline'}
                        size={16}
                        color={colors.inkInverse}
                      />
                    )}
                    <Text style={styles.nightPillLabel}>
                      {wordSpeechState === 'playing' ? wordCopy.stop : wordCopy.listen}
                    </Text>
                  </Pressable>

                  <Pressable
                    accessibilityRole="switch"
                    accessibilityState={{ checked: wordShowFallback }}
                    disabled={translatingWord}
                    onPress={() => {
                      haptic.select();
                      void handleToggleWordFallback();
                    }}
                    style={({ pressed }) => [styles.nightPillBtn, pressed && styles.pressed]}
                  >
                    {translatingWord ? (
                      <ActivityIndicator size="small" color={colors.inkInverse} />
                    ) : (
                      <Ionicons name="language-outline" size={15} color={colors.inkInverse} />
                    )}
                    <Text style={styles.nightPillLabel}>
                      {translatingWord
                        ? t.translating
                        : wordShowFallback
                          ? learningMeta.nativeName
                          : fallbackMeta.nativeName}
                    </Text>
                  </Pressable>

                  <Pressable
                    accessibilityRole="button"
                    onPress={() => {
                      haptic.tap();
                      stopSpeech();
                      setWordSpeechState('idle');
                      setSelectedWord(shownWord);
                    }}
                    style={({ pressed }) => [styles.nightExploreBtn, pressed && styles.pressed]}
                  >
                    <Text style={styles.nightExploreLabel}>{wordCopy.miniQuiz}</Text>
                    <Ionicons name="arrow-forward" size={15} color={colors.inkInverse} />
                  </Pressable>
                </View>
              </View>
            )}
          </Animated.View>
        )}

        {viewingPast && selectedDay ? (
          <View style={[styles.card, { borderColor: pal.line }]}>
            <View style={styles.cardHeaderRow}>
              <SectionKicker label={t.dailySeries} />
              <Text style={styles.ratioText}>
                {Math.min(selectedDay.attempts, selectedDay.goal)} / {selectedDay.goal}
              </Text>
            </View>
            <Text style={styles.cardHeading}>
              {selectedDay.goal_met ? t.dayGoalMet : selectedDay.practiced ? t.dayPartial : t.dayNoPractice}
            </Text>
            <View style={styles.progressTrack}>
              <View
                style={[
                  styles.progressFill,
                  {
                    width: `${Math.min(100, Math.round((selectedDay.attempts / Math.max(1, selectedDay.goal)) * 100))}%`,
                    backgroundColor: selectedDay.goal_met ? pal.green : pal.actionFace,
                  },
                ]}
              />
            </View>
            <View style={styles.pillRow}>
              <TagPill label={t.streakThatDay(selectedDay.streak_days)} tone={selectedDay.streak_days > 0 ? 'amber' : 'neutral'} />
            </View>
          </View>
        ) : (
        <View style={[styles.card, { borderColor: pal.line }]}>
          <View style={styles.cardHeaderRow}>
            <SectionKicker label={t.dailySeries} />
            <Text style={styles.ratioText}>
              {dailyDoneCount} / {dailyGoal}
            </Text>
          </View>

          <Text style={styles.cardHeading}>
            {progress?.daily_done ? t.dailyGoalDone : t.dailyHeading}
          </Text>
          <Text style={styles.supportText}>
            {progress?.daily_done ? t.dailyDoneBody : t.dailyPromptBody}
          </Text>
          {progress && (
            <View style={styles.pillRow}>
              <TagPill label={t.streakThatDay(progress.streak_days)} tone={progress.streak_days > 0 ? 'amber' : 'neutral'} />
            </View>
          )}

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

          <View style={styles.ctaWrap}>
            <PrimaryAction
              label={
                progress?.daily_done
                  ? t.keepPracticing
                  : dailyDoneCount > 0
                    ? t.resumeSession
                    : t.startSession
              }
              icon="arrow-forward"
              disabled={loadingMore}
              onPress={() => {
                if (progress?.daily_done) {
                  void startExtraPractice(null);
                } else {
                  startDailySession();
                }
              }}
            />
          </View>
        </View>
        )}

        {pastWords.length > 0 && (
          <View style={styles.pastSection}>
            <View style={styles.pastHeader}>
              <View>
                <SectionKicker label={t.recentNotebook} />
                <Text style={styles.pastTitle}>{t.pastWords}</Text>
              </View>
              <Pressable
                accessibilityRole="button"
                onPress={() => {
                  haptic.select();
                  onOpenWordsTab();
                }}
                style={styles.seeAllBtn}
              >
                <Text style={[styles.seeAllLabel, { color: pal.actionInk }]}>{t.seeAll}</Text>
                <Ionicons name="chevron-forward" size={16} color={pal.actionInk} />
              </Pressable>
            </View>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.pastCarousel}
            >
              {pastWords.slice(0, 8).map((item) => (
                <Pressable
                  key={item.id}
                  accessibilityRole="button"
                  onPress={() => {
                    haptic.tap();
                    setSelectedWord(item);
                  }}
                  style={({ pressed }) => [
                    styles.pastCard,
                    { borderColor: pal.line, backgroundColor: pal.paper },
                    pressed && styles.pressed,
                  ]}
                >
                  <WordArtwork
                    wordId={item.id}
                    hasImage={Boolean(item.has_image)}
                    language={item.language || learningLanguage}
                    wordLabel={item.word}
                    height={106}
                  />
                  <View style={styles.pastCardBody}>
                    <View style={styles.pastCardMeta}>
                      <Text style={styles.pastDate} numberOfLines={1}>
                        {formatFrenchDate(item.word_date, learningLanguage)}
                      </Text>
                      <TagPill label={item.level} tone="blue" />
                    </View>
                    <Text style={styles.pastWord} numberOfLines={1}>
                      {item.word}
                    </Text>
                    <Text style={styles.pastDef} numberOfLines={2}>
                      {item.definition_fr}
                    </Text>
                  </View>
                </Pressable>
              ))}
            </ScrollView>
          </View>
        )}
      </ScrollView>

      <WordDetailModal
        word={selectedWord}
        learningLanguage={learningLanguage}
        fallbackLanguage={fallbackLanguage}
        onWordUpdated={onWordUpdated}
        onClose={() => setSelectedWord(null)}
      />
    </>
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
  topBadges: { flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', justifyContent: 'flex-end', gap: spacing(0.75) },
  pageTitle: { ...type.hero, marginTop: 2 },
  langBadgeBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: spacing(1.25),
    paddingVertical: spacing(0.65),
    borderRadius: radius.pill,
    borderWidth: 1.5,
  },
  langBadgeText: { fontSize: 12.5, fontWeight: '800', color: colors.ink },

  preparingText: { ...type.detail, textAlign: 'center', paddingVertical: 24 },
  swipeArea: { gap: gap.group },
  wordPlate: {
    backgroundColor: colors.night,
    borderRadius: radius.plate,
    padding: gap.inset + 2,
    overflow: 'hidden',
    gap: gap.stack,
  },
  wordArt: { marginBottom: spacing(0.5), borderRadius: radius.control + 2 },
  wordPlateTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  wordKicker: { ...type.kicker, color: gloss.onNight },
  wordHeadline: { ...type.wordTitle, marginTop: 2 },
  wordPos: { ...type.detail, color: gloss.onNight, fontStyle: 'italic' },
  wordDefinition: { ...type.body, color: gloss.onNightStrong, marginTop: 2 },
  wordExampleBox: {
    backgroundColor: colors.nightCard,
    borderRadius: radius.control,
    padding: spacing(1.5),
    marginTop: 4,
    borderLeftWidth: 3,
    borderLeftColor: colors.actionFace,
  },
  wordExample: { ...type.body, color: colors.inkInverse },
  wordActionsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: spacing(1),
    marginTop: spacing(0.75),
  },
  nightPillBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(0.75),
    paddingHorizontal: spacing(1.5),
    paddingVertical: spacing(0.9),
    borderRadius: radius.pill,
    backgroundColor: colors.nightCard,
    borderWidth: 1,
    borderColor: gloss.hairlineOnNight,
  },
  nightPillLabel: { ...type.detail, color: colors.inkInverse, fontWeight: '700' },
  nightExploreBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(0.6),
    paddingHorizontal: spacing(1.6),
    paddingVertical: spacing(0.9),
    borderRadius: radius.pill,
    backgroundColor: colors.actionFace,
    marginLeft: 'auto',
  },
  nightExploreLabel: { ...type.detail, color: colors.inkInverse, fontWeight: '700' },
  pressed: { opacity: 0.88 },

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
  ctaWrap: { marginTop: 4 },

  pastSection: { gap: gap.heading },
  pastHeader: { flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between' },
  pastTitle: { ...type.cardTitle, marginTop: 2 },
  seeAllBtn: { flexDirection: 'row', alignItems: 'center', gap: 2, paddingVertical: 4 },
  seeAllLabel: { ...type.detail, fontWeight: '700' },
  pastCarousel: { gap: spacing(1.5), paddingRight: spacing(1) },
  pastCard: {
    width: 214,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: spacing(1),
    gap: spacing(1),
  },
  pastCardBody: { paddingHorizontal: spacing(0.5), paddingBottom: spacing(0.5), gap: 4 },
  pastCardMeta: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 6 },
  pastDate: { fontSize: 11.5, fontWeight: '700', color: colors.inkSoft, textTransform: 'uppercase' },
  pastWord: { ...type.cardTitle, fontSize: 17 },
  pastDef: { ...type.footnote },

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
