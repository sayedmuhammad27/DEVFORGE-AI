import * as THREE from 'three';

export function setupOfficeLighting(scene) {
    const hemi = new THREE.HemisphereLight(0xdbe4f0, 0x181c26, 1.05);
    hemi.position.set(0, 30, 0);
    scene.add(hemi);

    const key = new THREE.DirectionalLight(0xfff4e6, 1.85);
    key.position.set(32, 48, 36);
    key.castShadow = true;
    key.shadow.mapSize.width = 2048;
    key.shadow.mapSize.height = 2048;
    key.shadow.camera.near = 2;
    key.shadow.camera.far = 155;
    key.shadow.camera.left = -46;
    key.shadow.camera.right = 46;
    key.shadow.camera.top = 46;
    key.shadow.camera.bottom = -46;
    key.shadow.bias = -0.0005;
    key.shadow.normalBias = 0.04;
    scene.add(key);

    // Cool editorial rim light + subtle warm orange counter-fill to sculpt dark architectural silhouettes.
    const coolRim = new THREE.DirectionalLight(0x7cb7ff, 0.78);
    coolRim.position.set(-24, 18, -18);
    scene.add(coolRim);

    const warmFill = new THREE.DirectionalLight(0xfb923c, 0.42);
    warmFill.position.set(-14, 10, 24);
    scene.add(warmFill);

    return { hemi, key, coolRim, warmFill };
}
