# DEVFORGE AI Design System (MASTER)

Generated using the installed UI UX Pro Max skill (`uipro` v2.15.0, `.agents/skills/ui-ux-pro-max`) and updated for the Human Director's Dark Obsidian editorial UI and retro CRT/cassette robot 3D studio direction.

## Design Read & Dials

Reading this as: Enterprise Multi-Agent Spatial Control Plane for the Human Director, in a Dark Obsidian editorial control-room language paired with a Three.js isometric dark studio diorama and boxy retro-futuristic miniature robots, dial `ENERGY 2 / RHYTHM 2 / MOTION 1`.

- **Variance:** 5/10 (Balanced architectural grid with spatial focus on the 3D office)
- **Motion:** 3/10 in UI UX Pro Max (mapped to `MOTION 1` in antislop: hover/focus transitions, smooth camera transitions triggered by user clicks, and backend-driven robot dot-matrix LED/arm states; respects `prefers-reduced-motion: reduce`; zero endless CSS pulses)
- **Density:** 7/10 (Information-dense control plane with calm dark spacing around the 3D viewport)
- **R-37 Owner Direction Override:** On 2026-12-26, the Human Director explicitly provided dark editorial UI and retro CRT robot reference images and requested dark mode plus robot employee assets. Original DEVFORGE AI branding is preserved; third-party brand logos, fake stats, testimonials, and sparkle graphics from the reference images were excluded.

## Core Style Direction

- **UI Style:** Dark Obsidian editorial control plane with crisp hairline borders (`1px solid #272A34`), subtle top-edge radial sheen (`rgba(255, 255, 255, 0.045)`), selective fluted texture (`.df-fluted`), monochrome high-contrast primary CTAs (`#FFFFFF` with `#09090B` ink), and disciplined amber-orange (`#FB923C`) focus/status accents.
- **3D Office Style:** Dark Isometric Studio Diorama (obsidian slab `#11131A`, charcoal studio floor `#1A1E28`, dark slate partition walls `#2A3040` with `#F97316` trim and smoked glass dividers, dark walnut desks, cool blue rim light + warm orange counter-fill, selective `PCFSoftShadowMap` shadows).
- **3D Employee Characters:** Chunky light-gray titanium CRT/cassette robots with recessed live `CanvasTexture` 16x7 dot-matrix LED faces reflecting actual backend status, tactile orange `X` and blue `Y` console buttons, vertical cassette slot, articulated dark-joint arms holding a mini orange cassette prop, top orange handle rail, per-agent department identity stripe, and oversized sneakers with orange stripes.
- **Theme Mode:** Dark Obsidian fixed theme matching the developer control-plane workstation and dark 3D studio diorama.

## Color Tokens (WCAG AA Verified via `contrast-check.py`)

Active palette stays disciplined: obsidian/zinc neutrals + high-contrast white primary CTA + amber-orange (`#FB923C`) single deliberate accent. Semantic status hues always accompany a text label, never color alone.

| Role | Token | Hex | Contrast Check |
|---|---|---|---|
| Obsidian Canvas (App Background) | `--color-canvas` | `#09090B` | Base canvas |
| Studio Surface (Panels / Cards) | `--color-surface` | `#121318` | Base panel surface |
| Elevated Surface (Hover / Nested) | `--color-elevated` | `#181A22` | Elevated surface |
| Hairline Border | `--color-border` | `#272A34` | Structural divider |
| Strong Border | `--color-border-strong` | `#363A48` | Top accent rule / active frame |
| Primary Ink | `--color-ink` | `#F4F4F5` | `18.10:1` on `#09090B` (PASS) |
| Muted Ink | `--color-ink-muted` | `#A1A1AA` | `7.76:1` on `#09090B`, `7.24:1` on `#121318` (PASS) |
| Primary CTA Surface | `--color-cta-bg` | `#FFFFFF` | High-contrast action button |
| Primary CTA Ink | `--color-cta-ink` | `#09090B` | `19.90:1` on `#FFFFFF` (PASS) |
| Studio Orange Accent / Focus | `--color-accent` | `#FB923C` | `8.79:1` on `#09090B` (PASS) |
| Studio Orange Hover | `--color-accent-hover` | `#F97316` | Interactive highlight / 3D trim |
| Status Working | `--color-status-working` | `#4ADE80` on `#052E16` | `8.55:1` (PASS) |
| Status Thinking / Approval | `--color-status-thinking` | `#FBBF24` on `#271705` | `10.39:1` (PASS) |
| Status Error / Blocked | `--color-status-error` | `#F87171` on `#2B0B0E` | `6.56:1` (PASS) |
| Status Communicating | `--color-status-accent` | `#93C5FD` on `#0C192C` | `9.78:1` (PASS) |
| Status Idle / Offline | `--color-status-idle` | `#CBD5E1` on `#1E2028` | `10.94:1` (PASS) |

## Typography

- **UI & Headings:** `Plus Jakarta Sans` (weights 400, 500, 600, 700, 800; sourced from UI UX Pro Max SaaS typography guidance for geometric clarity against dark obsidian panels).
- **Technical Data / Logs / Code / IDs:** `IBM Plex Mono` (weights 400, 500; used strictly for code snippets, credential references, task codes, model identifiers, and JSON payloads).
- **System Fallback:** `ui-sans-serif, system-ui, sans-serif` and `ui-monospace, monospace` for clean offline rendering.

