import Constants from 'expo-constants';
import * as Crypto from 'expo-crypto';
import * as SecureStore from 'expo-secure-store';

const TOKEN_KEY = 'frenchiny_auth_token';
const DEVICE_KEY = 'frenchiny_device_id';

const API_URL: string =
  (Constants.expoConfig?.extra?.apiUrl as string | undefined) ?? 'http://frenchiny.app.test/api';
const EXTRA_API_URLS = Constants.expoConfig?.extra?.apiUrls as string[] | undefined;
const API_URLS: string[] =
  Array.isArray(EXTRA_API_URLS) && EXTRA_API_URLS.length > 0 ? EXTRA_API_URLS : [API_URL];
const TUNNEL_PASS: string | undefined = Constants.expoConfig?.extra?.tunnelPass as string | undefined;

let activeApiUrl: string = API_URLS[0] ?? API_URL;

function headersForBase(baseUrl: string): Record<string, string> {
  return TUNNEL_PASS && baseUrl.startsWith('https://') ? { 'X-Frenchiny-Tunnel-Pass': TUNNEL_PASS } : {};
}

function orderedApiUrls(): string[] {
  const rest = API_URLS.filter((u) => u !== activeApiUrl);
  return [activeApiUrl, ...rest];
}

async function fetchWithTimeout(url: string, init: RequestInit, timeoutMs: number): Promise<Response> {
  const controller = new AbortController();
  let timedOut = false;
  const timer = setTimeout(() => {
    timedOut = true;
    controller.abort();
  }, timeoutMs);
  try {
    return await fetch(url, { ...init, signal: controller.signal });
  } catch (err) {
    if (timedOut) {
      throw Object.assign(new Error('Le serveur met trop de temps à répondre.'), { timedOut: true });
    }
    throw err;
  } finally {
    clearTimeout(timer);
  }
}

async function fetchAcrossEndpoints(
  path: string,
  buildInit: (baseUrl: string) => RequestInit,
  replayOnTimeout = true,
): Promise<Response> {
  const candidates = orderedApiUrls();
  let lastError: unknown = null;
  let lastResponse: Response | null = null;

  for (const baseUrl of candidates) {
    const isLan = baseUrl.startsWith('http://');
    const timeoutMs = isLan && candidates.length > 1 ? 3500 : 12000;
    try {
      const response = await fetchWithTimeout(`${baseUrl}${path}`, buildInit(baseUrl), timeoutMs);
      if (response.status >= 500 && candidates.length > 1) {
        lastResponse = response;
        continue;
      }
      activeApiUrl = baseUrl;
      return response;
    } catch (err) {
      // A timed-out write may already be running on the server: never send it again to another host.
      if (!replayOnTimeout && (err as { timedOut?: boolean }).timedOut === true) {
        throw err;
      }
      lastError = err;
    }
  }

  if (lastResponse !== null) {
    return lastResponse;
  }

  throw lastError instanceof Error ? lastError : new Error('Connexion au serveur impossible.');
}

export interface DailyWordExample {
  fr: string;
  en: string;
}

export interface DailyWordMiniDrill {
  sentence_with_blank: string;
  full_sentence: string;
  sentence_en: string | null;
  missing_word: string;
  options: string[];
  explanation_fr: string;
  explanation_en?: string | null;
}

export interface DailyWord {
  id: number;
  language?: string;
  fallback_language?: string;
  has_fallback_translation?: boolean;
  word_date: string;
  word: string;
  word_en?: string | null;
  part_of_speech: string;
  part_of_speech_en?: string | null;
  level: string;
  definition_fr: string;
  definition_en?: string | null;
  example_sentence_fr: string;
  example_en: string | null;
  extra_examples: DailyWordExample[];
  synonyms_fr: string[];
  synonyms_en?: string[];
  trap_fr: string | null;
  trap_en?: string | null;
  usage_note_fr: string;
  usage_note_en?: string | null;
  has_image: boolean;
  mini_drill: DailyWordMiniDrill[];
  source: string;
}

export interface WordLookupExample {
  scenario: string;
  scenario_translation?: string | null;
  sentence: string;
  translation?: string | null;
}

export interface WordLookupTenseGroup {
  tense_key: 'present' | 'passe_compose' | 'imparfait' | 'futur' | string;
  tense_label: string;
  examples: WordLookupExample[];
}

