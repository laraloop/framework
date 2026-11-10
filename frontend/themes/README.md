# Included themes

The six skins originate from the read-only Laraloop UI prototype, `src/theme/presets/`.
Palette configurations and generation receipts preserve the original `astryx-oklch-v1`
provenance. Component styles, status colors and chart series inherit Neutral 0.7.11.

`pnpm --filter @laraloop/core build:themes` uses the native Astryx CLI in standalone mode.
It generates `laraloop-SKIN.js`, `.d.ts` and `.css` beside each source; these outputs are
ignored and must not be edited. Build, typecheck and watch prepare them automatically.
After editing a token, run `build:themes` again while the core/host watchers are running.