## Layout, Spacing & Elevation Rules

- **Spacing rhythm:** 4px/8px base grid (`4, 8, 12, 16, 20, 24, 32, 48px`).
- **Border radius hierarchy:**
  - App shell panels & cards: `12px` (`.df-panel`)
  - Buttons & inputs: `8px` (`rounded-lg`)
  - Functional status tags: `6px` (`rounded-md`, never pill-everywhere)
  - Avatar initials: `9999px` (`rounded-full`)
- **Shadows (selective elevation):**
  - Default cards and sidebar sit flat with `1px solid #272A34` hairline borders.
  - Only the floating 3D HUD overlay (`.df-hud-surface`) and floating office CSS2D labels carry shadow elevation (`0 18px 40px rgba(0, 0, 0, 0.55)`).
- **Glassmorphism dose cap:** Maximum 2 surfaces simultaneously (`.df-hud-surface`: `backdrop-filter: blur(10px)` on `rgba(14, 15, 20, 0.88)`), reserved strictly for the floating 3D office HUD controls and inspector overlay.
- **Identity motif:** A subtle amber top rule (`.df-oak-rule`: `inset 0 1px 0 rgba(251, 146, 60, 0.55)`) echoing the `#F97316` architectural trim and robot cassette/handle accents inside the 3D studio.

## Component Standards (Laravel Anonymous Blade Components)

Implemented under `resources/views/components/`:
- `<x-button>` (high-contrast white primary, dark secondary outline, danger, ghost; min height 40px desktop / 44px touch targets; `cursor: pointer`)
- `<x-status-badge>` (real runtime status only, always paired with text label)
- `<x-panel>` (flat dark obsidian surface `.df-panel` with hairline border `#272A34`)
- `<x-page-header>` (single `h1`, optional concise purpose line, right-aligned contextual primary action)
- `<x-empty-state>` (explains why empty and provides the single concrete next action)
- `<x-error-summary>` (focusable `role="alert"` summary linked to invalid field IDs)

## Accessibility & Resilience Checklist

- WCAG AA contrast verified (`>= 4.5:1` normal text, `>= 3:1` UI boundaries and focus indicators).
- Native HTML controls (`<button type="button">`, `<a href>`, `<label for>`). No clickable `<div>` or `<span>`.
- Visible `:focus-visible` ring (`2px solid #FB923C`, `2px` offset) on every control.
- `cursor: pointer` set globally in `@layer base` for enabled interactive controls; `cursor: not-allowed` when disabled.
- `color-scheme: dark` on `html` and form fields for consistent native scrollbar and dropdown rendering.
- Every data view provides explicit Empty, Loading, and Error states.
- Authentication allows password managers and paste (`autocomplete="current-password"`, no `onpaste` blocking).
- Honors `@media (prefers-reduced-motion: reduce)` in CSS and Three.js animations.
- 3D Virtual Office includes a functional 2D Map fallback when WebGL is unavailable or disabled.
- Responsive reflow across narrow phone (`375px`), tablet (`768px`), compact laptop (`1024px`), and desktop (`1440px`) with zero horizontal overflow.

## Three.js Office Architecture Constraints

- Set `renderer.shadowMap.enabled = true` and `PCFSoftShadowMap` before configuring light/mesh shadow flags.
- Enable `castShadow` strictly on the key directional light and hero architectural structures (walls, partitions, desks, robots, racks); enable `receiveShadow` on floor and desk tops.
- Explicitly dispose every `BufferGeometry`, `Material`, `Texture`, and per-robot dynamic `userData.faceTexture` on teardown (`OfficeScene.dispose()`).
- Do not rebuild the scene on employee status changes; mutate only the target robot's dot-matrix `CanvasTexture`, beacon, status ring, and monitor material in place.
- Clean up resize observers, pointer listeners, and `requestAnimationFrame` loops on unmount or navigation.

## Decision Log (Purpose Test)

- Color (`#09090B` + `#121318` + `#FFFFFF` CTA + `#FB923C` accent): Matches the Human Director's Dark Obsidian direction and cleanly separates crisp monochrome primary actions from glowing amber robot/architectural focal points.
- Fluted surface & amber top rule (`.df-fluted`, `.df-oak-rule`): Restrained tactile motif connecting the dark editorial web chrome to the studio trim and retro CRT hardware inside the 3D scene.
- Typography (`Plus Jakarta Sans` + `IBM Plex Mono`): Clean neo-grotesque for scannable operational UI, paired with monospace strictly for actual code, IDs, model names, and logs.
- Retro CRT/cassette robot characters: Directly fulfills the owner's visual reference using lightweight procedural Three.js geometry and dynamic `CanvasTexture` dot-matrix faces tied to real agent status, with zero third-party logos.
- No fake stats or decorative badges: Every metric, count, and status indicator queries real SQLite/PostgreSQL records.
- No em dashes: Copy follows plain, direct technical English.
