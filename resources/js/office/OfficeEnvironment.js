import * as THREE from 'three';
import { CSS2DObject } from 'three/examples/jsm/renderers/CSS2DRenderer.js';
import { CORRIDOR_ZS, DORM_BOUNDS, DORM_BUNK_ZS, FLOOR_CENTER_Z, FLOOR_DEPTH, FLOOR_WIDTH } from './SpatialLayout.js';

export function buildOfficeEnvironment() {
    const group = new THREE.Group();
    group.name = 'office_environment';

    const baseGeo = new THREE.BoxGeometry(FLOOR_WIDTH + 2.2, 1.5, FLOOR_DEPTH + 2.2);
    const baseMat = new THREE.MeshStandardMaterial({ color: 0x0c0e14, roughness: 0.88, metalness: 0.16 });
    const baseMesh = new THREE.Mesh(baseGeo, baseMat);
    baseMesh.position.set(0, -0.89, FLOOR_CENTER_Z);
    baseMesh.receiveShadow = true;
    group.add(baseMesh);

    const floorGeo = new THREE.BoxGeometry(FLOOR_WIDTH, 0.25, FLOOR_DEPTH);
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x171c26, roughness: 0.72, metalness: 0.12 });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.position.set(0, -0.125, FLOOR_CENTER_Z);
    floor.receiveShadow = true;
    group.add(floor);

    // Wide lined corridor strips matching SpatialLayout CORRIDOR_ZS (strictly West of Dormitory wall x=30.8).
    const corridorMat = new THREE.MeshStandardMaterial({ color: 0x11151e, roughness: 0.85, metalness: 0.08 });
    const laneLineMat = new THREE.MeshBasicMaterial({ color: 0x262d3d });
    for (const cz of CORRIDOR_ZS) {
        const stripW = cz < 20 ? 59.0 : 66.0;
        const stripX = cz < 20 ? -0.5 : 0.0;
        const strip = new THREE.Mesh(new THREE.BoxGeometry(stripW, 0.025, 3.0), corridorMat);
        strip.position.set(stripX, 0.013, cz);
        strip.receiveShadow = true;
        group.add(strip);

        const edgeA = new THREE.Mesh(new THREE.PlaneGeometry(stripW - 0.5, 0.06), laneLineMat);
        edgeA.rotation.x = -Math.PI / 2;
        edgeA.position.set(stripX, 0.028, cz - 1.45);
        group.add(edgeA);
        const edgeB = new THREE.Mesh(new THREE.PlaneGeometry(stripW - 0.5, 0.06), laneLineMat);
        edgeB.rotation.x = -Math.PI / 2;
        edgeB.position.set(stripX, 0.028, cz + 1.45);
        group.add(edgeB);
    }

    for (const ax of [-27.2, 27.2]) {
        const aisle = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.025, FLOOR_DEPTH - 6.0), corridorMat);
        aisle.position.set(ax, 0.012, FLOOR_CENTER_Z);
        aisle.receiveShadow = true;
        group.add(aisle);
    }

    // Department rugs & recreation/garden zone pads.
    const zonePads = [
        { x: -14.1, z: -15.5, w: 17.6, d: 6.4, color: 0x212738 },
        { x: 14.1, z: -15.5, w: 17.6, d: 6.4, color: 0x1c2538 },
        { x: -18.8, z: -4.2, w: 7.4, d: 6.4, color: 0x281f36 },
        { x: 18.8, z: -4.2, w: 7.4, d: 6.4, color: 0x212733 },
        { x: -13.2, z: 18.2, w: 25.0, d: 6.4, color: 0x1c2636 },
        { x: 13.2, z: 18.2, w: 25.0, d: 6.4, color: 0x1a2b29 },
        { x: 0.0, z: 28.2, w: 8.4, d: 6.2, color: 0x2f2416 },     // CRM Front Office
        { x: -23.5, z: 28.5, w: 12.2, d: 6.6, color: 0x222926 },  // Coffee Corner
        { x: -12.0, z: 28.8, w: 7.4, d: 6.4, color: 0x201c2f },   // PlayStation Gaming Lounge
        { x: 12.2, z: 28.6, w: 7.4, d: 6.4, color: 0x192c25 },    // Billiard Lounge
        { x: 19.6, z: 28.6, w: 6.8, d: 6.4, color: 0x25232f },    // Ping-Pong Bay
        { x: 28.0, z: 28.6, w: 9.8, d: 7.0, color: 0x1f3a29 },    // Outdoor Zen Garden Lawn!
    ];
    for (const pad of zonePads) {
        const mesh = new THREE.Mesh(
            new THREE.BoxGeometry(pad.w, 0.04, pad.d),
            new THREE.MeshStandardMaterial({ color: pad.color, roughness: pad.color === 0x1f3a29 ? 0.95 : 0.86, metalness: 0.05 })
        );
        mesh.position.set(pad.x, 0.02, pad.z);
        mesh.receiveShadow = true;
        group.add(mesh);
    }

    const wallMat = new THREE.MeshStandardMaterial({ color: 0x232938, roughness: 0.68, metalness: 0.2 });
    const trimMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.42, metalness: 0.3 });
    const steelMat = new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.28, metalness: 0.78 });
    const darkMetalMat = new THREE.MeshStandardMaterial({ color: 0x151821, roughness: 0.4, metalness: 0.58 });
    const walnutMat = new THREE.MeshStandardMaterial({ color: 0x5c4639, roughness: 0.5 });
    const terracottaMat = new THREE.MeshStandardMaterial({ color: 0x9a4a35, roughness: 0.78 });
    const tealMat = new THREE.MeshStandardMaterial({ color: 0x2f6a70, roughness: 0.6 });
    const feltGreenMat = new THREE.MeshStandardMaterial({ color: 0x15803d, roughness: 0.9 });
    const glassMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, transparent: true, opacity: 0.22, roughness: 0.08, metalness: 0.45 });

    const backZ = FLOOR_CENTER_Z - FLOOR_DEPTH / 2;
    const leftX = -FLOOR_WIDTH / 2;

    const backWall = new THREE.Mesh(new THREE.BoxGeometry(FLOOR_WIDTH, 3.3, 0.42), wallMat);
    backWall.position.set(0, 1.65, backZ + 0.21);
    backWall.castShadow = true;
    backWall.receiveShadow = true;
    group.add(backWall);

    const backTrim = new THREE.Mesh(new THREE.BoxGeometry(FLOOR_WIDTH, 0.14, 0.5), trimMat);
    backTrim.position.set(0, 3.32, backZ + 0.21);
    group.add(backTrim);

    const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.42, 3.3, FLOOR_DEPTH), wallMat);
    leftWall.position.set(leftX + 0.21, 1.65, FLOOR_CENTER_Z);
    leftWall.castShadow = true;
    leftWall.receiveShadow = true;
    group.add(leftWall);

    const leftTrim = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.14, FLOOR_DEPTH), trimMat);
    leftTrim.position.set(leftX + 0.21, 3.32, FLOOR_CENTER_Z);
    group.add(leftTrim);

    // Subtle glowing linear architectural sconce lights along back wall.
    const posterPalette = [0xfb923c, 0x38bdf8, 0x4ade80, 0xa78bfa];
    for (let i = 0; i < 4; i++) {
        const px = -21.0 + i * 14.0;
        const pFrame = new THREE.Mesh(new THREE.BoxGeometry(2.4, 1.5, 0.1), darkMetalMat);
        pFrame.position.set(px, 2.05, backZ + 0.48);
        group.add(pFrame);
        const pArt = new THREE.Mesh(
            new THREE.PlaneGeometry(2.05, 1.2),
            new THREE.MeshBasicMaterial({ color: posterPalette[i % posterPalette.length] })
        );
        pArt.position.set(px, 2.05, backZ + 0.54);
        group.add(pArt);
    }

    // Lobby Lift / Elevator core on far-left wall.
    const liftFrame = new THREE.Mesh(new THREE.BoxGeometry(0.55, 3.0, 2.9), darkMetalMat);
    liftFrame.position.set(leftX + 0.55, 1.5, 28.2);
    liftFrame.castShadow = true;
    group.add(liftFrame);
    for (const dz of [-0.6, 0.6]) {
        const door = new THREE.Mesh(new THREE.BoxGeometry(0.14, 2.55, 1.12), steelMat);
        door.position.set(leftX + 0.86, 1.28, 28.2 + dz);
        group.add(door);
    }
    const liftDisplay = new THREE.Mesh(
        new THREE.BoxGeometry(0.1, 0.28, 1.1),
        new THREE.MeshStandardMaterial({ color: 0xfb923c, emissive: 0xfb923c, emissiveIntensity: 1.0 })
    );
    liftDisplay.position.set(leftX + 0.86, 2.75, 28.2);
    group.add(liftDisplay);

    // Double glass entrance doors.
    const doorGlass = new THREE.Mesh(new THREE.BoxGeometry(0.12, 2.35, 3.2), glassMat);
    doorGlass.position.set(leftX + 0.45, 1.18, 21.6);
    group.add(doorGlass);
    const doorRug = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.04, 3.2), new THREE.MeshStandardMaterial({ color: 0x2b313f, roughness: 0.95 }));
    doorRug.position.set(leftX + 1.5, 0.03, 21.6);
    group.add(doorRug);

    // === COFFEE CORNER (x = -23.5, z = 29.8) ===
    const counter = new THREE.Mesh(new THREE.BoxGeometry(4.4, 1.0, 1.2), walnutMat);
    counter.position.set(-23.5, 0.5, 29.8);
    counter.castShadow = true;
    counter.receiveShadow = true;
    group.add(counter);

    const espresso = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.64, 0.6), steelMat);
    espresso.position.set(-24.5, 1.32, 29.8);
    espresso.castShadow = true;
    group.add(espresso);

    const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.08, 0.18, 10), new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.25 }));
    cup.position.set(-22.8, 1.09, 29.7);
    group.add(cup);

    const coolerBase = new THREE.Mesh(new THREE.BoxGeometry(0.62, 1.18, 0.62), new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 }));
    coolerBase.position.set(-28.4, 0.59, 27.6);
    coolerBase.castShadow = true;
    group.add(coolerBase);
    const jug = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.25, 0.58, 14), new THREE.MeshStandardMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.68, roughness: 0.1 }));
    jug.position.set(-28.4, 1.46, 27.6);
    group.add(jug);

    const cafeTable = new THREE.Mesh(new THREE.CylinderGeometry(0.68, 0.68, 0.09, 18), walnutMat);
    cafeTable.position.set(-19.2, 0.74, 28.4);
    cafeTable.castShadow = true;
    group.add(cafeTable);
    const cafeLeg = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.16, 0.72, 10), darkMetalMat);
    cafeLeg.position.set(-19.2, 0.36, 28.4);
    group.add(cafeLeg);
    for (const sx of [-20.1, -18.3]) {
        const stool = new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.25, 0.46, 12), tealMat);
        stool.position.set(sx, 0.23, 28.4);
        stool.castShadow = true;
        group.add(stool);
    }

    // === PLAYSTATION / GAMING LOUNGE (x = -12.0, z = 29.8) ===
    const tvStand = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.55, 0.78), darkMetalMat);
    tvStand.position.set(-12.0, 0.28, 30.8);
    tvStand.castShadow = true;
    group.add(tvStand);

    const tvFrame = new THREE.Mesh(new THREE.BoxGeometry(3.1, 1.55, 0.1), darkMetalMat);
    tvFrame.position.set(-12.0, 1.45, 30.95);
    tvFrame.castShadow = true;
    group.add(tvFrame);
    const tvScreenMat = new THREE.MeshStandardMaterial({
        color: 0x38bdf8,
        emissive: 0x6366f1,
        emissiveIntensity: 0.9,
        roughness: 0.15,
    });
    const tvScreen = new THREE.Mesh(new THREE.PlaneGeometry(2.85, 1.32), tvScreenMat);
    tvScreen.rotation.y = Math.PI;
    tvScreen.position.set(-12.0, 1.45, 30.89);
    group.add(tvScreen);

    // White PlayStation-style console tower + blue LED strip.
    const psBody = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.62, 0.42), new THREE.MeshStandardMaterial({ color: 0xf4f4f5, roughness: 0.28 }));
    psBody.position.set(-10.7, 0.85, 30.65);
    group.add(psBody);
    const psLed = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.52, 0.04), new THREE.MeshBasicMaterial({ color: 0x3b82f6 }));
    psLed.position.set(-10.7, 0.86, 30.43);
    group.add(psLed);

    // Gaming sofa facing the TV (+Z).
    const gameSofa = new THREE.Mesh(new THREE.BoxGeometry(3.0, 0.46, 1.05), terracottaMat);
    gameSofa.position.set(-12.0, 0.26, 27.6);
    gameSofa.castShadow = true;
    group.add(gameSofa);
    const gameSofaBack = new THREE.Mesh(new THREE.BoxGeometry(3.0, 0.56, 0.24), terracottaMat);
    gameSofaBack.position.set(-12.0, 0.66, 27.15);
    gameSofaBack.castShadow = true;
    group.add(gameSofaBack);

    // === BILLIARD / POOL TABLE (x = +12.2, z = 28.8) ===
    const poolFrame = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.34, 2.05), walnutMat);
    poolFrame.position.set(12.2, 0.72, 28.8);
    poolFrame.castShadow = true;
    group.add(poolFrame);
    const poolFelt = new THREE.Mesh(new THREE.BoxGeometry(3.18, 0.06, 1.65), feltGreenMat);
    poolFelt.position.set(12.2, 0.9, 28.8);
    poolFelt.receiveShadow = true;
    group.add(poolFelt);
    for (const [lx, lz] of [[10.75, 28.05], [13.65, 28.05], [10.75, 29.55], [13.65, 29.55]]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.65, 0.18), darkMetalMat);
        leg.position.set(lx, 0.33, lz);
        leg.castShadow = true;
        group.add(leg);
    }
    // Pool ball triangle + 2 cue sticks.
    const ballColors = [0xfef08a, 0xef4444, 0x3b82f6, 0xf97316, 0x111827, 0x22c55e];
    for (let i = 0; i < 6; i++) {
        const row = i < 1 ? 0 : (i < 3 ? 1 : 2);
        const col = i === 0 ? 0 : (i < 3 ? i - 1.5 : i - 4);
        const ball = new THREE.Mesh(new THREE.SphereGeometry(0.065, 10, 10), new THREE.MeshStandardMaterial({ color: ballColors[i], roughness: 0.15 }));
        ball.position.set(12.9 + row * 0.12, 0.98, 28.8 + col * 0.14);
        group.add(ball);
    }
    const cueBall = new THREE.Mesh(new THREE.SphereGeometry(0.068, 10, 10), new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.12 }));
    cueBall.position.set(11.35, 0.98, 28.8);
    group.add(cueBall);
    const cueStick = new THREE.Mesh(new THREE.CylinderGeometry(0.02, 0.032, 2.0, 8), new THREE.MeshStandardMaterial({ color: 0xd6b084, roughness: 0.45 }));
    cueStick.rotation.z = Math.PI / 2;
    cueStick.rotation.y = 0.08;
    cueStick.position.set(11.6, 0.97, 29.75);
    group.add(cueStick);

    // === PING-PONG TABLE + ANIMATED BALL (x = +19.6, z = 28.6) ===
    const pingTop = new THREE.Mesh(new THREE.BoxGeometry(3.0, 0.12, 1.75), tealMat);
    pingTop.position.set(19.6, 0.78, 28.6);
    pingTop.castShadow = true;
    pingTop.receiveShadow = true;
    group.add(pingTop);
    const pingLine = new THREE.Mesh(new THREE.PlaneGeometry(2.9, 0.04), new THREE.MeshBasicMaterial({ color: 0xffffff }));
    pingLine.rotation.x = -Math.PI / 2;
    pingLine.position.set(19.6, 0.845, 28.6);
    group.add(pingLine);
    const net = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.24, 1.78), new THREE.MeshStandardMaterial({ color: 0xf4f4f5, roughness: 0.7 }));
    net.position.set(19.6, 0.94, 28.6);
    group.add(net);
    for (const lx of [18.4, 20.8]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.76, 1.4), darkMetalMat);
        leg.position.set(lx, 0.38, 28.6);
        leg.castShadow = true;
        group.add(leg);
    }
    const pingBall = new THREE.Mesh(
        new THREE.SphereGeometry(0.06, 10, 10),
        new THREE.MeshBasicMaterial({ color: 0xffffff })
    );
    pingBall.position.set(19.6, 1.05, 28.6);
    group.add(pingBall);

    // === OUTDOOR ZEN GARDEN / COURTYARD TERRACE (x = +28.0, z = 28.6) ===
    const stoneMat = new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.85 });
    for (let i = 0; i < 4; i++) {
        const stone = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.45, 0.06, 8), stoneMat);
        stone.position.set(25.2 + i * 1.45, 0.055, 26.2 + (i % 2) * 0.28);
        group.add(stone);
    }
    // Glowing Zen water pond with animated ripple ring.
    const pondRim = new THREE.Mesh(new THREE.CylinderGeometry(1.75, 1.85, 0.14, 20), stoneMat);
    pondRim.position.set(28.4, 0.07, 29.5);
    pondRim.receiveShadow = true;
    group.add(pondRim);
    const pondWater = new THREE.Mesh(
        new THREE.CylinderGeometry(1.52, 1.52, 0.16, 20),
        new THREE.MeshStandardMaterial({ color: 0x0ea5e9, emissive: 0x0284c7, emissiveIntensity: 0.38, roughness: 0.08, metalness: 0.45 })
    );
    pondWater.position.set(28.4, 0.08, 29.5);
    group.add(pondWater);
    const pondRippleMat = new THREE.MeshBasicMaterial({ color: 0xe0f2fe, transparent: true, opacity: 0.45, side: THREE.DoubleSide });
    const pondRipple = new THREE.Mesh(new THREE.RingGeometry(0.35, 0.44, 24), pondRippleMat);
    pondRipple.rotation.x = -Math.PI / 2;
    pondRipple.position.set(28.4, 0.17, 29.5);
    group.add(pondRipple);

    // Garden wooden bench + warm bollard lamps.
    const benchSeat = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.1, 0.65), walnutMat);
    benchSeat.position.set(27.8, 0.44, 26.8);
    benchSeat.castShadow = true;
    group.add(benchSeat);
    for (const bx of [26.95, 28.65]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.44, 0.56), darkMetalMat);
        leg.position.set(bx, 0.22, 26.8);
        group.add(leg);
    }
    for (const [lx, lz] of [[24.4, 30.8], [31.5, 26.2]]) {
        const post = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.1, 0.85, 8), darkMetalMat);
        post.position.set(lx, 0.42, lz);
        group.add(post);
        const bulb = new THREE.Mesh(
            new THREE.CylinderGeometry(0.1, 0.1, 0.18, 10),
            new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xfb923c, emissiveIntensity: 1.4 })
        );
        bulb.position.set(lx, 0.92, lz);
        group.add(bulb);
    }

    // Trees inside the Zen Garden + subtle corner plants outside all walkways.
    const treeCoords = [[31.4, 30.2, 1.15], [25.0, 30.4, 0.92], [30.8, 26.6, 0.82]];
    for (const [tx, tz, sc] of treeCoords) {
        group.add(createGardenTree(tx, tz, sc));
    }

    // Decorative overhead warm pendant fixtures over Billiard Table, Coffee Bar, and Meeting Room.
    for (const [px, pz, color] of [[12.2, 28.8, 0xfef3c7], [-23.5, 29.8, 0xfde68a], [0, -4.2, 0xfef9c3]]) {
        const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.02, 0.02, 1.2, 6), darkMetalMat);
        cord.position.set(px, 4.1, pz);
        group.add(cord);
        const shade = new THREE.Mesh(
            new THREE.ConeGeometry(0.55, 0.34, 14, 1, true),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, side: THREE.DoubleSide, roughness: 0.4, metalness: 0.6 })
        );
        shade.position.set(px, 3.45, pz);
        group.add(shade);
        const bulb = new THREE.Mesh(
            new THREE.SphereGeometry(0.14, 10, 10),
            new THREE.MeshBasicMaterial({ color })
        );
        bulb.position.set(px, 3.3, pz);
        group.add(bulb);
    }

    for (const [px, pz] of [[-25.5, -19.5], [25.5, -19.5], [-30.0, 31.2], [-6.8, 28.8], [6.8, 28.8]]) {
        group.add(createPlant(px, pz));
    }

    // === EAST WING MESS / DORMITORY (6 double bunkbeds + 1 single cot = 13 full berths) ===
    const dormGroup = new THREE.Group();
    dormGroup.name = 'mess_dormitory';
    const dormW = DORM_BOUNDS.maxX - DORM_BOUNDS.minX;
    const dormD = DORM_BOUNDS.maxZ - DORM_BOUNDS.minZ;
    const dormRug = new THREE.Mesh(
        new THREE.BoxGeometry(dormW, 0.05, dormD),
        new THREE.MeshStandardMaterial({ color: 0x231f2e, roughness: 0.94 })
    );
    dormRug.position.set(DORM_BOUNDS.centerX, 0.025, DORM_BOUNDS.centerZ);
    dormRug.receiveShadow = true;
    dormGroup.add(dormRug);

    // Back (+X east outer wall) + North (-Z) + South (+Z) low cozy walls; West (-X) stays open at doorways!
    const eastDormWall = new THREE.Mesh(new THREE.BoxGeometry(0.32, 3.0, dormD), wallMat);
    eastDormWall.position.set(DORM_BOUNDS.maxX, 1.5, DORM_BOUNDS.centerZ);
    eastDormWall.castShadow = true;
    dormGroup.add(eastDormWall);
    const northDormWall = new THREE.Mesh(new THREE.BoxGeometry(dormW, 2.2, 0.24), wallMat);
    northDormWall.position.set(DORM_BOUNDS.centerX, 1.1, DORM_BOUNDS.minZ);
    dormGroup.add(northDormWall);
    const southDormWall = new THREE.Mesh(new THREE.BoxGeometry(dormW, 1.2, 0.24), wallMat);
    southDormWall.position.set(DORM_BOUNDS.centerX, 0.6, DORM_BOUNDS.maxZ);
    dormGroup.add(southDormWall);
    const westGlassLower = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.55, 2.8), glassMat);
    for (const wz of [-6.2, 6.2]) {
        const wg = westGlassLower.clone();
        wg.position.set(DORM_BOUNDS.minX, 0.9, wz);
        dormGroup.add(wg);
    }

    const mattressMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.85 });
    const pillowMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.9 });
    const blanketColors = [0x334155, 0x1e3a5f, 0x4c1d45, 0x7c2d12, 0x1f4e45, 0x3b3355];

    DORM_BUNK_ZS.forEach((bz, idx) => {
        const bMat = new THREE.MeshStandardMaterial({ color: blanketColors[idx % blanketColors.length], roughness: 0.92 });
        const bunk = buildBunkBed(darkMetalMat, walnutMat, mattressMat, pillowMat, bMat, true);
        bunk.position.set(36.7, 0, bz);
        dormGroup.add(bunk);

        // Cozy warm bedside sconce along the East wall per bunk.
        const sconce = new THREE.Mesh(
            new THREE.BoxGeometry(0.16, 0.26, 0.22),
            new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xfb923c, emissiveIntensity: 1.0 })
        );
        sconce.position.set(DORM_BOUNDS.maxX - 0.24, 1.55, bz + 1.15);
        dormGroup.add(sconce);
    });

    // 13th berth: cozy single cot centered at z = 0.0.
    const singleBlanket = new THREE.MeshStandardMaterial({ color: 0x0f766e, roughness: 0.92 });
    const cot = buildBunkBed(darkMetalMat, walnutMat, mattressMat, pillowMat, singleBlanket, false);
    cot.position.set(36.7, 0, 0.0);
    dormGroup.add(cot);

    const dormLabelEl = document.createElement('div');
    dormLabelEl.className = 'df-office-label df-office-label-facility';
    dormLabelEl.textContent = 'MESS / DORMITORY';
    const dormLabelObj = new CSS2DObject(dormLabelEl);
    dormLabelObj.position.set(DORM_BOUNDS.centerX, 3.6, DORM_BOUNDS.minZ + 1.0);
    dormGroup.add(dormLabelObj);

    group.add(dormGroup);

    group.userData = {
        pingBall,
        pondRipple,
        tvScreenMat,
        dormLabelObj,
    };

    return group;
}

