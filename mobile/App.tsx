import { Archivo_600SemiBold, Archivo_700Bold, Archivo_900Black, useFonts } from '@expo-google-fonts/archivo';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { AiSettingsSummary, api, DailyWord, ExerciseItem, MistakeItem, ProgressStats } from './src/api/client';
import { GlassTab, GlassTabBar } from './src/components/GlassTabBar';
import {
  flushPendingAnswers,
  loadOfflineSnapshot,
  loadPendingAnswers,
  mergeExerciseCache,
  saveOfflineSnapshot,
} from './src/offline';
import { MistakesScreen } from './src/screens/MistakesScreen';
import { SettingsScreen } from './src/screens/SettingsScreen';
import { TodayScreen } from './src/screens/TodayScreen';
import { WordsScreen } from './src/screens/WordsScreen';
import { colors } from './src/theme';

SplashScreen.preventAutoHideAsync().catch(() => undefined);

type TabKey = 'today' | 'words' | 'mistakes' | 'settings';

export default function App() {
  const [fontsLoaded] = useFonts({
    Archivo_600SemiBold,
    Archivo_700Bold,
    Archivo_900Black,
  });

  const [tab, setTab] = useState<TabKey>('today');
  const [dailyWord, setDailyWord] = useState<DailyWord | null>(null);
  const [exercises, setExercises] = useState<ExerciseItem[]>([]);
  const [progress, setProgress] = useState<ProgressStats | null>(null);
  const [words, setWords] = useState<DailyWord[]>([]);
  const [mistakes, setMistakes] = useState<MistakeItem[]>([]);
  const [settings, setSettings] = useState<AiSettingsSummary | null>(null);
  const [isOffline, setIsOffline] = useState(false);
  const [pendingSyncCount, setPendingSyncCount] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [externalSession, setExternalSession] = useState<ExerciseItem[] | null>(null);

  const requestSeq = useRef(0);
  const exercisesRef = useRef<ExerciseItem[]>([]);

  useEffect(() => {
    exercisesRef.current = exercises;
  }, [exercises]);

  // Hydrate immediately from on-device offline storage so startup works with zero network.
  useEffect(() => {
    const cached = loadOfflineSnapshot();
    const pending = loadPendingAnswers();
    setPendingSyncCount(pending.length);
    if (cached) {
      setDailyWord(cached.dailyWord);
      setExercises(cached.exercises);
      setWords(cached.words);
      setMistakes(cached.mistakes);
      setProgress(cached.progress);
      setSettings(cached.settings);
    }
  }, []);

  const loadAll = useCallback(async () => {
    const seq = ++requestSeq.current;
    setLoading(true);
    setError(null);
    try {
      const flushResult = await flushPendingAnswers();
      if (seq !== requestSeq.current) return;
      setPendingSyncCount(flushResult.remaining);

      const [todayRes, wordsRes, mistakesRes, settingsRes] = await Promise.all([
        api.getToday(),
        api.getWords(),
        api.getMistakes(),
        api.getSettings(),
      ]);

      if (seq !== requestSeq.current) return;

      const mergedExercises = mergeExerciseCache(exercisesRef.current, todayRes.exercises);

      setDailyWord(todayRes.daily_word);
      setExercises(mergedExercises);
      setProgress(todayRes.progress);
      setWords(wordsRes.words);
      setMistakes(mistakesRes.mistakes);
      setSettings(settingsRes);
      setIsOffline(false);

      saveOfflineSnapshot({
        dailyWord: todayRes.daily_word,
        exercises: mergedExercises,
        words: wordsRes.words,
        mistakes: mistakesRes.mistakes,
        progress: todayRes.progress,
        settings: settingsRes,
        savedAt: new Date().toISOString(),
      });
    } catch (err) {
      if (seq !== requestSeq.current) return;
      const cached = loadOfflineSnapshot();
      setPendingSyncCount(loadPendingAnswers().length);
      if (cached && (cached.dailyWord || cached.exercises.length > 0)) {
        setDailyWord(cached.dailyWord);
        setExercises(cached.exercises);
        setWords(cached.words);
        setMistakes(cached.mistakes);
        setProgress(cached.progress);
        setSettings(cached.settings);
        setIsOffline(true);
        setError(null);
      } else {
        setIsOffline(true);
        setError(err instanceof Error ? err.message : 'Erreur de connexion au serveur.');
      }
    } finally {
      if (seq === requestSeq.current) {
        setLoading(false);
      }
    }
  }, []);

  useEffect(() => {
    void loadAll();
  }, [loadAll]);

  useEffect(() => {
    if (fontsLoaded) {
      SplashScreen.hideAsync().catch(() => undefined);
    }
  }, [fontsLoaded]);

  const handleOfflineAnswerQueued = useCallback(
    (exercise: ExerciseItem, chosen: string, correct: boolean) => {
      setPendingSyncCount(loadPendingAnswers().length);
      setIsOffline(true);
      if (!correct) {
        setMistakes((prev) => {
          const filtered = prev.filter((m) => m.exercise_id !== exercise.id);
          return [
            {
              exercise_id: exercise.id,
              sentence_with_blank: exercise.sentence_with_blank,
              full_sentence: exercise.full_sentence,
              missing_word: exercise.missing_word,
              verb_infinitive: exercise.verb_infinitive,
              category: exercise.category,
              difficulty: exercise.difficulty,
              explanation_fr: exercise.explanation_fr,
              times_missed: 1,
              last_chosen_option: chosen,
              last_answered_at: new Date().toISOString(),
            },
            ...filtered,
          ];
        });
      }
    },
    [],
  );

  if (!fontsLoaded) {
    return null;
  }

  const tabs: GlassTab[] = [
    { key: 'today', label: 'Aujourd’hui', icon: 'book-outline', activeIcon: 'book' },
    { key: 'words', label: 'Mots', icon: 'bookmark-outline', activeIcon: 'bookmark' },
    {
      key: 'mistakes',
      label: 'À revoir',
      icon: 'refresh-circle-outline',
      activeIcon: 'refresh-circle',
      badge: progress?.missed_due_count,
    },
    { key: 'settings', label: 'Réglages', icon: 'options-outline', activeIcon: 'options' },
  ];

  return (
    <SafeAreaProvider>
      <View style={styles.root}>
        <StatusBar style="auto" />
        {tab === 'today' && (
          <TodayScreen
            dailyWord={dailyWord}
            initialExercises={exercises}
            progress={progress}
            isOffline={isOffline}
            loading={loading}
            error={error}
            onRefresh={() => void loadAll()}
            onProgressUpdated={setProgress}
            onOfflineAnswerQueued={handleOfflineAnswerQueued}
            externalSession={externalSession}
            onClearExternalSession={() => setExternalSession(null)}
          />
        )}
        {tab === 'words' && (
          <WordsScreen words={words} loading={loading} onRefresh={() => void loadAll()} />
        )}
        {tab === 'mistakes' && (
          <MistakesScreen
            mistakes={mistakes}
            progress={progress}
            loading={loading}
            onRefresh={() => void loadAll()}
            onStartMistakesReview={(reviewExercises) => {
              setExternalSession(reviewExercises);
              setTab('today');
            }}
          />
        )}
        {tab === 'settings' && (
          <SettingsScreen
            settings={settings}
            offlineCacheCount={exercises.length}
            pendingSyncCount={pendingSyncCount}
            isOffline={isOffline}
            loading={loading}
            onRefresh={() => void loadAll()}
            onSettingsSaved={(next) => {
              setSettings(next);
              const cached = loadOfflineSnapshot();
              if (cached) {
                saveOfflineSnapshot({ ...cached, settings: next, savedAt: new Date().toISOString() });
              }
            }}
          />
        )}
        <GlassTabBar
          tabs={tabs}
          activeKey={tab}
          onSelect={(next) => {
            setTab(next as TabKey);
            if (next !== 'today') {
              void loadAll();
            }
          }}
        />
      </View>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: colors.canvas },
});
