import { Archivo_600SemiBold, Archivo_700Bold, Archivo_900Black, useFonts } from '@expo-google-fonts/archivo';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import {
  AiSettingsSummary,
  api,
  DailyWord,
  ExerciseItem,
  LanguageOverview,
  MistakeItem,
  ProgressStats,
  VerbTrack,
  WordLookup,
} from './src/api/client';
import { GlassTab, GlassTabBar } from './src/components/GlassTabBar';
import { LanguagePickerModal } from './src/components/LanguagePickerModal';
import { uiStrings } from './src/i18n';
import {
  clearLocalData,
  ensureWordImageCached,
  flushPendingAnswers,
  loadLanguagePrefs,
  loadOfflineSnapshot,
  loadPendingAnswers,
  mergeExerciseCache,
  saveLanguagePrefs,
  saveOfflineSnapshot,
} from './src/offline';
import { MistakesScreen } from './src/screens/MistakesScreen';
import { SettingsScreen } from './src/screens/SettingsScreen';
import { ExternalPracticeSession, TodayScreen } from './src/screens/TodayScreen';
import { VerbsScreen } from './src/screens/VerbsScreen';
import { WordsScreen } from './src/screens/WordsScreen';
import { colors } from './src/theme';

SplashScreen.preventAutoHideAsync().catch(() => undefined);

type TabKey = 'today' | 'verbs' | 'words' | 'mistakes' | 'settings';

