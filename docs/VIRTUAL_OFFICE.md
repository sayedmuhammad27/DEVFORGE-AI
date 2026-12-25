# Virtual Office (Three.js Isometric Engine)

The Virtual Office (`/office`) is the primary landing page after login. It renders an elevated isometric dark studio miniature diorama built from modular components under `resources/js/office/`:

- `OfficeScene.js`: scene lifecycle on `#09090B` background, WebGL detection, `ResizeObserver`, lazy-loaded dynamic chunk (`OfficeScene-*.js`), `applyStateUpdate()` targeted mutation, and explicit GPU resource + per-robot `userData.faceTexture` `dispose()`.
- `OfficeCamera.js`: `OrthographicCamera` with damped `OrbitControls`, drag-to-rotate, scroll-to-zoom, smooth focus transitions, reset camera, and reduced-motion instant jumps.
- `OfficeLighting.js`: hemisphere fill, warm directional key light with `2048x2048` `PCFSoftShadowMap`, cool blue rim light (`0x60a5fa`), and subtle warm orange counter-fill (`0xfb923c`).
- `OfficeEnvironment.js`: obsidian architectural slab (`#11131A`, `40.8 x 31.8`), charcoal studio floor (`#1A1E28`, `39.4 x 30.4`), zone floor pads, dark slate back/left walls (`#252A38`) with `#F97316` trim, and low-poly plants.
- `Workstation.js`: 12 individual separated rooms with dark partition walls, smoked glass top bands, dark walnut desks, orange-accent active monitors, cabinets, retro CRT robot employees, and CSS2D floating labels.
- `EmployeeCharacter.js`: chunky retro-futuristic titanium CRT/cassette robot characters with dynamic `CanvasTexture` 16x7 dot-matrix LED faces reflecting live backend statuses (`IDLE`, `WORKING`, `THINKING`, `COMMUNICATING`, `REVIEWING`, `ERROR`, `OFFLINE`), tactile orange `X` and blue `Y` console buttons, vertical cassette slot, articulated dark-joint arms holding a mini orange cassette prop, top orange handle rail, per-agent department identity stripe, and oversized sneakers with orange stripes. Zero third-party brand logos or trademarks are placed on the robots.
- `SharedFacility.js`: 9 distinct interactive shared facility models (`CENTRAL COMMAND`, `DESIGN BOARD`, `MEETING ROOM`, `WHITEBOARD`, `KNOWLEDGE VAULT`, `KANBAN WALL`, `SECURITY GATE`, `SKILLS LIBRARY`, `SERVER ROOM`) styled in dark studio slate, dark walnut, smoked glass, and orange/blue/white accents.
- `InteractionManager.js`: raycast pointer picking distinguishing drag from click, hover tooltips, and pointer cursor updates.
- `StatusAnimator.js`: lightweight per-state motion animating `bodyGroup`, arms, and status beacon, paused automatically under `prefers-reduced-motion: reduce`.

## 2D Map Fallback & Live Updates

If WebGL is unavailable or the Human Director clicks **2D Map**, the page switches to an interactive HTML grid listing all 12 workstations and 9 shared facilities with identical inspector and link behavior. `/api/office/state` refreshes status counts, robot dot-matrix LED expressions, monitor states, and beacons every 15 seconds without rebuilding the scene.
