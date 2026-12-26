// Corridor-based waypoint graph so robots walk cleanly along aisles without slicing through desks or walls.

export const CORRIDOR_ZS = [-6.8, 0.7, 7.2, 13.5, 16.8];
export const AISLE_XS = [-16.6, -9.8, -3.2, 0.0, 3.2, 9.8, 16.6];

export const AMENITY_SPOTS = {
    coffee: { x: -11.5, z: 16.8, yaw: Math.PI, label: 'Coffee', duration: 9 },
    water_cooler: { x: -15.6, z: 16.2, yaw: -Math.PI / 2, label: 'Water', duration: 6 },
    lounge_sofa: { x: 9.8, z: 17.5, yaw: Math.PI, label: 'Lounge', duration: 11 },
    ping_pong: { x: 13.8, z: 16.8, yaw: -Math.PI / 2, label: 'Break', duration: 10 },
    bookshelf: { x: -12.6, z: 4.9, yaw: Math.PI, label: 'Reading', duration: 8 },
    lift: { x: -17.6, z: 16.8, yaw: -Math.PI / 2, label: 'Lift', duration: 4 },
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
    const startZ = nearest(CORRIDOR_ZS, from.z);
    const endZ = nearest(CORRIDOR_ZS, to.z);
    const distDirect = Math.hypot(to.x - from.x, to.z - from.z);

    if (distDirect < 3.4 || startZ === endZ) {
        return [{ x: to.x, z: to.z }];
    }

    const aisleX = nearest(AISLE_XS, (from.x + to.x) * 0.5);
    const pts = [];

    const push = (x, z) => {
        const prev = pts[pts.length - 1];
        if (!prev || Math.hypot(x - prev.x, z - prev.z) > 0.35) {
            pts.push({ x, z });
        }
    };

    push(from.x, startZ);
    push(aisleX, startZ);
    push(aisleX, endZ);
    push(to.x, endZ);
    push(to.x, to.z);

    return pts;
}
