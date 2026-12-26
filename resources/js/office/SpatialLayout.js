// Single source of truth for the spacious Dark Obsidian 3D office layout
// including Garden, Billiard, PlayStation, Ping-Pong, and the East Wing Mess/Dormitory (13 bunkbed berths).

export const FLOOR_CENTER_Z = 5.4;
export const FLOOR_WIDTH = 82.0;
export const FLOOR_DEPTH = 59.0;

export const ROW_ZS = [-15.5, -4.2, 7.0, 18.2, 28.2];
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

    // Row 3: Engineering & Quality (6 rooms, 3.2-unit gaps between every room)
    'frontend-developer': { x: -22.0, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'backend-developer': { x: -13.2, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'database-engineer': { x: -4.4, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'qa-engineer': { x: 4.4, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'security-engineer': { x: 13.2, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },
    'code-reviewer': { x: 22.0, z: 18.2, row: 3, w: 5.6, d: 5.0, deskYaw: 0 },

    // Row 4: Front Office (CRM) centered in Lobby
    'customer-relations-manager': { x: 0.0, z: 28.2, row: 4, w: 6.4, d: 5.0, deskYaw: 0 },
};

// Free vertical X gaps strictly BETWEEN rooms for crossing each row (guaranteed zero collision).
export const ROW_GAPS_X = {
    0: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    1: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    2: [-27.2, -14.1, -4.7, 4.7, 14.1, 27.2],
    3: [-27.2, -17.6, -8.8, 0.0, 8.8, 17.6, 27.2],
    4: [-30.0, -10.5, 8.5, 27.2],
};

// East Wing Mess / Dormitory Room: x = 30.8..39.4, z = -14.8..+14.8 (6 double bunkbeds + 1 single cot = 13 berths).
export const DORM_BOUNDS = { minX: 30.8, maxX: 39.4, minZ: -14.8, maxZ: 14.8, centerX: 35.1, centerZ: 0.0 };
export const DORM_BUNK_ZS = [-12.2, -8.2, -4.2, 4.2, 8.2, 12.2];

// Exact 13 sleeping berths (lower mattress y=0.66, upper mattress y=2.22, head toward East wall +X).
export const DORM_BERTHS = [
    ...DORM_BUNK_ZS.flatMap((z) => [
        { x: 36.7, y: 0.66, z, approachX: 33.4, approachZ: z, level: 'lower' },
        { x: 36.7, y: 2.22, z, approachX: 33.4, approachZ: z, level: 'upper' },
    ]),
    // 13th berth: cozy single cot near the center aisle.
    { x: 36.7, y: 0.66, z: 0.0, approachX: 33.4, approachZ: 0.0, level: 'single' },
];

// Physical multiplayer & seated recreation slots (exact coordinates matching furniture cushions & table edges!).
export const ACTIVITY_SLOTS = {
    ping_pong: [
        { x: 17.55, z: 28.6, yaw: Math.PI / 2, pose: 'ping_pong', side: -1 },
        { x: 21.65, z: 28.6, yaw: -Math.PI / 2, pose: 'ping_pong', side: 1 },
    ],
    playstation: [
        { x: -12.75, z: 27.62, yaw: 0, pose: 'sit_ps' },
        { x: -11.25, z: 27.62, yaw: 0, pose: 'sit_ps' },
    ],
    billiard: [
        { x: 9.85, z: 28.8, yaw: Math.PI / 2, pose: 'billiard', side: -1 },
        { x: 14.55, z: 28.8, yaw: -Math.PI / 2, pose: 'billiard', side: 1 },
    ],
    garden: [
        { x: 27.2, z: 26.82, yaw: 0, pose: 'sit_bench' },
        { x: 28.4, z: 26.82, yaw: 0, pose: 'sit_bench' },
    ],
    coffee: [
        { x: -20.1, z: 28.4, yaw: Math.PI / 2, pose: 'sit_stool' },
        { x: -18.3, z: 28.4, yaw: -Math.PI / 2, pose: 'sit_stool' },
    ],
};

export function getRoomLayout(slug, fallbackPos = { x: 0, z: 0 }) {
    if (ROOM_POSITIONS[slug]) {
        return ROOM_POSITIONS[slug];
    }
    return { x: fallbackPos.x * 1.45, z: fallbackPos.z * 1.45, row: 1, w: 5.8, d: 5.2, deskYaw: 0 };
}

export function getDoorPoint(x, z) {
    // Inside East Wing Dormitory: exit straight West onto East perimeter aisle (x = 27.2).
    if (x >= 29.8) {
        return { x: 27.2, z: Math.max(-9.8, Math.min(12.6, nearestCorridor(z))), row: -1, corridorIdx: nearestCorridorIdx(z) };
    }
    const row = getNearestRow(z);
    if (row === 4) {
        return { x, z: CORRIDOR_ZS[3], row: 4, corridorIdx: 3 };
    }
    return { x, z: CORRIDOR_ZS[row], row, corridorIdx: row };
}

function nearestCorridorIdx(z) {
    let best = 0;
    let bestDiff = Math.abs(z - CORRIDOR_ZS[0]);
    for (let i = 1; i < Math.min(3, CORRIDOR_ZS.length); i++) {
        const d = Math.abs(z - CORRIDOR_ZS[i]);
        if (d < bestDiff) {
            best = i;
            bestDiff = d;
        }
    }
    return best;
}

function nearestCorridor(z) {
    return CORRIDOR_ZS[nearestCorridorIdx(z)];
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
export const GARDEN_CHAT_SPOTS = [
    { x: 26.2, z: 25.8, yaw: Math.PI * 0.45 },
    { x: 29.0, z: 25.8, yaw: -Math.PI * 0.45 },
];
export const DESIGN_BOARD_DOCK = { x: -9.4, z: -1.6 };
export const SERVER_DOCKS = [
    { x: 17.4, z: 8.6 },
    { x: 18.8, z: 8.6 },
    { x: 20.2, z: 8.6 },
];
