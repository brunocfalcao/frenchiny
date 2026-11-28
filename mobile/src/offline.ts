import { File, Paths } from 'expo-file-system';

import { AiSettingsSummary, api, DailyWord, ExerciseItem, MistakeItem, ProgressStats } from './api/client';

const SNAPSHOT_FILE = 'frenchiny-offline-snapshot.json';
const PENDING_FILE = 'frenchiny-pending-answers.json';

export const OFFLINE_CACHE_TARGET = 10;

export interface OfflineSnapshot {
  dailyWord: DailyWord | null;
  exercises: ExerciseItem[];
  words: DailyWord[];
  mistakes: MistakeItem[];
  progress: ProgressStats | null;
  settings: AiSettingsSummary | null;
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

export function loadOfflineSnapshot(): OfflineSnapshot | null {
  return readJsonFile<OfflineSnapshot>(SNAPSHOT_FILE);
}

export function saveOfflineSnapshot(snapshot: OfflineSnapshot): void {
  writeJsonFile(SNAPSHOT_FILE, snapshot);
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
