# frenchiny.app — Project Guidance

Shared project instructions for Codex, Claude, and Antigravity.

## Purpose and boundaries

Personal local-only iPhone app (not App Store) for learning intermediate real-life French. Built on the same architecture as `taxiny.app`: Laravel 13 API + PostgreSQL + Scarlett (`brunocfalcao/scarlett`) for asynchronous LLM generation workflows + Expo SDK 57 / React Native iPhone app in `mobile/`.

All user-facing copy in the mobile app is 100% in French. MVP v1 is text-only (no audio yet).

## Working rules

- Bruno owns product decisions; the agent owns technical choices.
- Never use `cascadeOnDelete()` / `ON DELETE CASCADE` in migrations; use `restrictOnDelete()` or `nullOnDelete()`.
- All asynchronous LLM generation runs on Scarlett (`brunocfalcao/scarlett`) through `App\Services\Workflows\FrenchinyWorkflows` and `App\Steps\*`.
- Scarlett `Step::handle()` resolves container services via `app(...)` and returns serializable payloads only.
- Request paths never wait on AI. Starter content and today's word are started through Scarlett (`FrenchinyWorkflows`) and the request returns at once (2026-11-30: a language switch timed out for 18–40 s on inline AI).
- A timed-out write is never re-sent to another host, because the server may still be working on it. The app re-reads the server state and shows only what was stored (2026-11-30).
- A generated JSON reply that hits its `max_tokens` cap is cut mid-object and fails as "no JSON". Daily word budget is 3000 tokens; check `stop_reason` before blaming the parser (2026-11-30: Word of the Day for every AI language had failed since 29 Nov).
- Mobile UI follows Taxiny's flat design family: theme tokens from `mobile/src/theme.ts`, shared flat components with the signature slanted ribbon (`SlantEnd` / `TapEnd`), minimum 48pt tap targets, full Light & Dark Mode support.

## Code map

- `routes/api.php` — mobile API endpoints
- `app/Http/Controllers/Api/` — API controllers
- `app/Http/Requests/` — Form Requests
- `app/Services/Ai/` — `FrenchAiClient` contract, `AnthropicFrenchAiClient`, `FallbackFrenchDeck`
- `app/Services/Learning/` — `DailyLearningService`, `SpacedReviewService`
- `app/Services/Workflows/FrenchinyWorkflows.php` — Scarlett workflow dispatcher
- `app/Steps/` — Scarlett steps (`BaseFrenchinyStep`, `GenerateDailyWordStep`, `GenerateExerciseBatchStep`)
- `mobile/` — Expo SDK 57 / React Native iPhone client

## Verification

- Backend tests: `php artisan test` (targets `frenchiny_test` PostgreSQL database)
- Keep `ANTHROPIC_API_KEY`, `OPENAI_API_KEY`, `GEMINI_API_KEY`, and `ELEVENLABS_API_KEY` empty in `phpunit.xml` so automated tests never trigger live paid AI calls when real keys exist in `.env` (2026-11-28).
- Mobile typecheck: `cd mobile && npx tsc --noEmit`
