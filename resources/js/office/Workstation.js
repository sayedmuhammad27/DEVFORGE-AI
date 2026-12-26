import * as THREE from 'three';
import { getRoomLayout } from './SpatialLayout.js';

const ACTIVE_LIGHT_COLORS = {
    WORKING: 0x4ade80,
    THINKING: 0xfbbf24,
    COMMUNICATING: 0x60a5fa,
    REVIEWING: 0xfb923c,
    ERROR: 0xf87171,
};

export function buildWorkstation(agent) {
    const layout = getRoomLayout(agent.slug, agent.position);
    const group = new THREE.Group();
    group.name = `workstation_${agent.slug}`;
    group.position.set(layout.x, 0, layout.z);

    const roomW = layout.w;
    const roomD = layout.d;
    const isTech = ['frontend-developer', 'backend-developer', 'database-engineer', 'system-architect', 'devops-engineer'].includes(agent.slug);

    const partitionMat = new THREE.MeshStandardMaterial({ color: 0x2a3040, roughness: 0.76, metalness: 0.18 });
    const glassMat = new THREE.MeshStandardMaterial({
        color: 0x94a3b8,
        emissive: 0x000000,
        emissiveIntensity: 0,
        transparent: true,
        opacity: 0.24,
        roughness: 0.15,
        metalness: 0.3,
    });
    const deskMat = new THREE.MeshStandardMaterial({ color: 0x5c473b, roughness: 0.56, metalness: 0.1 });
    const darkMetalMat = new THREE.MeshStandardMaterial({ color: 0x2b313e, roughness: 0.45, metalness: 0.42 });
    const floorMat = new THREE.MeshStandardMaterial({
        color: 0x1e232f,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.88,
        metalness: 0.08,
    });

    const floorHit = new THREE.Mesh(new THREE.BoxGeometry(roomW, 0.08, roomD), floorMat);
    floorHit.position.set(0, 0.04, 0);
    floorHit.receiveShadow = true;
    floorHit.userData = { kind: 'agent', id: agent.id, slug: agent.slug };
    group.add(floorHit);

    // Subtle warm/status floor wash when active.
    const lightWashMat = new THREE.MeshBasicMaterial({
        color: 0xfef3c7,
        transparent: true,
        opacity: 0,
        depthWrite: false,
    });
    const lightWash = new THREE.Mesh(new THREE.PlaneGeometry(roomW - 0.36, roomD - 0.36), lightWashMat);
    lightWash.rotation.x = -Math.PI / 2;
    lightWash.position.set(0, 0.09, 0);
    group.add(lightWash);

    // Low airy partitions on back (-Z), left (-X), right (+X). Front (+Z) is 100% open doorway!
    const wallSpecs = [
        { x: 0, z: -roomD / 2, w: roomW, d: 0.16 },
        { x: -roomW / 2, z: 0, w: 0.16, d: roomD },
        { x: roomW / 2, z: 0, w: 0.16, d: roomD },
    ];
    for (const s of wallSpecs) {
        const lower = new THREE.Mesh(new THREE.BoxGeometry(s.w, 0.85, s.d), partitionMat);
        lower.position.set(s.x, 0.425, s.z);
        lower.castShadow = true;
        lower.receiveShadow = true;
        group.add(lower);

        const glass = new THREE.Mesh(new THREE.BoxGeometry(s.w * 0.98, 0.58, s.d * 0.45), glassMat);
        glass.position.set(s.x, 1.14, s.z);
        group.add(glass);
    }

    // Overhead room lamp rail on the rear wall.
    const lampMat = new THREE.MeshStandardMaterial({
        color: 0x334155,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.25,
    });
    const lampBar = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.1, 0.2), lampMat);
    lampBar.position.set(0, 2.25, -roomD / 2 + 0.22);
    group.add(lampBar);
    for (const sx of [-1.35, 1.35]) {
        const post = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.82, 6), darkMetalMat);
        post.position.set(sx, 1.85, -roomD / 2 + 0.08);
        group.add(post);
    }

    // Spacious desk pushed toward back wall (-Z) so robot faces monitors while keeping South doorway wide open!
    const deskGroup = new THREE.Group();
    const deskZ = -0.95;

    const deskTop = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.12, 1.25), deskMat);
    deskTop.position.set(0, 0.78, deskZ);
    deskTop.castShadow = true;
    deskTop.receiveShadow = true;
    deskTop.userData = { kind: 'agent', id: agent.id, slug: agent.slug };
    deskGroup.add(deskTop);

    for (const lx of [-1.42, 1.42]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.74, 1.05), darkMetalMat);
        leg.position.set(lx, 0.37, deskZ);
        leg.castShadow = true;
        deskGroup.add(leg);
    }

    // Keyboard & mouse on desk + glowing LED indicator strip when typing!
    const kbMat = new THREE.MeshStandardMaterial({
        color: 0x1e293b,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.4,
    });
    const keyboard = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.04, 0.32), kbMat);
    keyboard.position.set(-0.08, 0.86, deskZ + 0.28);
    deskGroup.add(keyboard);

    const mouse = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.04, 0.2), darkMetalMat);
    mouse.position.set(0.62, 0.86, deskZ + 0.28);
    deskGroup.add(mouse);

    const mug = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.07, 0.16, 10), new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.35 }));
    mug.position.set(-1.18, 0.92, deskZ + 0.22);
    deskGroup.add(mug);

    // Desk monitor(s) facing robot (+Z): dual ultrawide for engineering/architect roles!
    const screenMat = new THREE.MeshStandardMaterial({
        color: 0x0f1116,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.2,
    });
    const screenBars = [];
    const barGeo = new THREE.PlaneGeometry(0.7, 0.036);
    const barMat = new THREE.MeshBasicMaterial({ color: 0xe0f2fe, transparent: true, opacity: 0.9 });

    const monitorSpecs = isTech
        ? [{ x: -0.62, rotY: 0.14, w: 1.05 }, { x: 0.62, rotY: -0.14, w: 1.05 }]
        : [{ x: 0.0, rotY: 0.0, w: 1.28 }];

    for (const ms of monitorSpecs) {
        const monStand = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.26, 0.12), darkMetalMat);
        monStand.position.set(ms.x, 0.95, deskZ - 0.34);
        deskGroup.add(monStand);

        const monHolder = new THREE.Group();
        monHolder.position.set(ms.x, 1.32, deskZ - 0.32);
        monHolder.rotation.y = ms.rotY;

        const bezel = new THREE.Mesh(new THREE.BoxGeometry(ms.w, 0.62, 0.07), darkMetalMat);
        bezel.castShadow = true;
        monHolder.add(bezel);

        const scr = new THREE.Mesh(new THREE.PlaneGeometry(ms.w - 0.1, 0.52), screenMat);
        scr.position.z = 0.038;
        monHolder.add(scr);

        for (let i = 0; i < 4; i++) {
            const bar = new THREE.Mesh(barGeo, barMat);
            bar.scale.x = (ms.w - 0.24) / 0.7;
            bar.position.set(-0.03, 0.15 - i * 0.1, 0.044);
            bar.userData.baseY = 0.15 - i * 0.1;
            bar.visible = false;
            monHolder.add(bar);
            screenBars.push(bar);
        }

        deskGroup.add(monHolder);
    }

    // Small chair base directly behind the robot's desk position.
    const chairSeat = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.4, 0.1, 14), partitionMat);
    chairSeat.position.set(0, 0.32, 0.65);
    chairSeat.castShadow = true;
    deskGroup.add(chairSeat);

    const cabinet = new THREE.Mesh(new THREE.BoxGeometry(0.85, 0.92, 0.7), partitionMat);
    cabinet.position.set(roomW / 2 - 0.65, 0.46, -roomD / 2 + 0.65);
    cabinet.castShadow = true;
    deskGroup.add(cabinet);

    group.add(deskGroup);

    // Home anchor in front of the keyboard facing North (Math.PI -> robot front -Z? No, robot face is +Z local, so rotation.y = Math.PI faces -Z desk!).
    const homeWorldPos = new THREE.Vector3(layout.x, 0, layout.z + 0.55);
    const homeYaw = Math.PI;

    group.userData = {
        kind: 'agent',
        id: agent.id,
        slug: agent.slug,
        layout,
        screenMat,
        screenBars,
        kbMat,
        lampMat,
        glassMat,
        floorMat,
        lightWashMat,
        floorHit,
        homeWorldPos,
        homeYaw,
        handoffFlashUntil: 0,
        agent,
    };

    applyRoomLighting(group, agent.status);
    return group;
}

