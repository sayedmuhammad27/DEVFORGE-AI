# Page Override: Authentication (`/login`)

Inherits all tokens, typography, and accessibility rules from `../MASTER.md`.

## Primary Job
Authenticate the Human Director into the DEVFORGE AI control plane safely and cleanly.

## Layout
- Centered single-column Dark Obsidian card (`max-w-[420px]`) on the `#09090B` obsidian canvas with a subtle `#FB923C` amber top hairline (`.df-oak-rule`) and the `DEVFORGE AI` wordmark.
- Concise tagline: `Where Intelligent Agents Build Real Software.`
- Standard email + password form with `autocomplete="email"` and `autocomplete="current-password"`. Paste is explicitly permitted.
- Focusable `<x-error-summary>` displayed on validation failure, plus inline errors tied via `aria-describedby`.
- Link to the Human Director registration flow only if no admin account exists yet (controlled server-side so self-signup cannot bypass closed access in production).
- No marketing fluff, fake testimonials, or decorative background orbs.