function buildBunkBed(frameMat, woodMat, mattressMat, pillowMat, blanketMat, isDouble = true) {
    const bed = new THREE.Group();
    const len = 3.2;
    const wid = 1.55;
    const height = isDouble ? 2.55 : 0.95;

    // 4 steel corner posts.
    for (const px of [-len / 2 + 0.06, len / 2 - 0.06]) {
        for (const pz of [-wid / 2 + 0.06, wid / 2 - 0.06]) {
            const post = new THREE.Mesh(new THREE.BoxGeometry(0.1, height, 0.1), frameMat);
            post.position.set(px, height / 2, pz);
            post.castShadow = true;
            bed.add(post);
        }
    }

    const levels = isDouble ? [0.46, 2.02] : [0.46];
    for (const ly of levels) {
        const deck = new THREE.Mesh(new THREE.BoxGeometry(len, 0.12, wid), woodMat);
        deck.position.set(0, ly, 0);
        deck.castShadow = true;
        deck.receiveShadow = true;
        bed.add(deck);

        const mattress = new THREE.Mesh(new THREE.BoxGeometry(len - 0.2, 0.16, wid - 0.16), mattressMat);
        mattress.position.set(0, ly + 0.14, 0);
        bed.add(mattress);

        // Fluffy white pillow at East (+X) head side.
        const pillow = new THREE.Mesh(new THREE.BoxGeometry(0.58, 0.16, wid - 0.42), pillowMat);
        pillow.position.set(len / 2 - 0.52, ly + 0.27, 0);
        bed.add(pillow);

        // Folded blanket covering West/middle portion.
        const blanket = new THREE.Mesh(new THREE.BoxGeometry(1.75, 0.19, wid - 0.14), blanketMat);
        blanket.position.set(-0.55, ly + 0.22, 0);
        bed.add(blanket);
    }

    if (isDouble) {
        // Upper safety guardrail & access ladder at foot (-X).
        const rail = new THREE.Mesh(new THREE.BoxGeometry(len - 0.8, 0.08, 0.06), frameMat);
        rail.position.set(0.25, 2.48, wid / 2 - 0.06);
        bed.add(rail);
        const ladderRailA = new THREE.Mesh(new THREE.BoxGeometry(0.06, 1.9, 0.06), frameMat);
        ladderRailA.position.set(-len / 2 + 0.04, 1.25, -0.35);
        bed.add(ladderRailA);
        const ladderRailB = ladderRailA.clone();
        ladderRailB.position.z = 0.35;
        bed.add(ladderRailB);
        for (let r = 0; r < 4; r++) {
            const rung = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.05, 0.72), frameMat);
            rung.position.set(-len / 2 + 0.04, 0.65 + r * 0.42, 0);
            bed.add(rung);
        }
    }

    return bed;
}

function createGardenTree(x, z, scale = 1.0) {
    const tree = new THREE.Group();
    const trunk = new THREE.Mesh(
        new THREE.CylinderGeometry(0.14 * scale, 0.2 * scale, 1.3 * scale, 8),
        new THREE.MeshStandardMaterial({ color: 0x5c4033, roughness: 0.9 })
    );
    trunk.position.y = 0.65 * scale;
    trunk.castShadow = true;
    tree.add(trunk);

    const canopy1 = new THREE.Mesh(
        new THREE.DodecahedronGeometry(0.75 * scale, 0),
        new THREE.MeshStandardMaterial({ color: 0x2d6a4f, roughness: 0.85 })
    );
    canopy1.position.y = 1.65 * scale;
    canopy1.castShadow = true;
    tree.add(canopy1);

    const canopy2 = new THREE.Mesh(
        new THREE.DodecahedronGeometry(0.52 * scale, 0),
        new THREE.MeshStandardMaterial({ color: 0x40916c, roughness: 0.82 })
    );
    canopy2.position.set(0.22 * scale, 2.15 * scale, -0.15 * scale);
    canopy2.castShadow = true;
    tree.add(canopy2);

    tree.position.set(x, 0, z);
    return tree;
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
