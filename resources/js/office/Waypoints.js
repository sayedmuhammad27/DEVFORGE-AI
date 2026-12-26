// Doorway-first, row-by-row collision-free corridor pathfinding.
// Agents ALWAYS exit out their room's open doorway into the row corridor (or East Mess aisle x=27.2)
// and ONLY cross rows through clear vertical gaps.

import { CORRIDOR_ZS, ROW_GAPS_X, getDoorPoint, getNearestRow } from './SpatialLayout.js';

export const AMENITY_SPOTS = {
    coffee: { x: -20.1, z: 28.4, yaw: Math.PI / 2, label: 'Coffee', duration: 10 },
    water_cooler: { x: -27.5, z: 26.8, yaw: -Math.PI / 2, label: 'Water', duration: 6 },
    playstation: { x: -12.75, z: 27.62, yaw: 0, label: 'Playing PS', duration: 15 },
    billiard: { x: 9.85, z: 28.8, yaw: Math.PI / 2, label: 'Billiard', duration: 14 },
    ping_pong: { x: 17.55, z: 28.6, yaw: Math.PI / 2, label: 'Ping-Pong', duration: 14 },
    garden: { x: 27.2, z: 26.82, yaw: 0, label: 'Garden', duration: 12 },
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

    const fromInDorm = from.x >= 29.8;
    const toInDorm = to.x >= 29.8;

    if (fromInDorm && toInDorm) {
        push(33.4, from.z);
        push(33.4, to.z);
        push(to.x, to.z);
        return pts;
    }

    const startRow = getNearestRow(from.z);
    const endRow = getNearestRow(to.z);

    if (!fromInDorm && !toInDorm && startRow === endRow && Math.abs(from.x - to.x) < 2.2) {
        push(to.x, to.z);
        return pts;
    }

    const fromDoor = getDoorPoint(from.x, from.z);
    const toDoor = getDoorPoint(to.x, to.z);

    if (fromInDorm) {
        push(33.4, from.z);
        push(33.4, fromDoor.z);
        push(27.2, fromDoor.z);
    } else if (Math.abs(from.z - fromDoor.z) > 0.65) {
        push(from.x, fromDoor.z);
    }

    let curX = fromInDorm ? 27.2 : from.x;
    let curC = fromDoor.corridorIdx;
    const endC = toDoor.corridorIdx;

    while (curC < endC) {
        const crossingRow = curC + 1;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, toInDorm ? 27.2 : (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC + 1]);
        curX = gapX;
        curC += 1;
    }

    while (curC > endC) {
        const crossingRow = curC;
        const gaps = ROW_GAPS_X[crossingRow] || [-27.2, 27.2];
        const gapX = nearest(gaps, toInDorm ? 27.2 : (curX + to.x) * 0.5);
        push(gapX, CORRIDOR_ZS[curC]);
        push(gapX, CORRIDOR_ZS[curC - 1]);
        curX = gapX;
        curC -= 1;
    }

    if (toInDorm) {
        push(27.2, toDoor.z);
        push(33.4, toDoor.z);
        push(33.4, to.z);
        push(to.x, to.z);
    } else {
        push(toDoor.x, toDoor.z);
        push(to.x, to.z);
    }

    return pts;
}
