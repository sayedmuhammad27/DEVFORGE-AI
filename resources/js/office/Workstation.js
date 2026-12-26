import * as THREE from 'three';

const ACTIVE_LIGHT_COLORS = {
    WORKING: 0x4ade80,
    THINKING: 0xfbbf24,
    COMMUNICATING: 0x60a5fa,
    REVIEWING: 0xfb923c,
    ERROR: 0xf87171,
};

export function buildWorkstation(agent) {
    const group = new THREE.Group();
    group.name = `workstation_${agent.slug}`;
    group.position.set(agent.position.x, 0, agent.position.z);

    const roomW = agent.department_zone === 'engineering' || agent.department_zone === 'quality' ? 5.2 : 5.4;
    const roomD = 4.6;

    const partitionMat = new THREE.MeshStandardMaterial({ color: 0x2a3040, roughness: 0.76, metalness: 0.18 });
    const glassMat = new THREE.MeshStandardMaterial({
        color: 0x94a3b8,
        emissive: 0x000000,
        emissiveIntensity: 0,
        transparent: true,
        opacity: 0.3,
        roughness: 0.15,
        metalness: 0.3,
    });
    const deskMat = new THREE.MeshStandardMaterial({ color: 0x57453a, roughness: 0.56, metalness: 0.1 });
    const darkMetalMat = new THREE.MeshStandardMaterial({ color: 0x2f3542, roughness: 0.45, metalness: 0.4 });
    const floorMat = new THREE.MeshStandardMaterial({
        color: 0x1f2430,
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

    // Subtle translucent wash overlay activated when the room's lamp switches ON.
    const lightWashMat = new THREE.MeshBasicMaterial({
        color: 0xfef3c7,
        transparent: true,
        opacity: 0,
        depthWrite: false,
    });
    const lightWash = new THREE.Mesh(new THREE.PlaneGeometry(roomW - 0.3, roomD - 0.3), lightWashMat);
    lightWash.rotation.x = -Math.PI / 2;
    lightWash.position.set(0, 0.09, 0);
    group.add(lightWash);

    const wallSpecs = [
        { x: 0, z: -roomD / 2, w: roomW, d: 0.16 },
        { x: -roomW / 2, z: 0, w: 0.16, d: roomD },
        { x: roomW / 2, z: 0, w: 0.16, d: roomD },
    ];
    for (const s of wallSpecs) {
        const lower = new THREE.Mesh(new THREE.BoxGeometry(s.w, 1.0, s.d), partitionMat);
        lower.position.set(s.x, 0.5, s.z);
        lower.castShadow = true;
        lower.receiveShadow = true;
        group.add(lower);

        const glass = new THREE.Mesh(new THREE.BoxGeometry(s.w * 0.98, 0.65, s.d * 0.5), glassMat);
        glass.position.set(s.x, 1.325, s.z);
        group.add(glass);
    }

    // Overhead room lamp rail on the rear wall that lights up whenever this agent is active.
    const lampMat = new THREE.MeshStandardMaterial({
        color: 0x334155,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.25,
    });
    const lampBar = new THREE.Mesh(new THREE.BoxGeometry(2.8, 0.1, 0.18), lampMat);
    lampBar.position.set(0, 2.38, -roomD / 2 + 0.25);
    group.add(lampBar);

    for (const sx of [-1.15, 1.15]) {
        const post = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.85, 6), darkMetalMat);
        post.position.set(sx, 1.98, -roomD / 2 + 0.08);
        group.add(post);
    }

    const deskGroup = new THREE.Group();
    deskGroup.rotation.y = agent.desk_rotation || 0;

    const deskTop = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.12, 1.15), deskMat);
    deskTop.position.set(0, 0.78, -0.78);
    deskTop.castShadow = true;
    deskTop.receiveShadow = true;
    deskTop.userData = { kind: 'agent', id: agent.id, slug: agent.slug };
    deskGroup.add(deskTop);

    for (const lx of [-1.15, 1.15]) {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.74, 0.95), darkMetalMat);
        leg.position.set(lx, 0.37, -0.78);
        leg.castShadow = true;
        deskGroup.add(leg);
    }

    const screenMat = new THREE.MeshStandardMaterial({
        color: 0x0f1116,
        emissive: 0x000000,
        emissiveIntensity: 0,
        roughness: 0.2,
    });
    const monitor = new THREE.Mesh(new THREE.BoxGeometry(1.05, 0.58, 0.07), darkMetalMat);
    monitor.position.set(0, 1.24, -1.04);
    monitor.castShadow = true;
    deskGroup.add(monitor);

    const screen = new THREE.Mesh(new THREE.PlaneGeometry(0.95, 0.48), screenMat);
    screen.position.set(0, 1.24, -1.0);
    deskGroup.add(screen);

    const screenBars = [];
    const barGeo = new THREE.PlaneGeometry(0.68, 0.032);
    const barMat = new THREE.MeshBasicMaterial({ color: 0xe0f2fe, transparent: true, opacity: 0.85 });
    for (let i = 0; i < 4; i++) {
        const bar = new THREE.Mesh(barGeo, barMat);
        bar.position.set(-0.04, 1.38 - i * 0.09, -0.992);
        bar.visible = false;
        deskGroup.add(bar);
        screenBars.push(bar);
    }

    const cabinet = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.9, 0.65), partitionMat);
    cabinet.position.set(1.72, 0.45, -1.35);
    cabinet.castShadow = true;
    deskGroup.add(cabinet);

    group.add(deskGroup);

    // Home anchor in world coordinates for walking robots returning from meetings/server room.
    const localSeat = new THREE.Vector3(0, 0, 0.68);
    localSeat.applyAxisAngle(new THREE.Vector3(0, 1, 0), agent.desk_rotation || 0);
    const homeWorldPos = new THREE.Vector3(agent.position.x + localSeat.x, 0, agent.position.z + localSeat.z);

    group.userData = {
        kind: 'agent',
        id: agent.id,
        slug: agent.slug,
        screenMat,
        screenBars,
        lampMat,
        glassMat,
        floorMat,
        lightWashMat,
        floorHit,
        homeWorldPos,
        homeYaw: agent.desk_rotation || 0,
        handoffFlashUntil: 0,
        agent,
    };

    applyRoomLighting(group, agent.status);
    return group;
}