export function applyRoomLighting(group, status) {
    const { screenMat, kbMat, lampMat, glassMat, floorMat, lightWashMat } = group.userData;
    const isWorkingLight = Boolean(ACTIVE_LIGHT_COLORS[status]);
    const colorHex = ACTIVE_LIGHT_COLORS[status] ?? 0x000000;

    if (isWorkingLight) {
        lampMat.color.setHex(0xfffbeb);
        lampMat.emissive.setHex(colorHex);
        lampMat.emissiveIntensity = status === 'WORKING' ? 1.9 : 1.2;

        lightWashMat.color.setHex(colorHex);
        lightWashMat.opacity = status === 'WORKING' ? 0.24 : 0.14;

        glassMat.emissive.setHex(colorHex);
        glassMat.emissiveIntensity = 0.24;

        floorMat.emissive.setHex(colorHex);
        floorMat.emissiveIntensity = 0.12;

        screenMat.color.setHex(colorHex);
        screenMat.emissive.setHex(colorHex);
        screenMat.emissiveIntensity = status === 'WORKING' ? 0.85 : 0.42;

        if (kbMat) {
            kbMat.emissive.setHex(colorHex);
            kbMat.emissiveIntensity = status === 'WORKING' ? 0.55 : 0.1;
        }
    } else {
        lampMat.color.setHex(0x334155);
        lampMat.emissive.setHex(0x000000);
        lampMat.emissiveIntensity = 0;

        lightWashMat.opacity = 0;
        glassMat.emissive.setHex(0x000000);
        glassMat.emissiveIntensity = 0;
        floorMat.emissive.setHex(0x000000);
        floorMat.emissiveIntensity = 0;

        if (kbMat) {
            kbMat.emissive.setHex(0x000000);
            kbMat.emissiveIntensity = 0;
        }

        const screenIdle = status === 'IDLE';
        screenMat.color.setHex(screenIdle ? 0x334155 : 0x0f1116);
        screenMat.emissive.setHex(screenIdle ? 0x1e293b : 0x000000);
        screenMat.emissiveIntensity = screenIdle ? 0.2 : 0;
    }
}

export function updateWorkstationState(group, agent) {
    group.userData.agent = agent;
    applyRoomLighting(group, agent.status);
}
