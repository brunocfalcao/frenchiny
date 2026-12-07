import { Directory, File, Paths } from 'expo-file-system';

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
} from './api/client';

const LEGACY_SNAPSHOT_FILE = 'frenchiny-offline-snapshot.json';
const LANG_PREFS_FILE = 'frenchiny-language-prefs.json';
const PENDING_FILE = 'frenchiny-pending-answers.json';

export const OFFLINE_CACHE_TARGET = 10;

export interface LanguagePrefs {
  learningLanguage: string;
  fallbackLanguage: string;
}

export interface OfflineSnapshot {
  dailyWord: DailyWord | null;
  exercises: ExerciseItem[];
  words: DailyWord[];
  wordLookups?: WordLookup[];
  verbs?: VerbTrack[];
  mistakes: MistakeItem[];
  progress: ProgressStats | null;
  settings: AiSettingsSummary | null;
  languages?: LanguageOverview | null;
  savedAt: string;
}

export interface PendingAnswer {
  exerciseId: number;
  chosenOption: string;
  answeredAt: string;
}

function readJsonFile<T>(filename: string): T | null {
  try {
    const file = new File(Paths.document, filename);
    if (!file.exists) return null;
    const raw = file.textSync();
    if (!raw) return null;
    return JSON.parse(raw) as T;
  } catch {
    return null;
  }
}

function writeJsonFile(filename: string, data: unknown): void {
  try {
    const file = new File(Paths.document, filename);
    file.write(JSON.stringify(data));
  } catch {
    // Non-fatal: keep in-memory state if device storage is momentarily unavailable.
  }
}

function snapshotFilename(learningLanguage: string): string {
  const safe = learningLanguage.replace(/[^a-z]/gi, '').toLowerCase() || 'fr';
  return `frenchiny-offline-snapshot-${safe}.json`;
}

export function loadLanguagePrefs(): LanguagePrefs {
  return readJsonFile<LanguagePrefs>(LANG_PREFS_FILE) ?? {
    learningLanguage: 'fr',
    fallbackLanguage: 'en',
  };
}

export function saveLanguagePrefs(prefs: LanguagePrefs): void {
  writeJsonFile(LANG_PREFS_FILE, prefs);
}

export function loadOfflineSnapshot(learningLanguage = 'fr'): OfflineSnapshot | null {
  const perLang = readJsonFile<OfflineSnapshot>(snapshotFilename(learningLanguage));
  if (perLang) {
    return perLang;
  }
  if (learningLanguage === 'fr') {
    return readJsonFile<OfflineSnapshot>(LEGACY_SNAPSHOT_FILE);
  }
  return null;
}

export function saveOfflineSnapshot(snapshot: OfflineSnapshot, learningLanguage = 'fr'): void {
  writeJsonFile(snapshotFilename(learningLanguage), snapshot);
}

export function loadPendingAnswers(): PendingAnswer[] {
  return readJsonFile<PendingAnswer[]>(PENDING_FILE) ?? [];
}

export function savePendingAnswers(items: PendingAnswer[]): void {
  writeJsonFile(PENDING_FILE, items);
}

export function enqueuePendingAnswer(exerciseId: number, chosenOption: string): PendingAnswer[] {
  const existing = loadPendingAnswers();
  const next = [
    ...existing,
    { exerciseId, chosenOption, answeredAt: new Date().toISOString() },
  ];
  savePendingAnswers(next);
  return next;
}

/**
 * Flushes offline-recorded answers to the server sequentially, removing each
 * entry only after server confirmation.
 */
export async function flushPendingAnswers(): Promise<{ synced: number; remaining: number }> {
  const queue = loadPendingAnswers();
  if (queue.length === 0) {
    return { synced: 0, remaining: 0 };
  }

  let synced = 0;
  const remaining: PendingAnswer[] = [];

  for (let i = 0; i < queue.length; i++) {
    const item = queue[i];
    try {
      await api.submitAnswer(item.exerciseId, item.chosenOption);
      synced++;
    } catch {
      // Stop on network failure and keep unsent items in order.
      remaining.push(...queue.slice(i));
      break;
    }
  }

  savePendingAnswers(remaining);
  return { synced, remaining: remaining.length };
}

/**
 * Merges incoming exercises into the rolling offline cache, keeping at least
 * OFFLINE_CACHE_TARGET unique exercises ready for offline study.
 */
export function mergeExerciseCache(existing: ExerciseItem[], incoming: ExerciseItem[]): ExerciseItem[] {
  const map = new Map<number, ExerciseItem>();
  for (const ex of incoming) {
    map.set(ex.id, ex);
  }
  for (const ex of existing) {
    if (!map.has(ex.id)) {
      map.set(ex.id, ex);
    }
  }
  return Array.from(map.values()).slice(0, Math.max(OFFLINE_CACHE_TARGET, incoming.length));
}

const inFlightImages = new Map<number, Promise<string | null>>();

export function getCachedWordImageUri(wordId: number): string | null {
  try {
    const file = new File(Paths.document, `frenchiny-word-img-${wordId}.jpg`);
    if (file.exists && file.size > 0) {
      return file.uri;
    }
  } catch {
    // Ignore file check errors.
  }

  return null;
}

export async function ensureWordImageCached(wordId: number): Promise<string | null> {
  const existing = getCachedWordImageUri(wordId);
  if (existing) {
    return existing;
  }

  const pending = inFlightImages.get(wordId);
  if (pending) {
    return pending;
  }

  const job = (async (): Promise<string | null> => {
    try {
      const target = new File(Paths.document, `frenchiny-word-img-${wordId}.jpg`);
      const req = await api.getWordImageRequest(wordId);
      await File.downloadFileAsync(req.url, target, {
        headers: req.headers,
        idempotent: true,
      });
      if (target.exists && target.size > 0) {
        return target.uri;
      }
      return null;
    } catch {
      return null;
    } finally {
      inFlightImages.delete(wordId);
    }
  })();

  inFlightImages.set(wordId, job);
  return job;
}

/**
 * Removes everything this app cached on the phone: the offline snapshots (every
 * learning language), the pending-answers queue and the cached word images.
 * Keeps the language preferences (and the login token, which lives in SecureStore).
 * Tries every file, then throws the first failure so the caller can show it.
 */
export function clearLocalData(): void {
  let failure: unknown = null;
  for (const entry of new Directory(Paths.document).list()) {
    const name = entry.name;
    const isSnapshot =
      name === LEGACY_SNAPSHOT_FILE || (name.startsWith('frenchiny-offline-snapshot-') && name.endsWith('.json'));
    const isImage = name.startsWith('frenchiny-word-img-') && name.endsWith('.jpg');
    if (!isSnapshot && !isImage && name !== PENDING_FILE) continue;
    try {
      entry.delete();
    } catch (err) {
      failure = failure ?? err;
    }
  }
  if (failure) throw failure;
}
