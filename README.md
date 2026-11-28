# Frenchiny

Personal iPhone app and Laravel API for intermediate real-life French immersion.

## Architecture

- **Backend**: Laravel 13 + PostgreSQL + Sanctum (anonymous-first device auth) + Scarlett (`brunocfalcao/scarlett`) for asynchronous LLM generation workflows.
- **Mobile (`mobile/`)**: Expo SDK 57 / React Native iPhone app, 100% French UI, flat slanted-ribbon design language, Light & Dark Mode, on-device offline cache (10-exercise reserve + pending answer sync), and tap-to-listen French voice playback.
- **AI Routing & Settings (`/settings` and in-app Réglages tab)**: Encrypted provider API keys and primary/fallback routing with configurable reasoning effort across **Text**, **Voice**, and **Images** (Claude, GPT, Gemini, ElevenLabs).

## Local Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
```

### Mobile (iPhone)

```bash
cd mobile
npm install
npm run typecheck
```

Create `mobile/.env.local` (gitignored) with your Apple signing settings and local tunnel pass before running `mobile/scripts/deploy-iphone.sh local`.

## Verification

```bash
php artisan test
cd mobile && npm run typecheck
```
