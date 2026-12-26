import * as THREE from 'three';
import { CORRIDOR_ZS, FLOOR_CENTER_Z, FLOOR_DEPTH, FLOOR_WIDTH } from './SpatialLayout.js';

export function buildOfficeEnvironment() {
    const group = new THREE.Group();
    group.name = 'office_environment';

    const baseGeo = new THREE.BoxGeometry(FLOOR_WIDTH + 2.0, 1.4, FLOOR_DEPTH + 2.0);
    const baseMat = new THREE.MeshStandardMaterial({ color: 0x0e1017, roughness: 0.88, metalness: 0.14 });
    const baseMesh = new THREE.Mesh(baseGeo, baseMat);
    baseMesh.position.set(0, -0.84, FLOOR_CENTER_Z);
    baseMesh.receiveShadow = true;
    group.add(baseMesh);

    const floorGeo = new THREE.BoxGeometry(FLOOR_WIDTH, 0.25, FLOOR_DEPTH);
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x171b24, roughness: 0.84, metalness: 0.08 });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.position.set(0, -0.125, FLOOR_CENTER_Z);
    floor.receiveShadow = true;
    group.add(floor);

    // Wide, clearly marked corridor walkways matching SpatialLayout CORRIDOR_ZS so the office feels airy & legible.
    const corridorMat = new THREE.MeshStandardMaterial({ color: 0x11141c, roughness: 0.92, metalness: 0.05 });
    const laneLineMat = new THREE.MeshBasicMaterial({ color: 0x262b38 });
    for (const cz of CORRIDOR_ZS) {
        const strip = new THREE.Mesh(new THREE.BoxGeometry(FLOOR_WIDTH - 4.0, 0.025, 3.0), corridorMat);
        strip.position.set(0, 0.013, cz);
        strip.receiveShadow = true;
        group.add(strip);

        const edgeA = new THREE.Mesh(new THREE.PlaneGeometry(FLOOR_WIDTH - 4.5, 0.06), laneLineMat);
        edgeA.rotation.x = -Math.PI / 2;
        edgeA.position.set(0, 0.028, cz - 1.45);
        group.add(edgeA);
        const edgeB = new THREE.Mesh(new THREE.PlaneGeometry(FLOOR_WIDTH - 4.5, 0.06), laneLineMat);
        edgeB.rotation.x = -Math.PI / 2;
        edgeB.position.set(0, 0.028, cz + 1.45);
        group.add(edgeB);
    }

    // Perimeter vertical avenues at x = ±27.2.
    for (const ax of [-27.2, 27.2]) {
        const aisle = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.025, FLOOR_DEPTH - 6.0), corridorMat);
        aisle.position.set(ax, 0.012, FLOOR_CENTER_Z);
        aisle.receiveShadow = true;
        group.add(aisle);
    }

    // Subtle zone rugs under each department for instant visual readability.
    const zonePads = [
        { x: -14.1, z: -15.5, w: 17.6, d: 6.4, color: 0x212636 }, // Executive
        { x: 14.1, z: -15.5, w: 17.6, d: 6.4, color: 0x1c2436 },  // Planning
        { x: -18.8, z: -4.2, w: 7.4, d: 6.4, color: 0x271f33 },   // Creative
        { x: 18.8, z: -4.2, w: 7.4, d: 6.4, color: 0x212631 },    // DevOps
        { x: -13.2, z: 18.2, w: 25.0, d: 6.4, color: 0x1c2534 },  // Engineering
        { x: 13.2, z: 18.2, w: 25.0, d: 6.4, color: 0x1a2a28 },   // Quality
        { x: 0.0, z: 28.0, w: 8.2, d: 6.2, color: 0x2d2316 },     // Front Office CRM
        { x: -17.6, z: 28.5, w: 11.4, d: 6.4, color: 0x1f2825 },  // Coffee Corner
        { x: 17.6, z: 28.5, w: 13.6, d: 6.4, color: 0x292024 },   // Lounge & Ping-Pong
    ];
    for (const pad of zonePads) {
        const mesh = new THREE.Mesh(
            new THREE.BoxGeometry(pad.w, 0.036, pad.d),
            new THREE.MeshStandardMaterial({ color: pad.color, roughness: 0.9, metalness: 0.06 })
        );
        mesh.position.set(pad.x, 0.018, pad.z);
        mesh.receiveShadow = true;
        group.add(mesh);
    }

    const wallMat = new THREE.MeshStandardMaterial({ color: 0x232836, roughness: 0.74, metalness: 0.16 });
    const trimMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.45, metalness: 0.25 });
    const steelMat = new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.35, metalness: 0.65 });
    const darkMetalMat = new THREE.MeshStandardMaterial({ color: 0x161922, roughness: 0.45, metalness: 0.5 });
    const walnutMat = new THREE.MeshStandardMaterial({ color: 0x57453a, roughness: 0.55 });
    const terracottaMat = new THREE.MeshStandardMaterial({ color: 0x9a4a35, roughness: 0.78 });
    const tealMat = new THREE.MeshStandardMaterial({ color: 0x2f5d62, roughness: 0.68 });
    const glassMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, transparent: true, opacity: 0.22, roughness: 0.15, metalness: 0.35 });

    const backZ = FLOOR_CENTER_Z - FLOOR_DEPTH / 2;
    const leftX = -FLOOR_WIDTH / 2;

    const backWall = new THREE.Mesh(new THREE.BoxGeometry(FLOOR_WIDTH, 3.2, 0.4), wallMat);
    backWall.position.set(0, 1.6, backZ + 0.2);
    backWall.castShadow = true;
    backWall.receiveShadow = true;
    group.add(backWall);

    const backTrim = new THREE.Mesh(new THREE.BoxGeometry(FLOOR_WIDTH, 0.14, 0.48), trimMat);
    backTrim.position.set(0, 3.22, backZ + 0.2);
    group.add(backTrim);

    const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.4, 3.2, FLOOR_DEPTH), wallMat);
    leftWall.position.set(leftX + 0.2, 1.6, FLOOR_CENTER_Z);
    leftWall.castShadow = true;
    leftWall.receiveShadow = true;
    group.add(leftWall);

    const leftTrim = new THREE.Mesh(new THREE.BoxGeometry(0.48, 0.14, FLOOR_DEPTH), trimMat);
    leftTrim.position.set(leftX + 0.2, 3.22, FLOOR_CENTER_Z);
    group.add(leftTrim);

    // Framed studio art posters along the back wall.
    const posterPalette = [0xfb923c, 0x38bdf8, 0x4ade80, 0xa78bfa];
    for (let i = 0; i < 4; i++) {
        const px = -21.0 + i * 14.0;
        const pFrame = new THREE.Mesh(new THREE.BoxGeometry(2.2, 1.45, 0.1), darkMetalMat);
        pFrame.position.set(px, 2.0, backZ + 0.46);
        group.add(pFrame);
        const pArt = new THREE.Mesh(new THREE.PlaneGeometry(1.9, 1.15), new THREE.MeshBasicMaterial({ color: posterPalette[i % posterPalette.length] }));
        pArt.position.set(px, 2.0, backZ + 0.52);
        group.add(pArt);
    }

    // Lobby Lift / Elevator core on the left wall near z = 28.0.
    const liftFrame = new THREE.Mesh(new THREE.BoxGeometry(0.55, 2.95, 2.8), darkMetalMat);
    liftFrame.position.set(leftX + 0.55, 1.48, 28.0);
    liftFrame.castShadow = true;
    group.add(liftFrame);
    for (const dz of [-0.58, 0.58]) {
        const door = new THREE.Mesh(new THREE.BoxGeometry(0.14, 2.5, 1.1), steelMat);
        door.position.set(leftX + 0.86, 1.25, 28.0 + dz);
        group.add(door);
    }
    const liftDisplay = new THREE.Mesh(
        new THREE.BoxGeometry(0.1, 0.28, 1.1),
        new THREE.MeshStandardMaterial({ color: 0xfb923c, emissive: 0xfb923c, emissiveIntensity: 0.95 })
    );
    liftDisplay.position.set(leftX + 0.86, 2.72, 28.0);
    group.add(liftDisplay);

    // Double glass entrance doors.
    const doorGlass = new THREE.Mesh(new THREE.BoxGeometry(0.12, 2.3, 3.2), glassMat);
    doorGlass.position.set(leftX + 0.45, 1.15, 21.6);
    group.add(doorGlass);
    const doorRug = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.04, 3.2), new THREE.MeshStandardMaterial({ color: 0x2b313f, roughness: 0.95 }));
    doorRug.position.set(leftX + 1.5, 0.03, 21.6);
    group.add(doorRug);

    // Coffee Bar / Canteen (x = -17.5, z = 29.6).
    const counter = new THREE.Mesh(new THREE.BoxGeometry(4.2, 1.0, 1.2), walnutMat);
    counter.position.set(-17.5, 0.5, 29.6);
    counter.castShadow = true;
    counter.receiveShadow = true;
    group.add(counter);

    const espresso = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.62, 0.6), steelMat);
    espresso.position.set(-18.4, 1.31, 29.6);
    espresso.castShadow = true;
    group.add(espresso);

    const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.08, 0.18, 10), new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.35 }));
    cup.position.set(-16.9, 1.09, 29.5);
    group.add(cup);

    // Water cooler.
    const coolerBase = new THREE.Mesh(new THREE.BoxGeometry(0.62, 1.18, 0.62), new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 }));
    coolerBase.position.set(-22.8, 0.59, 27.6);
    coolerBase.castShadow = true;
    group.add(coolerBase);
    const jug = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.25, 0.58, 14), new THREE.MeshStandardMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.65, roughness: 0.15 }));
    jug.position.set(-22.8, 1.46, 27.6);
    group.add(jug);

    // Café table + 2 teal stools.
    const cafeTable = new THREE.Mesh(new THREE.CylinderGeometry(0.66, 0.66, 0.09, 18), walnutMat);
    cafeTable.position.set(-14.2, 0.74, 28.0);
    cafeTable.castShadow = true;
    group.add(cafeTable);
    const cafeLeg = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.16, 0.72, 10), darkMetalMat);
    cafeLeg.position.set(-14.2, 0.36, 28.0);
    group.add(cafeLeg);
    for (const sx of [-15.1, -13.3]) {
        const stool = new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.25, 0.46, 12), tealMat);
        stool.position.set(sx, 0.23, 28.0);
        stool.castShadow = true;
        group.add(stool);
    }

    // Waiting Lounge terracotta sofa + low table (x = 13.8, z = 29.0).
    const sofaSeat = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.48, 1.1), terracottaMat);
    sofaSeat.position.set(13.8, 0.28, 29.6);
    sofaSeat.castShadow = true;
    group.add(sofaSeat);
    const sofaBack = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.62, 0.3), terracottaMat);
    sofaBack.position.set(13.8, 0.74, 30.05);
    sofaBack.castShadow = true;
    group.add(sofaBack);
    const loungeTable = new THREE.Mesh(new THREE.BoxGeometry(1.7, 0.4, 0.85), walnutMat);
    loungeTable.position.set(13.8, 0.22, 28.1);
    loungeTable.castShadow = true;
    group.add(loungeTable);

    // Ping-pong table in the front-right lounge (x = 21.0, z = 28.5).
    const pingTop = new THREE.Mesh(new THREE.BoxGeometry(3.0, 0.12, 1.75), tealMat);
    pingTop.position.set(21.0, 0.78, 28.6);
    pingTop.castShadow = true;
    pingTop.receiveShadow = true;
    group.add(pingTop);
    const net = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.24, 1.78), new THREE.MeshStandardMaterial({ color: 0xf4f4f5, roughness: 0.7 }));
    net.position.set(21.0, 0.94, 28.6);
    group.add(net);
    for (const lx of [19.8, 22.2]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.76, 1.4), darkMetalMat);
        leg.position.set(lx, 0.38, 28.6);
        leg.castShadow = true;
        group.add(leg);
    }

    // Corner decorative plants placed strictly outside walkways.
    const plantCoords = [
        [-25.5, -19.5], [25.5, -19.5],
        [-25.5, 31.2], [25.5, 31.2],
        [-4.7, -15.5], [4.7, -15.5],
        [-8.0, 28.5], [8.0, 28.5],
    ];
    for (const [px, pz] of plantCoords) {
        group.add(createPlant(px, pz));
    }

    return group;
}

function createPlant(x, z) {
    const plant = new THREE.Group();
    const pot = new THREE.Mesh(
        new THREE.CylinderGeometry(0.4, 0.3, 0.62, 12),
        new THREE.MeshStandardMaterial({ color: 0x2a2f3d, roughness: 0.68, metalness: 0.18 })
    );
    pot.position.y = 0.31;
    pot.castShadow = true;
    plant.add(pot);

    const foliage = new THREE.Mesh(
        new THREE.DodecahedronGeometry(0.56, 0),
        new THREE.MeshStandardMaterial({ color: 0x2f6a5a, roughness: 0.8 })
    );
    foliage.position.y = 1.02;
    foliage.castShadow = true;
    plant.add(foliage);

    plant.position.set(x, 0, z);
    return plant;
}
