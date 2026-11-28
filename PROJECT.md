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
- Mobile typecheck: `cd mobile && npx tsc --noEmit`
