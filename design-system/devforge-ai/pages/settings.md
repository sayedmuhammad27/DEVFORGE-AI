# Page Override: Settings & Administration (`/settings`, `/approvals`, `/models`)

Inherits all tokens, typography, and accessibility rules from `../MASTER.md`.

## Primary Job
Manage sensitive company configuration, AI model credentials, access control, and explicit Level 2/3 Human Director approvals without ever exposing API keys.

## Layout
- Single clear left-aligned heading (`h1`) with explicit scope notice.
- Grouped architectural sections separated by hairline borders and generous vertical spacing (`space-y-8`).
- Credential fields are write-only in the UI (masked status: `Configured` vs `Not configured`, never returning raw secrets in HTML, JSON, Livewire payloads, or logs).
- Approval cards clearly display Project, Action Type, Authorization Level (`Level 2` or `Level 3`), Target Environment, Requesting Agent, Payload Summary, Expiration, and explicit `Approve` / `Reject` buttons with mandatory rationale input.
- Destructive actions (delete, revoke, reject, reset) require explicit confirmation modal closable via Escape.
