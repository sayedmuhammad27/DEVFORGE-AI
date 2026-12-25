# Page Override: Virtual Office (`/office`)

Inherits all tokens, typography, and accessibility rules from `../MASTER.md`.

## Primary Job
Give the Human Director an elevated isometric view of all 12 AI employee offices and 9 shared facilities, connected to live backend status, with single-click navigation into employee details or company modules.

## Layout
- Full-viewport app frame (`h-[calc(100dvh-3.5rem)]`) so the 3D diorama dominates immediately after login.
- **Left/top compact control strip** (floating HUD, allowed frosted surface #1):
  - View switch (`3D Office` / `2D Map Fallback`)
  - Camera actions (`Reset Camera`, `Toggle Labels`)
  - Department filter buttons (`All`, `Executive`, `Planning`, `Creative`, `Engineering`, `Quality`, `Infrastructure`)
- **Right slide-over Inspector Drawer** (allowed frosted surface #2, hidden until an employee or facility is clicked, closable via Escape):
  - Role, department, assigned AI model/provider, real execution status, active task, workspace path, recent activity log, assigned tools, and direct link to full Employee Profile or Facility module.
- **Bottom subtle status bar**: live count of employees by real status (`Working`, `Thinking`, `Communicating`, `Reviewing`, `Idle`, `Error`, `Offline`) and WebGL/polling status indicator.

## Responsive & Fallback
- On narrow viewports (`< 768px`), the Inspector Drawer opens as a bottom sheet and department filters scroll inside a contained strip with 44px touch targets.
- When WebGL context creation fails or the user toggles `2D Map`, render an architectural SVG/HTML grid of all 6 zones, 12 rooms, and 9 shared facilities with identical click behavior and real backend status data.