export interface WordLookup {
  id: number;
  language: string;
  fallback_language: string;
  has_fallback_translation: boolean;
  query_word: string;
  status: 'generating' | 'ready' | 'failed';
  canonical_word: string;
  word_translation: string | null;
  part_of_speech: string | null;
  part_of_speech_translation: string | null;
  meaning: string | null;
  meaning_translation: string | null;
  sentences: WordLookupTenseGroup[];
  source: string;
  error_message: string | null;
  generated_at: string | null;
  updated_at: string;
}

export interface LanguageStat {
  code: string;
  name_en: string;
  native_name: string;
  locale: string;
  flag: string;
  words_count: number;
  attempted_count: number;
  mastered_count: number;
  missed_due_count: number;
  streak_days: number;
}

export interface LanguageOverview {
  learning_language: string;
  fallback_language: string;
  languages: LanguageStat[];
}

export interface VerbPattern {
  trigger: string;
  example: string;
  highlight: string;
}

export interface VerbTrack {
  key: string;
  language?: string;
  title_fr: string;
  subtitle_fr: string;
  level: string;
  icon: string;
  accent: 'blue' | 'amber' | 'green';
  rule_title_fr: string;
  rule_summary_fr: string;
  patterns: VerbPattern[];
  trap_fr: string;
  ai_focus_topic: string;
  total_exercises: number;
  mastered_count: number;
  due_count: number;
  exercises: ExerciseItem[];
}

export interface ExerciseItem {
  id: number;
  language?: string;
  fallback_language?: string;
  has_fallback_translation?: boolean;
  sentence_with_blank: string;
  full_sentence: string;
  sentence_en: string | null;
  missing_word: string;
  explanation_fr: string;
  explanation_en?: string | null;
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
  language?: string;
  fallback_language?: string;
  daily_goal: number;
  daily_completed: number;
  daily_correct: number;
  daily_done: boolean;
  streak_days: number;
  missed_due_count: number;
  total_mastered: number;
  is_generating: boolean;
}

export interface DailyHistoryDay {
  date: string;
  is_today: boolean;
  daily_word: DailyWord | null;
  word_status: 'ready' | 'generating' | 'unavailable';
  attempts: number;
  correct: number;
  goal: number;
  goal_met: boolean;
  practiced: boolean;
  streak_days: number;
}

export interface DailyHistoryResponse {
  language: string;
  days: DailyHistoryDay[];
}

export interface TodayResponse {
  daily_word: DailyWord | null;
  exercises: ExerciseItem[];
  progress: ProgressStats;
  languages?: LanguageOverview;
}

export interface AnswerResponse {
  correct: boolean;
  chosen_option: string;
  missing_word: string;
  full_sentence: string;
  explanation_fr: string;
  explanation_en?: string | null;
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
  const response = await fetchAcrossEndpoints('/auth/device', (baseUrl) => ({
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...headersForBase(baseUrl),
    },
    body: JSON.stringify({
      device_id: deviceId,
      device_name: 'iPhone',
    }),
  }));

  if (!response.ok) {
    throw new Error('Connexion au serveur local impossible.');
  }

  const data = (await response.json()) as { token: string };
  cachedToken = data.token;
  await SecureStore.setItemAsync(TOKEN_KEY, data.token);
  return data.token;
}

