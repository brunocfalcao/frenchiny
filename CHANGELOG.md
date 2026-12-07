# Changelog

All notable changes to Frenchiny are documented here.

## Unreleased

- Dynamic multi-language learning support (configurable learning and fallback languages with German starter deck and localized mobile UI).
- Personal word lookups with async AI generation, on-demand translation, tense/sentence audio playback, retry, and deletion.
- 7-day daily word history, enriched daily word details with English translations, and generated word illustrations with local/mobile caching.
- Dedicated Verbs practice screen grouped by verb focus tracks.
- Local Wi-Fi LAN fallback URLs for `Frenchiny (local)` builds with production mix-up guards.

## v0.1.0 - 2026-11-28

- Initial Laravel 13 API + PostgreSQL + Scarlett workflow engine for intermediate real-life French learning.
- Anonymous-first device authentication, Daily Word, 3-option fill-in-the-blank verb/real-life exercises, spaced review, and mistakes review.
- Tap-to-listen French voice synthesis (ElevenLabs / OpenAI TTS) with server + on-device MP3 caching and English/French sentence switch.
- Encrypted multi-provider AI settings (`/settings` web page with Basic Auth on production + in-app Réglages tab) supporting Claude, GPT, Gemini, and ElevenLabs with primary/fallback routing and reasoning effort.
- Expo SDK 57 iPhone app (`Frenchiny (local)` and `Frenchiny`) with 10-exercise offline cache, offline grading, and automatic answer sync.
