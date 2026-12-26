import * as THREE from 'three';

export function buildOfficeEnvironment() {
    const group = new THREE.Group();
    group.name = 'office_environment';

    const baseGeo = new THREE.BoxGeometry(40.8, 1.25, 37.8);
    const baseMat = new THREE.MeshStandardMaterial({ color: 0x11131a, roughness: 0.88, metalness: 0.14 });
    const baseMesh = new THREE.Mesh(baseGeo, baseMat);
    baseMesh.position.set(0, -0.78, 3.0);
    baseMesh.receiveShadow = true;
    group.add(baseMesh);

    const floorGeo = new THREE.BoxGeometry(39.4, 0.25, 36.4);
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x1a1e28, roughness: 0.82, metalness: 0.08 });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.position.set(0, -0.125, 3.0);
    floor.receiveShadow = true;
    group.add(floor);

    const zonePads = [
        { x: -9.75, z: -10.5, w: 12.6, d: 5.8, color: 0x222736 },
        { x: 9.75, z: -10.5, w: 12.6, d: 5.8, color: 0x1d2536 },
        { x: -13.0, z: -3.0, w: 6.2, d: 5.6, color: 0x272033 },
        { x: 13.0, z: -3.0, w: 6.2, d: 5.6, color: 0x222732 },
        { x: -9.0, z: 10.5, w: 17.8, d: 5.6, color: 0x1d2533 },
        { x: 9.0, z: 10.5, w: 17.8, d: 5.6, color: 0x1c2b29 },
        { x: 0.0, z: 16.5, w: 7.4, d: 5.4, color: 0x2d2316 },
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

    const wallMat = new THREE.MeshStandardMaterial({ color: 0x252a38, roughness: 0.74, metalness: 0.16 });
    const trimMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.45, metalness: 0.25 });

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

    const plantCoords = [
        [-17.4, -12.6], [17.4, -12.6], [-17.4, 1.0], [17.4, 1.0],
        [-3.2, -10.5], [3.2, -10.5], [-17.4, 13.6], [17.4, 13.6],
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