export function applyRoomLighting(group, status) {
    const { screenMat, lampMat, glassMat, floorMat, lightWashMat } = group.userData;
    const isWorkingLight = Boolean(ACTIVE_LIGHT_COLORS[status]);
    const colorHex = ACTIVE_LIGHT_COLORS[status] ?? 0x000000;

    if (isWorkingLight) {
        lampMat.color.setHex(0xfffbeb);
        lampMat.emissive.setHex(colorHex);
        lampMat.emissiveIntensity = status === 'WORKING' ? 1.85 : 1.15;

        lightWashMat.color.setHex(colorHex);
        lightWashMat.opacity = status === 'WORKING' ? 0.22 : 0.14;

        glassMat.emissive.setHex(colorHex);
        glassMat.emissiveIntensity = 0.22;

        floorMat.emissive.setHex(colorHex);
        floorMat.emissiveIntensity = 0.1;

        screenMat.color.setHex(colorHex);
        screenMat.emissive.setHex(colorHex);
        screenMat.emissiveIntensity = status === 'WORKING' ? 0.72 : 0.38;
    } else {
        lampMat.color.setHex(0x334155);
        lampMat.emissive.setHex(0x000000);
        lampMat.emissiveIntensity = 0;

        lightWashMat.opacity = 0;
        glassMat.emissive.setHex(0x000000);
        glassMat.emissiveIntensity = 0;
        floorMat.emissive.setHex(0x000000);
        floorMat.emissiveIntensity = 0;

        const screenIdle = status === 'IDLE';
        screenMat.color.setHex(screenIdle ? 0x334155 : 0x0f1116);
        screenMat.emissive.setHex(screenIdle ? 0x1e293b : 0x000000);
        screenMat.emissiveIntensity = screenIdle ? 0.18 : 0;
    }
}

export function updateWorkstationState(group, agent) {
    group.userData.agent = agent;
    applyRoomLighting(group, agent.status);
}
