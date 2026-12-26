// Single source of truth for the spacious Dark Obsidian 3D office layout.
// Every corridor, gap, and room footprint is derived here so agents NEVER clip through walls or rooms.

export const FLOOR_CENTER_Z = 5.2;
export const FLOOR_WIDTH = 62.0;
export const FLOOR_DEPTH = 57.0;

export const ROW_ZS = [-15.5, -4.2, 7.0, 18.2, 28.0];
// Wide horizontal corridors strictly South (+Z) of rows 0..3 (row 4 uses corridor 3 at +23.8).
export const CORRIDOR_ZS = [-9.8, 1.5, 12.6, 23.8];

export const ROOM_POSITIONS = {
    // Row 0: Executive + Central Command + Planning
    'ceo': { x: -18.8, z: -15.5, row: 0, w: 5.8, d: 5.2, deskYaw: 0 },
    'project-manager': { x: -9.4, z: -15.5, row: 0, w: 5.8, d: 5.2, deskYaw: 0 },
    'central-command': { x: 0.0, z: -15.5, row: 0, w: 6.2, d: 5.2, deskYaw: 0 },
    'business-analyst': { x: 9.4, z: -15.5, row: 0, w: 5.8, d: 5.2, deskYaw: 0 },
    'system-architect': { x: 18.8, z: -15.5, row: 0, w: 5.8, d: 5.2, deskYaw: 0 },

    // Row 1: Creative + Shared Collaboration + Infrastructure
    'ui-ux-designer': { x: -18.8, z: -4.2, row: 1, w: 5.8, d: 5.2, deskYaw: 0 },
    'design-board': { x: -9.4, z: -4.2, row: 1, w: 6.0, d: 5.2, deskYaw: 0 },
    'meeting-room': { x: 0.0, z: -4.2, row: 1, w: 6.6, d: 5.2, deskYaw: 0 },
    'whiteboard': { x: 9.4, z: -4.2, row: 1, w: 6.0, d: 5.2, deskYaw: 0 },
    'devops-engineer': { x: 18.8, z: -4.2, row: 1, w: 5.8, d: 5.2, deskYaw: 0 },

    // Row 2: Knowledge + Kanban + Security Gate + Skills + Server Room
    'knowledge-vault': { x: -18.8, z: 7.0, row: 2, w: 6.0, d: 5.2, deskYaw: 0 },
    'kanban-wall': { x: -9.4, z: 7.0, row: 2, w: 6.0, d: 5.2, deskYaw: 0 },
    'security-gate': { x: 0.0, z: 7.0, row: 2, w: 6.0, d: 5.2, deskYaw: 0 },
    'skills-library': { x: 9.4, z: 7.0, row: 2, w: 6.0, d: 5.2, deskYaw: 0 },
    'server-room': { x: 18.8, z: 7.0, row: 2, w: 6.2, d: 5.2, deskYaw: 0 },

    // Row 3: Engineering & Quality (6 rooms, 3.2-unit gaps between every room!)
    'frontend-developer': { x: -22.0, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'backend-developer': { x: -13.2, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'database-engineer': { x: -4.4, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'qa-engineer': { x: 4.4, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'security-engineer': { x: 13.2, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'code-reviewer': { x: 22.0, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },

    // Row 4: Front Office (CRM) centered in Lobby facing visitors
    'customer-relations-manager': { x: 0.0, z: 28.0, row: 4, w: 6.4, d: 5.0, deskYaw: 0 },
};

// Free vertical X gaps strictly BETWEEN rooms for crossing each row (guaranteed zero collision).
export const ROW_GAPS_X = {
    0: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    1: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    2: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    3: [-27.2, -17.6, -8.8, 0.0, 8.8, 17.6, 27.2],
    4: [-27.2, -10.5, 10.5, 27.2],
};

export function getRoomLayout(slug, fallbackPos = { x: 0, z: 0 }) {
    if (ROOM_POSITIONS[slug]) {
        return ROOM_POSITIONS[slug];
    }
    return { x: fallbackPos.x * 1.45, z: fallbackPos.z * 1.45, row: 1, w: 5.8, d: 5.2, deskYaw: 0 };
}

export function getDoorPoint(x, z) {
    // Determine which row this room/spot belongs to and return the open corridor point straight out its doorway.
    const row = getNearestRow(z);
    if (row === 4) {
        // Lobby CRM opens North (+open space) directly into corridor 3 (z = 23.8).
        return { x, z: CORRIDOR_ZS[3], row: 4, corridorIdx: 3 };
    }
    // Rows 0..3 all have solid walls on -Z, -X, +X and open doorway on +Z.
    return { x, z: CORRIDOR_ZS[row], row, corridorIdx: row };
}

export function getNearestRow(z) {
    let best = 0;
    let bestDiff = Math.abs(z - ROW_ZS[0]);
    for (let i = 1; i < ROW_ZS.length; i++) {
        const d = Math.abs(z - ROW_ZS[i]);
        if (d < bestDiff) {
            best = i;
            bestDiff = d;
        }
    }
    return best;
}

export const MEETING_CENTER = { x: 0.0, z: -4.2 };
export const DESIGN_BOARD_DOCK = { x: -9.4, z: -1.6 };
export const SERVER_DOCKS = [
    { x: 17.4, z: 8.6 },
    { x: 18.8, z: 8.6 },
    { x: 20.2, z: 8.6 },
];