export default function App() {
  const [fontsLoaded] = useFonts({
    Archivo_600SemiBold,
    Archivo_700Bold,
    Archivo_900Black,
  });

  const initialPrefs = useMemo(() => loadLanguagePrefs(), []);

  const [tab, setTab] = useState<TabKey>('today');
  const [learningLanguage, setLearningLanguage] = useState(initialPrefs.learningLanguage);
  const [fallbackLanguage, setFallbackLanguage] = useState(initialPrefs.fallbackLanguage);
  const [languagesOverview, setLanguagesOverview] = useState<LanguageOverview | null>(null);
  const [languagePickerOpen, setLanguagePickerOpen] = useState(false);
  const [savingLanguages, setSavingLanguages] = useState(false);
  const [languageError, setLanguageError] = useState<string | null>(null);

  const [dailyWord, setDailyWord] = useState<DailyWord | null>(null);
  const [exercises, setExercises] = useState<ExerciseItem[]>([]);
  const [progress, setProgress] = useState<ProgressStats | null>(null);
  const [words, setWords] = useState<DailyWord[]>([]);
  const [wordLookups, setWordLookups] = useState<WordLookup[]>([]);
  const [verbs, setVerbs] = useState<VerbTrack[]>([]);
  const [mistakes, setMistakes] = useState<MistakeItem[]>([]);
  const [settings, setSettings] = useState<AiSettingsSummary | null>(null);
  const [isOffline, setIsOffline] = useState(false);
  const [pendingSyncCount, setPendingSyncCount] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [externalSession, setExternalSession] = useState<ExternalPracticeSession | null>(null);

  const requestSeq = useRef(0);
  const exercisesRef = useRef<ExerciseItem[]>([]);
  const learningLangRef = useRef(learningLanguage);

  useEffect(() => {
    exercisesRef.current = exercises;
  }, [exercises]);

  useEffect(() => {
    learningLangRef.current = learningLanguage;
  }, [learningLanguage]);

  // Hydrate immediately from on-device per-language offline storage.
  const hydrateFromCache = useCallback((lang: string) => {
    const cached = loadOfflineSnapshot(lang);
    const pending = loadPendingAnswers();
    setPendingSyncCount(pending.length);
    if (cached) {
      setDailyWord(cached.dailyWord);
      setExercises(cached.exercises);
      setWords(cached.words);
      setWordLookups(cached.wordLookups ?? []);
      setVerbs(cached.verbs ?? []);
      setMistakes(cached.mistakes);
      setProgress(cached.progress);
      setSettings(cached.settings);
      if (cached.languages) {
        setLanguagesOverview(cached.languages);
      }
    } else {
      setDailyWord(null);
      setExercises([]);
      setWords([]);
      setWordLookups([]);
      setVerbs([]);
      setMistakes([]);
      setProgress(null);
    }
  }, []);

  useEffect(() => {
    hydrateFromCache(initialPrefs.learningLanguage);
  }, [hydrateFromCache, initialPrefs.learningLanguage]);

  // Resolves true only when the server reload succeeded (false: offline path or superseded by a newer load).
  const loadAll = useCallback(async (expectedLang?: string): Promise<boolean> => {
    const seq = ++requestSeq.current;
    setLoading(true);
    setError(null);
    try {
      const flushResult = await flushPendingAnswers();
      if (seq !== requestSeq.current) return false;
      setPendingSyncCount(flushResult.remaining);

      const [todayRes, wordsRes, lookupsRes, verbsRes, mistakesRes, settingsRes] = await Promise.all([
        api.getToday(),
        api.getWords(),
        api.getWordLookups(),
        api.getVerbs(),
        api.getMistakes(),
        api.getSettings(),
      ]);

      if (seq !== requestSeq.current) return false;

      const activeLearning = todayRes.languages?.learning_language ?? expectedLang ?? learningLangRef.current;
      const activeFallback = todayRes.languages?.fallback_language ?? fallbackLanguage;

      setLearningLanguage(activeLearning);
      setFallbackLanguage(activeFallback);
      saveLanguagePrefs({ learningLanguage: activeLearning, fallbackLanguage: activeFallback });
      if (todayRes.languages) {
        setLanguagesOverview(todayRes.languages);
      }

      const sameLangExercises = exercisesRef.current.filter(
        (ex) => (ex.language ?? 'fr') === activeLearning,
      );
      const mergedExercises = mergeExerciseCache(sameLangExercises, todayRes.exercises);

      setDailyWord(todayRes.daily_word);
      setExercises(mergedExercises);
      setProgress(todayRes.progress);
      setWords(wordsRes.words);
      setWordLookups(lookupsRes.lookups);
      setVerbs(verbsRes.tracks);
      setMistakes(mistakesRes.mistakes);
      setSettings(settingsRes);
      setIsOffline(false);

      saveOfflineSnapshot(
        {
          dailyWord: todayRes.daily_word,
          exercises: mergedExercises,
          words: wordsRes.words,
          wordLookups: lookupsRes.lookups,
          verbs: verbsRes.tracks,
          mistakes: mistakesRes.mistakes,
          progress: todayRes.progress,
          settings: settingsRes,
          languages: todayRes.languages ?? null,
          savedAt: new Date().toISOString(),
        },
        activeLearning,
      );

      for (const wordItem of wordsRes.words.slice(0, 10)) {
        if (wordItem.has_image) {
          void ensureWordImageCached(wordItem.id);
        }
      }
      return true;
    } catch (err) {
      if (seq !== requestSeq.current) return false;
      const targetLang = expectedLang ?? learningLangRef.current;
      const cached = loadOfflineSnapshot(targetLang);
      setPendingSyncCount(loadPendingAnswers().length);
      if (cached && (cached.dailyWord || cached.exercises.length > 0)) {
        setDailyWord(cached.dailyWord);
        setExercises(cached.exercises);
        setWords(cached.words);
        setWordLookups(cached.wordLookups ?? []);
        setVerbs(cached.verbs ?? []);
        setMistakes(cached.mistakes);
        setProgress(cached.progress);
        setSettings(cached.settings);
        setIsOffline(true);
        setError(null);
      } else {
        setIsOffline(true);
        setError(err instanceof Error ? err.message : 'Erreur de connexion au serveur.');
      }
      return false;
    } finally {
      if (seq === requestSeq.current) {
        setLoading(false);
      }
    }
  }, [fallbackLanguage]);

  useEffect(() => {
    void loadAll();
  }, [loadAll]);

  useEffect(() => {
    if (fontsLoaded) {
      SplashScreen.hideAsync().catch(() => undefined);
    }
  }, [fontsLoaded]);

  const handleSaveLanguages = useCallback(
    async (nextLearning: string, nextFallback: string) => {
      setSavingLanguages(true);
      setLanguageError(null);
      try {
        const res = await api.updateLanguagePreferences(nextLearning, nextFallback);
        setLearningLanguage(res.learning_language);
        setFallbackLanguage(res.fallback_language);
        setLanguagesOverview({
          learning_language: res.learning_language,
          fallback_language: res.fallback_language,
          languages: res.languages,
        });
        saveLanguagePrefs({
          learningLanguage: res.learning_language,
          fallbackLanguage: res.fallback_language,
        });
        hydrateFromCache(res.learning_language);
        setLanguagePickerOpen(false);
        await loadAll(res.learning_language);
      } catch (err) {
        const message = err instanceof Error ? err.message : 'Unable to switch language right now.';
        // The save may have landed even though the reply was lost: show only what the server stored.
        try {
          const server = await api.getLanguages();
          setLearningLanguage(server.learning_language);
          setFallbackLanguage(server.fallback_language);
          setLanguagesOverview(server);
          saveLanguagePrefs({
            learningLanguage: server.learning_language,
            fallbackLanguage: server.fallback_language,
          });
          if (server.learning_language === nextLearning && server.fallback_language === nextFallback) {
            hydrateFromCache(server.learning_language);
            setLanguagePickerOpen(false);
            await loadAll(server.learning_language);
            return;
          }
        } catch {
          // Server unreachable: keep the current pair and show the original error.
        }
        setLanguageError(message);
      } finally {
        setSavingLanguages(false);
      }
    },
    [hydrateFromCache, loadAll],
  );

  // Settings -> clear local data: wipe the phone cache, reset what is on screen, then reload from the server.
  const handleClearLocalData = useCallback(async (): Promise<boolean> => {
    clearLocalData();
    exercisesRef.current = [];
    hydrateFromCache(learningLangRef.current);
    setPendingSyncCount(0);
    return loadAll(learningLangRef.current);
  }, [hydrateFromCache, loadAll]);

  const handleWordUpdated = useCallback((updated: DailyWord) => {
    setDailyWord((prev) => (prev && prev.id === updated.id ? updated : prev));
    setWords((prev) => prev.map((w) => (w.id === updated.id ? updated : w)));
  }, []);

  const handleLookupUpserted = useCallback((updated: WordLookup) => {
    const lang = learningLangRef.current;
    if (updated.language && updated.language !== lang) {
      return;
    }
    setWordLookups((prev) => {
      const next = [updated, ...prev.filter((item) => item.id !== updated.id)];
      const cached = loadOfflineSnapshot(lang);
      if (cached) {
        saveOfflineSnapshot({ ...cached, wordLookups: next, savedAt: new Date().toISOString() }, lang);
      }
      return next;
    });
  }, []);

  const handleLookupDeleted = useCallback((lookupId: number) => {
    setWordLookups((prev) => {
      const next = prev.filter((item) => item.id !== lookupId);
      const lang = learningLangRef.current;
      const cached = loadOfflineSnapshot(lang);
      if (cached) {
        saveOfflineSnapshot({ ...cached, wordLookups: next, savedAt: new Date().toISOString() }, lang);
      }
      return next;
    });
  }, []);

  const handleExerciseUpdated = useCallback((updated: ExerciseItem) => {
    setExercises((prev) => prev.map((ex) => (ex.id === updated.id ? updated : ex)));
  }, []);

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

  const pastWords = useMemo(() => {
    if (!dailyWord) return words;
    return words.filter((w) => w.id !== dailyWord.id);
  }, [words, dailyWord]);

  if (!fontsLoaded) {
    return null;
  }

  const t = uiStrings(learningLanguage);

  const tabs: GlassTab[] = [
    { key: 'today', label: t.tabs.today, icon: 'book-outline', activeIcon: 'book' },
    { key: 'verbs', label: t.tabs.verbs, icon: 'flash-outline', activeIcon: 'flash' },
    { key: 'words', label: t.tabs.words, icon: 'bookmark-outline', activeIcon: 'bookmark' },
    {
      key: 'mistakes',
      label: t.tabs.mistakes,
      icon: 'refresh-circle-outline',
      activeIcon: 'refresh-circle',
      badge: progress?.missed_due_count,
    },
    { key: 'settings', label: t.tabs.settings, icon: 'options-outline', activeIcon: 'options' },
  ];

  return (
    <SafeAreaProvider>
      <View style={styles.root}>
        <StatusBar style="auto" />
        {tab === 'today' && (
          <TodayScreen
            dailyWord={dailyWord}
            pastWords={pastWords}
            initialExercises={exercises}
            progress={progress}
            learningLanguage={learningLanguage}
            fallbackLanguage={fallbackLanguage}
            isOffline={isOffline}
            loading={loading}
            error={error}
            onRefresh={() => void loadAll()}
            onProgressUpdated={setProgress}
            onOfflineAnswerQueued={handleOfflineAnswerQueued}
            onOpenWordsTab={() => setTab('words')}
            onOpenLanguagePicker={() => setLanguagePickerOpen(true)}
            onWordUpdated={handleWordUpdated}
            onExerciseUpdated={handleExerciseUpdated}
            externalSession={externalSession}
            onClearExternalSession={() => setExternalSession(null)}
          />
        )}
        {tab === 'verbs' && (
          <VerbsScreen
            tracks={verbs}
            learningLanguage={learningLanguage}
            isOffline={isOffline}
            loading={loading}
            onRefresh={() => void loadAll()}
            onStartVerbSession={(verbExercises, title, category) => {
              setExternalSession({ exercises: verbExercises, title, category });
              setTab('today');
            }}
          />
        )}
        {tab === 'words' && (
          <WordsScreen
            words={words}
            wordLookups={wordLookups}
            learningLanguage={learningLanguage}
            fallbackLanguage={fallbackLanguage}
            isOffline={isOffline}
            loading={loading}
            onRefresh={() => void loadAll()}
            onWordUpdated={handleWordUpdated}
            onLookupUpserted={handleLookupUpserted}
            onLookupDeleted={handleLookupDeleted}
          />
        )}
        {tab === 'mistakes' && (
          <MistakesScreen
            mistakes={mistakes}
            progress={progress}
            learningLanguage={learningLanguage}
            loading={loading}
            onRefresh={() => void loadAll()}
            onStartMistakesReview={(reviewExercises) => {
              setExternalSession({ exercises: reviewExercises, title: t.mistakesTitle });
              setTab('today');
            }}
          />
        )}
        {tab === 'settings' && (
          <SettingsScreen
            settings={settings}
            learningLanguage={learningLanguage}
            fallbackLanguage={fallbackLanguage}
            languagesOverview={languagesOverview}
            offlineCacheCount={exercises.length}
            pendingSyncCount={pendingSyncCount}
            isOffline={isOffline}
            loading={loading}
            onRefresh={() => void loadAll()}
            onClearLocalData={handleClearLocalData}
            onOpenLanguagePicker={() => setLanguagePickerOpen(true)}
            onSettingsSaved={(next) => {
              setSettings(next);
              const cached = loadOfflineSnapshot(learningLanguage);
              if (cached) {
                saveOfflineSnapshot(
                  { ...cached, settings: next, savedAt: new Date().toISOString() },
                  learningLanguage,
                );
              }
            }}
          />
        )}

        <LanguagePickerModal
          visible={languagePickerOpen}
          learningLanguage={learningLanguage}
          fallbackLanguage={fallbackLanguage}
          languagesOverview={languagesOverview}
          saving={savingLanguages}
          error={languageError}
          onClose={() => setLanguagePickerOpen(false)}
          onSave={(l, f) => void handleSaveLanguages(l, f)}
        />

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
