# frenchiny.app mobile — Project Guidance

Read `../PROJECT.md` first.

- Expo SDK `~57.0.26` / React Native `0.86.3`, iPhone portrait-first, local install only.
- 100% French UI copy (with optional English sentence/example toggle), illustrated Daily Words, and 5 visual Verb Trainer tracks.
- Follows Taxiny's flat control family (`src/theme.ts`, `src/components/flat/SlantEnd.tsx`, `src/components/flat/FlatControls.tsx`, `src/components/GlassTabBar.tsx`).
- Every visible control uses theme tokens (`colors`, `gap`, `tap`, `radius`, `type`).
- iOS 26+ requires UIScene lifecycle adoption (`./plugins/withSceneLifecycle` in `app.config.js` adding `UIApplicationSceneManifest` and `SceneDelegate`); without it, the app traps on launch (`EXC_BREAKPOINT` in `___UIApplicationEvaluateRuntimeIssueForNoSceneLifecycleAdoption_block_invoke`, 2026-11-28).
- Keep `expo-asset` pinned to SDK 57 (`57.0.22`) alongside `expo-audio`; an unpinned SDK 58 `expo-asset` fails bundling on `expo/internal/bundle-origin` (2026-11-28).
- Always default newly added array/boolean fields (`?? []`, `Boolean(...)`) when rendering cached offline snapshots, because installed iPhones hydrate from the prior version's on-device JSON before the first network refresh finishes (2026-11-28).
- Local iPhone builds (`local` variant) inject the Mac's Wi-Fi LAN IP and Bonjour `.local` address at build time (never committed to git) ahead of `https://mac.frenchiny.com/api` with automatic failover, so home Wi-Fi sync keeps working even when corporate VPN blocks Cloudflare Tunnel port 7844 (2026-11-28).
- When the English switch is toggled on a Word of the Day card or detail sheet, translate every French element on that screen (the expression itself, part of speech, definition, examples, synonyms, trap, usage note, section headings, audio label, and mini-quiz prompts/explanations) — never just a single sentence (2026-11-28).
- Always build screens with native iOS patterns (iOS search bar, segmented controls, inset-grouped lists with hairline dividers, borderless sheet headers with grabber and circular close button) — never web-style bordered form cards or stacked boxed lists (2026-12-05: Bruno flagged the first Word Lookup UI as too web-based).
