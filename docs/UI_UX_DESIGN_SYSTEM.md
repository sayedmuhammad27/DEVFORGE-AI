# UI/UX Design System

The persistent design system generated with the installed UI UX Pro Max skill (`uipro` v2.15.0) and adapted to the Human Director's Dark Obsidian direction lives in:

- `design-system/devforge-ai/MASTER.md`
- `design-system/devforge-ai/pages/virtual-office.md`
- `design-system/devforge-ai/pages/authentication.md`
- `design-system/devforge-ai/pages/dashboard.md`
- `design-system/devforge-ai/pages/settings.md`

## Core Tokens (Dark Obsidian)

- Canvas: `#09090B` (Obsidian background)
- Surface: `#121318` (Studio panel surface)
- Elevated Surface: `#181A22` (Hover / nested surface)
- Border: `#272A34` (Hairline border) / `#363A48` (Strong border)
- Primary Text: `#F4F4F5` (`18.10:1` on canvas)
- Muted Text: `#A1A1AA` (`7.76:1` on canvas, `7.24:1` on surface)
- Primary CTA: `#FFFFFF` background with `#09090B` ink (`19.90:1`)
- Accent & Focus Ring: `#FB923C` (`8.79:1` on canvas; hover `#F97316`)
- Semantic Statuses: Working `#4ADE80` on `#052E16` (`8.55:1`), Thinking/Approval `#FBBF24` on `#271705` (`10.39:1`), Error `#F87171` on `#2B0B0E` (`6.56:1`), Communicating `#93C5FD` on `#0C192C` (`9.78:1`), Idle/Offline `#CBD5E1` on `#1E2028` (`10.94:1`). Every pair verified via `contrast-check.py`.

## Typography

- UI & Headings: `Plus Jakarta Sans` (non-blocking Google Fonts load with system sans fallback)
- Code, IDs, Logs, Paths: `IBM Plex Mono`

## Accessibility & Motion

- `color-scheme: dark` on `html` and native form fields
- Visible `:focus-visible` outlines (`2px solid #FB923C`, `2px` offset)
- Global `cursor: pointer` on enabled interactive elements
- Anonymous Blade components (`<x-button>`, `<x-status-badge>`, `<x-panel>`, `<x-page-header>`, `<x-empty-state>`, `<x-error-summary>`)
- Full `prefers-reduced-motion: reduce` support in CSS and Three.js animations.
