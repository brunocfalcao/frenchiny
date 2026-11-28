# frenchiny.app mobile — Project Guidance

Read `../PROJECT.md` first.

- Expo SDK `~57.0.26` / React Native `0.86.3`, iPhone portrait-first, local install only.
- 100% French UI copy, text-only for MVP v1.
- Follows Taxiny's flat control family (`src/theme.ts`, `src/components/flat/SlantEnd.tsx`, `src/components/flat/FlatControls.tsx`, `src/components/GlassTabBar.tsx`).
- Every visible control uses theme tokens (`colors`, `gap`, `tap`, `radius`, `type`).
- iOS 26+ requires UIScene lifecycle adoption (`./plugins/withSceneLifecycle` in `app.config.js` adding `UIApplicationSceneManifest` and `SceneDelegate`); without it, the app traps on launch (`EXC_BREAKPOINT` in `___UIApplicationEvaluateRuntimeIssueForNoSceneLifecycleAdoption_block_invoke`, 2026-11-28).
- Keep `expo-asset` pinned to SDK 57 (`57.0.22`) alongside `expo-audio`; an unpinned SDK 58 `expo-asset` fails bundling on `expo/internal/bundle-origin` (2026-11-28).