async function request<T>(
  path: string,
  init: RequestInit = {},
  retried = false,
  options: { replayOnTimeout?: boolean } = {},
): Promise<T> {
  const token = await ensureToken(retried);

  const response = await fetchAcrossEndpoints(
    path,
    (baseUrl) => ({
      ...init,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Authorization: `Bearer ${token}`,
        ...headersForBase(baseUrl),
        ...(init.headers ?? {}),
      },
    }),
    options.replayOnTimeout ?? true,
  );

  if (response.status === 401 && !retried) {
    cachedToken = null;
    await SecureStore.deleteItemAsync(TOKEN_KEY);
    return request<T>(path, init, true, options);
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

  getDailyHistory(): Promise<DailyHistoryResponse> {
    return request<DailyHistoryResponse>('/today/history');
  },

  submitAnswer(exerciseId: number, chosenOption: string): Promise<AnswerResponse> {
    return request<AnswerResponse>(`/exercises/${exerciseId}/answer`, {
      method: 'POST',
      body: JSON.stringify({ chosen_option: chosenOption }),
    });
  },

  nextPractice(params: { excludeIds?: number[]; mistakesOnly?: boolean; category?: string; limit?: number } = {}): Promise<{
    exercises: ExerciseItem[];
    progress: ProgressStats;
  }> {
    return request('/practice/next', {
      method: 'POST',
      body: JSON.stringify({
        exclude_ids: params.excludeIds ?? [],
        mistakes_only: params.mistakesOnly ?? false,
        category: params.category ?? null,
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

  getWordLookups(): Promise<{ lookups: WordLookup[] }> {
    return request('/word-lookups');
  },

  createWordLookup(word: string): Promise<{ lookup: WordLookup; queued: boolean }> {
    return request(
      '/word-lookups',
      {
        method: 'POST',
        body: JSON.stringify({ word }),
      },
      false,
      { replayOnTimeout: false },
    );
  },

  getWordLookup(lookupId: number): Promise<{ lookup: WordLookup }> {
    return request(`/word-lookups/${lookupId}`);
  },

  retryWordLookup(lookupId: number): Promise<{ lookup: WordLookup; queued: boolean }> {
    return request(
      `/word-lookups/${lookupId}/retry`,
      { method: 'POST' },
      false,
      { replayOnTimeout: false },
    );
  },

  translateWordLookup(lookupId: number): Promise<{ lookup: WordLookup }> {
    return request(`/word-lookups/${lookupId}/translate`, { method: 'POST' });
  },

  deleteWordLookup(lookupId: number): Promise<{ deleted: boolean }> {
    return request(
      `/word-lookups/${lookupId}`,
      { method: 'DELETE' },
      false,
      { replayOnTimeout: false },
    );
  },

  getLanguages(): Promise<LanguageOverview> {
    return request('/languages');
  },

  updateLanguagePreferences(
    learningLanguage: string,
    fallbackLanguage: string,
  ): Promise<{ saved: boolean } & LanguageOverview> {
    return request(
      '/preferences/language',
      {
        method: 'PUT',
        body: JSON.stringify({
          learning_language: learningLanguage,
          fallback_language: fallbackLanguage,
        }),
      },
      false,
      { replayOnTimeout: false },
    );
  },

  translateWord(wordId: number): Promise<{ word: DailyWord }> {
    return request(`/words/${wordId}/translate`, { method: 'POST' });
  },

  translateExercise(exerciseId: number): Promise<{ exercise: ExerciseItem }> {
    return request(`/exercises/${exerciseId}/translate`, { method: 'POST' });
  },

  getVerbs(): Promise<{ tracks: VerbTrack[]; progress: ProgressStats }> {
    return request('/verbs');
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
    lang: string,
  ): Promise<{ url: string; headers: Record<string, string> }> {
    const token = await ensureToken(false);
    const baseUrl = activeApiUrl;
    return {
      url: `${baseUrl}/exercises/${exerciseId}/speech?mode=${mode}&lang=${encodeURIComponent(lang)}`,
      headers: {
        Accept: 'audio/mpeg',
        Authorization: `Bearer ${token}`,
        ...headersForBase(baseUrl),
      },
    };
  },

  async getWordSpeechRequest(
    wordId: number,
    part: 'word' | 'example',
    lang: string,
  ): Promise<{ url: string; headers: Record<string, string> }> {
    const token = await ensureToken(false);
    const baseUrl = activeApiUrl;
    return {
      url: `${baseUrl}/words/${wordId}/speech?part=${part}&lang=${encodeURIComponent(lang)}`,
      headers: {
        Accept: 'audio/mpeg',
        Authorization: `Bearer ${token}`,
        ...headersForBase(baseUrl),
      },
    };
  },

  async getWordLookupSpeechRequest(
    lookupId: number,
    lang: string,
    tense?: string,
    index?: number,
  ): Promise<{ url: string; headers: Record<string, string> }> {
    const token = await ensureToken(false);
    const baseUrl = activeApiUrl;
    const params = new URLSearchParams({ lang });
    if (tense !== undefined && index !== undefined) {
      params.set('tense', tense);
      params.set('index', String(index));
    }
    return {
      url: `${baseUrl}/word-lookups/${lookupId}/speech?${params.toString()}`,
      headers: {
        Accept: 'audio/mpeg',
        Authorization: `Bearer ${token}`,
        ...headersForBase(baseUrl),
      },
    };
  },

  async getWordImageRequest(wordId: number): Promise<{ url: string; headers: Record<string, string> }> {
    const token = await ensureToken(false);
    const baseUrl = activeApiUrl;
    return {
      url: `${baseUrl}/words/${wordId}/image`,
      headers: {
        Accept: 'image/*',
        Authorization: `Bearer ${token}`,
        ...headersForBase(baseUrl),
      },
    };
  },
};
