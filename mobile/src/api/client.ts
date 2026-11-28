import Constants from 'expo-constants';
import * as Crypto from 'expo-crypto';
import * as SecureStore from 'expo-secure-store';

const TOKEN_KEY = 'frenchiny_auth_token';
const DEVICE_KEY = 'frenchiny_device_id';

const API_URL: string =
  (Constants.expoConfig?.extra?.apiUrl as string | undefined) ?? 'http://frenchiny.app.test/api';
const TUNNEL_PASS: string | undefined = Constants.expoConfig?.extra?.tunnelPass as string | undefined;

function tunnelHeaders(): Record<string, string> {
  return TUNNEL_PASS ? { 'X-Frenchiny-Tunnel-Pass': TUNNEL_PASS } : {};
}

export interface DailyWord {
  id: number;
  word_date: string;
  word: string;
  part_of_speech: string;
  level: string;
  definition_fr: string;
  example_sentence_fr: string;
  usage_note_fr: string;
  source: string;
}

export interface ExerciseItem {
  id: number;
  sentence_with_blank: string;
  full_sentence: string;
  sentence_en: string | null;
  missing_word: string;
  explanation_fr: string;
  options: string[];
  verb_infinitive: string | null;
  category: string;
  difficulty: string;
  source: string;
}

export interface AiModelOption {
  id: string;
  label: string;
  capabilities: string[];
}

export interface AiProviderState {
  code: string;
  label: string;
  capabilities: string[];
  models: AiModelOption[];
  has_key: boolean;
  key_source: 'saved' | 'env' | 'missing';
  masked_key: string | null;
}

export interface AiSlotConfig {
  configured: boolean;
  provider: string;
  model: string;
  effort: string;
  has_custom_key: boolean;
  masked_custom_key: string | null;
}

export interface AiSettingsSummary {
  providers: Record<string, AiProviderState>;
  lanes: Record<'text' | 'voice' | 'images', Record<'primary' | 'fallback', AiSlotConfig>>;
  efforts: string[];
}

export interface ProgressStats {
  daily_goal: number;
  daily_completed: number;
  daily_correct: number;
  daily_done: boolean;
  streak_days: number;
  missed_due_count: number;
  total_mastered: number;
  is_generating: boolean;
}

export interface TodayResponse {
  daily_word: DailyWord;
  exercises: ExerciseItem[];
  progress: ProgressStats;
}

export interface AnswerResponse {
  correct: boolean;
  chosen_option: string;
  missing_word: string;
  full_sentence: string;
  explanation_fr: string;
  verb_infinitive: string | null;
  category: string;
  mastery_level: number;
  progress: ProgressStats;
}

export interface MistakeItem {
  exercise_id: number;
  sentence_with_blank: string;
  full_sentence: string;
  missing_word: string;
  verb_infinitive: string | null;
  category: string;
  difficulty: string;
  explanation_fr: string;
  times_missed: number;
  last_chosen_option: string | null;
  last_answered_at: string | null;
}

let cachedToken: string | null = null;

async function getOrCreateDeviceId(): Promise<string> {
  const existing = await SecureStore.getItemAsync(DEVICE_KEY);
  if (existing && existing.length >= 8) {
    return existing;
  }

  const created = `iphone-${Crypto.randomUUID()}`;
  await SecureStore.setItemAsync(DEVICE_KEY, created);
  return created;
}

async function ensureToken(forceRefresh = false): Promise<string> {
  if (!forceRefresh && cachedToken) {
    return cachedToken;
  }

  if (!forceRefresh) {
    const stored = await SecureStore.getItemAsync(TOKEN_KEY);
    if (stored) {
      cachedToken = stored;
      return stored;
    }
  }

  const deviceId = await getOrCreateDeviceId();
  const response = await fetch(`${API_URL}/auth/device`, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...tunnelHeaders(),
    },
    body: JSON.stringify({
      device_id: deviceId,
      device_name: 'iPhone',
    }),
  });

  if (!response.ok) {
    throw new Error('Connexion au serveur local impossible.');
  }

  const data = (await response.json()) as { token: string };
  cachedToken = data.token;
  await SecureStore.setItemAsync(TOKEN_KEY, data.token);
  return data.token;
}

async function request<T>(path: string, init: RequestInit = {}, retried = false): Promise<T> {
  const token = await ensureToken(retried);

  const response = await fetch(`${API_URL}${path}`, {
    ...init,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: `Bearer ${token}`,
      ...tunnelHeaders(),
      ...(init.headers ?? {}),
    },
  });

  if (response.status === 401 && !retried) {
    cachedToken = null;
    await SecureStore.deleteItemAsync(TOKEN_KEY);
    return request<T>(path, init, true);
  }

  if (!response.ok) {
    throw new Error(`Erreur serveur (${response.status}).`);
  }

  return (await response.json()) as T;
}

export const api = {
  getToday(): Promise<TodayResponse> {
    return request<TodayResponse>('/today');
  },

  submitAnswer(exerciseId: number, chosenOption: string): Promise<AnswerResponse> {
    return request<AnswerResponse>(`/exercises/${exerciseId}/answer`, {
      method: 'POST',
      body: JSON.stringify({ chosen_option: chosenOption }),
    });
  },

  nextPractice(params: { excludeIds?: number[]; mistakesOnly?: boolean; limit?: number } = {}): Promise<{
    exercises: ExerciseItem[];
    progress: ProgressStats;
  }> {
    return request('/practice/next', {
      method: 'POST',
      body: JSON.stringify({
        exclude_ids: params.excludeIds ?? [],
        mistakes_only: params.mistakesOnly ?? false,
        limit: params.limit ?? 5,
      }),
    });
  },

  generateMore(focusTopic?: string): Promise<{ queued: boolean; is_generating: boolean }> {
    return request('/exercises/generate', {
      method: 'POST',
      body: JSON.stringify({
        focus_topic: focusTopic ?? null,
      }),
    });
  },

  getWords(): Promise<{ words: DailyWord[] }> {
    return request('/words');
  },

  getMistakes(): Promise<{ mistakes: MistakeItem[]; progress: ProgressStats }> {
    return request('/mistakes');
  },

  getSettings(): Promise<AiSettingsSummary> {
    return request('/settings');
  },

  saveSettings(payload: {
    provider_keys?: Record<string, string>;
    lanes?: Record<
      string,
      Record<string, { provider: string; model: string; effort: string; custom_api_key?: string }>
    >;
  }): Promise<{ saved: boolean; settings: AiSettingsSummary }> {
    return request('/settings', {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
  },

  async getSpeechRequest(
    exerciseId: number,
    mode: 'blank' | 'full',
    lang: 'fr' | 'en',
  ): Promise<{ url: string; headers: Record<string, string> }> {
    const token = await ensureToken(false);
    return {
      url: `${API_URL}/exercises/${exerciseId}/speech?mode=${mode}&lang=${lang}`,
      headers: {
        Accept: 'audio/mpeg',
        Authorization: `Bearer ${token}`,
        ...tunnelHeaders(),
      },
    };
  },
};
