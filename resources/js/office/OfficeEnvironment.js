import * as THREE from 'three';

export function buildOfficeEnvironment() {
    const group = new THREE.Group();
    group.name = 'office_environment';

    const baseGeo = new THREE.BoxGeometry(40.8, 1.25, 37.8);
    const baseMat = new THREE.MeshStandardMaterial({ color: 0x0e1017, roughness: 0.88, metalness: 0.14 });
    const baseMesh = new THREE.Mesh(baseGeo, baseMat);
    baseMesh.position.set(0, -0.78, 3.0);
    baseMesh.receiveShadow = true;
    group.add(baseMesh);

    const floorGeo = new THREE.BoxGeometry(39.4, 0.25, 36.4);
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x181c26, roughness: 0.82, metalness: 0.08 });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.position.set(0, -0.125, 3.0);
    floor.receiveShadow = true;
    group.add(floor);

    // Subtle corridor walkway strips echoing ai-office spatial hierarchy in Dark Obsidian.
    const corridorMat = new THREE.MeshStandardMaterial({ color: 0x13161f, roughness: 0.9, metalness: 0.06 });
    for (const cz of [-6.8, 0.7, 7.2, 13.5]) {
        const strip = new THREE.Mesh(new THREE.BoxGeometry(36.2, 0.025, 1.65), corridorMat);
        strip.position.set(0, 0.013, cz);
        strip.receiveShadow = true;
        group.add(strip);
    }
    for (const ax of [-16.6, 0.0, 16.6]) {
        const aisle = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.025, 29.0), corridorMat);
        aisle.position.set(ax, 0.012, 3.5);
        aisle.receiveShadow = true;
        group.add(aisle);
    }

    const zonePads = [
        { x: -9.75, z: -10.5, w: 12.6, d: 5.8, color: 0x222736 },
        { x: 9.75, z: -10.5, w: 12.6, d: 5.8, color: 0x1d2536 },
        { x: -13.0, z: -3.0, w: 6.2, d: 5.6, color: 0x272033 },
        { x: 13.0, z: -3.0, w: 6.2, d: 5.6, color: 0x222732 },
        { x: -9.0, z: 10.5, w: 17.8, d: 5.6, color: 0x1d2533 },
        { x: 9.0, z: 10.5, w: 17.8, d: 5.6, color: 0x1c2b29 },
        { x: 0.0, z: 16.5, w: 7.4, d: 5.4, color: 0x2d2316 },
        { x: -12.6, z: 17.2, w: 7.2, d: 4.6, color: 0x212926 },
        { x: 12.2, z: 17.2, w: 9.2, d: 4.8, color: 0x2a2124 },
    ];

    for (const pad of zonePads) {
        const mesh = new THREE.Mesh(
            new THREE.BoxGeometry(pad.w, 0.04, pad.d),
            new THREE.MeshStandardMaterial({ color: pad.color, roughness: 0.9, metalness: 0.06 })
        );
        mesh.position.set(pad.x, 0.02, pad.z);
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

    const backWall = new THREE.Mesh(new THREE.BoxGeometry(39.4, 3.0, 0.35), wallMat);
    backWall.position.set(0, 1.5, -15.05);
    backWall.castShadow = true;
    backWall.receiveShadow = true;
    group.add(backWall);

    const backTrim = new THREE.Mesh(new THREE.BoxGeometry(39.4, 0.12, 0.42), trimMat);
    backTrim.position.set(0, 3.02, -15.05);
    group.add(backTrim);

    const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.35, 3.0, 36.4), wallMat);
    leftWall.position.set(-19.55, 1.5, 3.0);
    leftWall.castShadow = true;
    leftWall.receiveShadow = true;
    group.add(leftWall);

    const leftTrim = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.12, 36.4), trimMat);
    leftTrim.position.set(-19.55, 3.02, 3.0);
    group.add(leftTrim);

    // Subtle framed dark-studio wall posters along back/left walls (procedural shapes, no unreadable text).
    const posterPalette = [0xfb923c, 0x38bdf8, 0x4ade80, 0xa78bfa];
    for (let i = 0; i < 4; i++) {
        const px = -15.5 + i * 9.5;
        const pFrame = new THREE.Mesh(new THREE.BoxGeometry(1.6, 1.15, 0.08), darkMetalMat);
        pFrame.position.set(px, 1.9, -14.84);
        group.add(pFrame);
        const pArt = new THREE.Mesh(new THREE.PlaneGeometry(1.36, 0.9), new THREE.MeshBasicMaterial({ color: posterPalette[i % posterPalette.length] }));
        pArt.position.set(px, 1.9, -14.79);
        group.add(pArt);
    }

    // Lobby Lift / Elevator core on the left wall at z = 16.8.
    const liftFrame = new THREE.Mesh(new THREE.BoxGeometry(0.45, 2.75, 2.2), darkMetalMat);
    liftFrame.position.set(-19.18, 1.38, 16.8);
    liftFrame.castShadow = true;
    group.add(liftFrame);
    for (const dz of [-0.46, 0.46]) {
        const door = new THREE.Mesh(new THREE.BoxGeometry(0.12, 2.35, 0.88), steelMat);
        door.position.set(-18.92, 1.18, 16.8 + dz);
        group.add(door);
    }
    const liftDisplay = new THREE.Mesh(
        new THREE.BoxGeometry(0.1, 0.24, 0.9),
        new THREE.MeshStandardMaterial({ color: 0xfb923c, emissive: 0xfb923c, emissiveIntensity: 0.95 })
    );
    liftDisplay.position.set(-18.92, 2.52, 16.8);
    group.add(liftDisplay);

    // Double glass entrance door near the front-left corner.
    const doorMat = new THREE.Mesh(new THREE.BoxGeometry(0.1, 2.2, 2.6), glassMat);
    doorMat.position.set(-19.35, 1.1, 11.4);
    group.add(doorMat);
    const doorMatRug = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.04, 2.6), new THREE.MeshStandardMaterial({ color: 0x2b313f, roughness: 0.95 }));
    doorMatRug.position.set(-18.4, 0.03, 11.4);
    group.add(doorMatRug);

    // Canteen / Coffee Corner (x = -12.6, z = 17.2).
    const counter = new THREE.Mesh(new THREE.BoxGeometry(3.4, 0.95, 1.0), walnutMat);
    counter.position.set(-11.8, 0.48, 18.2);
    counter.castShadow = true;
    counter.receiveShadow = true;
    group.add(counter);

    const espresso = new THREE.Mesh(new THREE.BoxGeometry(0.62, 0.56, 0.54), steelMat);
    espresso.position.set(-12.5, 1.24, 18.2);
    espresso.castShadow = true;
    group.add(espresso);

    const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.07, 0.16, 10), new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.35 }));
    cup.position.set(-11.3, 1.04, 18.1);
    group.add(cup);

    // Water cooler.
    const coolerBase = new THREE.Mesh(new THREE.BoxGeometry(0.54, 1.1, 0.54), new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 }));
    coolerBase.position.set(-16.1, 0.55, 16.0);
    coolerBase.castShadow = true;
    group.add(coolerBase);
    const jug = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.22, 0.52, 14), new THREE.MeshStandardMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.65, roughness: 0.15 }));
    jug.position.set(-16.1, 1.35, 16.0);
    group.add(jug);

    // Lounge Café Table + 2 Teal Stools.
    const cafeTable = new THREE.Mesh(new THREE.CylinderGeometry(0.52, 0.52, 0.08, 16), walnutMat);
    cafeTable.position.set(-9.9, 0.72, 16.6);
    cafeTable.castShadow = true;
    group.add(cafeTable);
    const cafeLeg = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.14, 0.7, 10), darkMetalMat);
    cafeLeg.position.set(-9.9, 0.35, 16.6);
    group.add(cafeLeg);
    for (const sx of [-10.65, -9.15]) {
        const stool = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.22, 0.44, 12), tealMat);
        stool.position.set(sx, 0.22, 16.6);
        stool.castShadow = true;
        group.add(stool);
    }

    // Waiting Lounge & Terracotta Sofa + Low Table (x = 9.8, z = 17.5).
    const sofaSeat = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.45, 0.95), terracottaMat);
    sofaSeat.position.set(9.8, 0.26, 18.2);
    sofaSeat.castShadow = true;
    group.add(sofaSeat);
    const sofaBack = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.55, 0.26), terracottaMat);
    sofaBack.position.set(9.8, 0.68, 18.6);
    sofaBack.castShadow = true;
    group.add(sofaBack);
    const loungeTable = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.38, 0.72), walnutMat);
    loungeTable.position.set(9.8, 0.2, 16.9);
    loungeTable.castShadow = true;
    group.add(loungeTable);

    // Ping-pong table in the front-right break area (x = 14.3, z = 17.2).
    const pingTop = new THREE.Mesh(new THREE.BoxGeometry(2.4, 0.1, 1.45), tealMat);
    pingTop.position.set(14.5, 0.74, 17.2);
    pingTop.castShadow = true;
    pingTop.receiveShadow = true;
    group.add(pingTop);
    const net = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.22, 1.48), new THREE.MeshStandardMaterial({ color: 0xf4f4f5, roughness: 0.7 }));
    net.position.set(14.5, 0.88, 17.2);
    group.add(net);
    for (const lx of [13.5, 15.5]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.72, 1.15), darkMetalMat);
        leg.position.set(lx, 0.36, 17.2);
        leg.castShadow = true;
        group.add(leg);
    }

    const plantCoords = [
        [-17.6, -12.6], [17.6, -12.6], [-17.6, 1.0], [17.6, 1.0],
        [-3.2, -10.5], [3.2, -10.5], [-17.6, 19.3], [17.6, 19.3],
        [-5.2, 17.6], [5.2, 17.6],
    ];
    for (const [px, pz] of plantCoords) {
        group.add(createPlant(px, pz));
    }

    return group;
}

function createPlant(x, z) {
    const plant = new THREE.Group();
    const pot = new THREE.Mesh(
        new THREE.CylinderGeometry(0.32, 0.24, 0.52, 12),
        new THREE.MeshStandardMaterial({ color: 0x2a2f3d, roughness: 0.68, metalness: 0.18 })
    );
    pot.position.y = 0.26;
    pot.castShadow = true;
    plant.add(pot);

    const foliage = new THREE.Mesh(
        new THREE.DodecahedronGeometry(0.46, 0),
        new THREE.MeshStandardMaterial({ color: 0x2f6a5a, roughness: 0.8 })
    );
    foliage.position.y = 0.84;
    foliage.castShadow = true;
    plant.add(foliage);

    plant.position.set(x, 0, z);
    return plant;
}
