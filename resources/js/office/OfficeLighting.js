import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

export function setupOfficeLighting(scene, renderer = null) {
    // Realistic PBR studio reflections (zero external HDR download) for glass, metal lifts, monitors & water!
    if (renderer) {
        const pmrem = new THREE.PMREMGenerator(renderer);
        const envTex = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
        scene.environment = envTex;
        scene.environmentIntensity = 0.42;
        pmrem.dispose();
    }

    const hemi = new THREE.HemisphereLight(0xdbeafe, 0x161b26, 1.15);
    hemi.position.set(0, 42, 0);
    scene.add(hemi);

    const key = new THREE.DirectionalLight(0xfff1dc, 2.05);
    key.position.set(34, 52, 38);
    key.castShadow = true;
    key.shadow.mapSize.width = 2048;
    key.shadow.mapSize.height = 2048;
    key.shadow.camera.near = 2;
    key.shadow.camera.far = 195;
    key.shadow.camera.left = -58;
    key.shadow.camera.right = 58;
    key.shadow.camera.top = 58;
    key.shadow.camera.bottom = -58;
    key.shadow.bias = -0.00045;
    key.shadow.normalBias = 0.04;
    scene.add(key);

    // Cool blue architectural sky-rim + warm orange architectural bounce.
    const coolRim = new THREE.DirectionalLight(0x7cb7ff, 0.92);
    coolRim.position.set(-28, 22, -22);
    scene.add(coolRim);

    const warmFill = new THREE.DirectionalLight(0xfb923c, 0.5);
    warmFill.position.set(-18, 12, 30);
    scene.add(warmFill);

    // Ambient warm fixture point pools over Recreation/Billiard Lounge, Coffee Bar & Zen Garden!
    const loungePool = new THREE.PointLight(0xfde68a, 14, 24, 1.6);
    loungePool.position.set(16.0, 3.8, 28.6);
    scene.add(loungePool);

    const coffeePool = new THREE.PointLight(0xfbbf24, 11, 20, 1.6);
    coffeePool.position.set(-21.5, 3.8, 29.0);
    scene.add(coffeePool);

    const gardenPool = new THREE.PointLight(0x38bdf8, 10, 18, 1.6);
    gardenPool.position.set(28.4, 2.8, 29.2);
    scene.add(gardenPool);

    const gameTvPool = new THREE.PointLight(0x818cf8, 9, 14, 1.7);
    gameTvPool.position.set(-12.0, 1.8, 29.2);
    scene.add(gameTvPool);

    // Cozy warm night-lamp pool inside the East Wing Mess / Dormitory.
    const dormPool = new THREE.PointLight(0xfdba74, 16, 28, 1.5);
    dormPool.position.set(35.2, 4.4, 0.0);
    scene.add(dormPool);

    return { hemi, key, coolRim, warmFill, loungePool, coffeePool, gardenPool, gameTvPool, dormPool };
}
