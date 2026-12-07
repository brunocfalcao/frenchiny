import { AudioPlayer, createAudioPlayer, setAudioModeAsync } from 'expo-audio';
import { File, Paths } from 'expo-file-system';

import { api } from './api/client';

let activePlayer: AudioPlayer | null = null;
let audioModeConfigured = false;
let playSeq = 0;

async function ensureAudioMode(): Promise<void> {
  if (audioModeConfigured) return;
  await setAudioModeAsync({
    playsInSilentMode: true,
    allowsRecording: false,
  });
  audioModeConfigured = true;
}

export function stopSpeech(): void {
  playSeq++;
  if (activePlayer) {
    try {
      activePlayer.pause();
      activePlayer.remove();
    } catch {
      // Ignore release errors when player was already disposed.
    }
    activePlayer = null;
  }
}

export async function playExerciseSpeech(
  exerciseId: number,
  mode: 'blank' | 'full',
  lang: string,
  onFinished: () => void,
): Promise<boolean> {
  stopSpeech();
  const seq = ++playSeq;

  await ensureAudioMode();

  const target = new File(Paths.document, `frenchiny-tts-${exerciseId}-${mode}-${lang}.mp3`);
  if (!target.exists || target.size === 0) {
    const req = await api.getSpeechRequest(exerciseId, mode, lang);
    await File.downloadFileAsync(req.url, target, {
      headers: req.headers,
      idempotent: true,
    });
  }

  if (seq !== playSeq) {
    return false;
  }

  const player = createAudioPlayer(target.uri);
  activePlayer = player;

  player.addListener('playbackStatusUpdate', (status) => {
    if (status.didJustFinish) {
      if (activePlayer === player) {
        try {
          player.remove();
        } catch {
          // Ignore already removed player.
        }
        activePlayer = null;
      }
      if (seq === playSeq) {
        onFinished();
      }
    }
  });

  player.play();
  return true;
}

export async function playWordSpeech(
  wordId: number,
  part: 'word' | 'example',
  lang: string,
  onFinished: () => void,
): Promise<boolean> {
  stopSpeech();
  const seq = ++playSeq;

  await ensureAudioMode();

  const target = new File(Paths.document, `frenchiny-word-tts-${wordId}-${part}-${lang}.mp3`);
  if (!target.exists || target.size === 0) {
    const req = await api.getWordSpeechRequest(wordId, part, lang);
    await File.downloadFileAsync(req.url, target, {
      headers: req.headers,
      idempotent: true,
    });
  }

  if (seq !== playSeq) {
    return false;
  }

  const player = createAudioPlayer(target.uri);
  activePlayer = player;

  player.addListener('playbackStatusUpdate', (status) => {
    if (status.didJustFinish) {
      if (activePlayer === player) {
        try {
          player.remove();
        } catch {
          // Ignore already removed player.
        }
        activePlayer = null;
      }
      if (seq === playSeq) {
        onFinished();
      }
    }
  });

  player.play();
  return true;
}

export async function playWordLookupSpeech(
  lookupId: number,
  lang: string,
  onFinished: () => void,
  tense?: string,
  index?: number,
): Promise<boolean> {
  stopSpeech();
  const seq = ++playSeq;

  await ensureAudioMode();

  const suffix = tense !== undefined && index !== undefined ? `${tense}-${index}` : 'word';
  const target = new File(Paths.document, `frenchiny-lookup-tts-${lookupId}-${suffix}-${lang}.mp3`);
  if (!target.exists || target.size === 0) {
    const req = await api.getWordLookupSpeechRequest(lookupId, lang, tense, index);
    await File.downloadFileAsync(req.url, target, {
      headers: req.headers,
      idempotent: true,
    });
  }

  if (seq !== playSeq) {
    return false;
  }

  const player = createAudioPlayer(target.uri);
  activePlayer = player;

  player.addListener('playbackStatusUpdate', (status) => {
    if (status.didJustFinish) {
      if (activePlayer === player) {
        try {
          player.remove();
        } catch {
          // Ignore already removed player.
        }
        activePlayer = null;
      }
      if (seq === playSeq) {
        onFinished();
      }
    }
  });

  player.play();
  return true;
}
