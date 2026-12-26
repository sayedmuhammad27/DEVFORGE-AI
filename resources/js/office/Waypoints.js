// Doorway-first, row-by-row collision-free corridor pathfinding.
// Agents ALWAYS exit out their room's open doorway into the row corridor and ONLY cross rows through clear vertical gaps.

import { CORRIDOR_ZS, ROW_GAPS_X, getDoorPoint, getNearestRow } from './SpatialLayout.js';

export const AMENITY_SPOTS = {
    coffee: { x: -23.5, z: 27.2, yaw: 0, label: 'Coffee', duration: 9 },
    water_cooler: { x: -27.5, z: 26.8, yaw: -Math.PI / 2, label: 'Water', duration: 6 },
    playstation: { x: -12.0, z: 26.9, yaw: 0, label: 'Playing PS', duration: 13 },
    billiard: { x: 12.2, z: 26.9, yaw: 0, label: 'Billiard', duration: 12 },
    ping_pong: { x: 19.6, z: 26.6, yaw: 0, label: 'Ping-Pong', duration: 11 },
    garden: { x: 27.8, z: 26.8, yaw: 0, label: 'Garden', duration: 10 },
    bookshelf: { x: -18.8, z: 9.8, yaw: Math.PI, label: 'Reading', duration: 8 },
    lift: { x: -31.8, z: 28.2, yaw: -Math.PI / 2, label: 'Lift', duration: 4 },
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

    if (startRow === endRow && Math.abs(from.x - to.x) < 2.2) {
        push(to.x, to.z);
        return pts;
    }

    const fromDoor = getDoorPoint(from.x, from.z);
    const toDoor = getDoorPoint(to.x, to.z);

    if (Math.abs(from.z - fromDoor.z) > 0.65) {
        push(from.x, fromDoor.z);
    }

    let curX = from.x;
    let curC = fromDoor.corridorIdx;
    const endC = toDoor.corridorIdx;

    while (curC < endC) {
        const crossingRow = curC + 1;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC + 1]);
        curX = gapX;
        curC += 1;
    }

    while (curC > endC) {
        const crossingRow = curC;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC - 1]);
        curX = gapX;
        curC -= 1;
    }

    push(toDoor.x, toDoor.z);
    push(to.x, to.z);

    return pts;
}
