// Doorway-first, row-by-row collision-free corridor pathfinding.
// Agents ALWAYS exit out their room's open doorway into the row corridor and ONLY cross rows through clear vertical gaps.

import { CORRIDOR_ZS, ROW_GAPS_X, getDoorPoint, getNearestRow } from './SpatialLayout.js';

export const AMENITY_SPOTS = {
    coffee: { x: -17.5, z: 26.8, yaw: Math.PI, label: 'Coffee', duration: 9 },
    water_cooler: { x: -22.2, z: 26.5, yaw: -Math.PI / 2, label: 'Water', duration: 6 },
    lounge_sofa: { x: 13.8, z: 26.8, yaw: 0, label: 'Lounge', duration: 11 },
    ping_pong: { x: 20.6, z: 26.4, yaw: 0, label: 'Break', duration: 10 },
    bookshelf: { x: -18.8, z: 9.8, yaw: Math.PI, label: 'Reading', duration: 8 },
    lift: { x: -26.8, z: 28.0, yaw: -Math.PI / 2, label: 'Lift', duration: 4 },
};

function nearest(arr, val) {
    let best = arr[0];
    let bestDiff = Math.abs(val - best);
    for (const v of arr) {
        const d = Math.abs(val - v);
        if (d < bestDiff) {
            best = v;
            bestDiff = d;
        }
    }
    return best;
}

export function buildCorridorPath(from, to) {
    const pts = [];
    const push = (x, z) => {
        const prev = pts[pts.length - 1];
        if (!prev || Math.hypot(x - prev.x, z - prev.z) > 0.25) {
            pts.push({ x, z });
        }
    };

    const startRow = getNearestRow(from.z);
    const endRow = getNearestRow(to.z);

    // Very short movement within the exact same open room or same row corridor.
    if (startRow === endRow && Math.abs(from.x - to.x) < 2.2) {
        push(to.x, to.z);
        return pts;
    }

    const fromDoor = getDoorPoint(from.x, from.z);
    const toDoor = getDoorPoint(to.x, to.z);

    // 1. Always exit straight out own doorway into own corridor (never cut through side/back walls).
    if (Math.abs(from.z - fromDoor.z) > 0.65) {
        push(from.x, fromDoor.z);
    }

    let curX = from.x;
    let curC = fromDoor.corridorIdx;
    const endC = toDoor.corridorIdx;

    // 2. Step strictly one corridor row at a time, crossing ONLY through verified clear gaps of that row!
    while (curC < endC) {
        // Going South (+Z) from corridor curC to curC+1 crosses row index (curC + 1).
        const crossingRow = curC + 1;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC + 1]);
        curX = gapX;
        curC += 1;
    }

    while (curC > endC) {
        // Going North (-Z) from corridor curC to curC-1 crosses row index curC.
        const crossingRow = curC;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC - 1]);
        curX = gapX;
        curC -= 1;
    }

    // 3. Walk along destination corridor right in front of destination doorway, then enter cleanly.
    push(toDoor.x, toDoor.z);
    push(to.x, to.z);

    return pts;
}
