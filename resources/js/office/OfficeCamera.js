import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

export class OfficeCamera {
    constructor(width, height, domElement) {
        this.frustumSize = 31;
        this.aspect = Math.max(width / Math.max(height, 1), 0.4);
        this.camera = new THREE.OrthographicCamera(
            (-this.frustumSize * this.aspect) / 2,
            (this.frustumSize * this.aspect) / 2,
            this.frustumSize / 2,
            -this.frustumSize / 2,
            0.1,
            180
        );

        this.defaultPosition = new THREE.Vector3(30, 26, 32);
        this.defaultTarget = new THREE.Vector3(0, 0.6, 0.5);
        this.camera.position.copy(this.defaultPosition);

        this.controls = new OrbitControls(this.camera, domElement);
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.08;
        this.controls.target.copy(this.defaultTarget);
        this.controls.minZoom = 0.65;
        this.controls.maxZoom = 2.8;
        this.controls.maxPolarAngle = Math.PI / 2.25;
        this.controls.minPolarAngle = 0.35;
        this.controls.enablePan = true;
        this.controls.update();

        this.transition = null;
    }

    resize(width, height) {
        this.aspect = Math.max(width / Math.max(height, 1), 0.4);
        this.camera.left = (-this.frustumSize * this.aspect) / 2;
        this.camera.right = (this.frustumSize * this.aspect) / 2;
        this.camera.top = this.frustumSize / 2;
        this.camera.bottom = -this.frustumSize / 2;
        this.camera.updateProjectionMatrix();
    }

    focusOn(x, z, zoom = 1.65, reduceMotion = false) {
        const target = new THREE.Vector3(x, 1.0, z);
        const offset = new THREE.Vector3(16, 17, 18);
        const position = target.clone().add(offset);

        if (reduceMotion) {
            this.controls.target.copy(target);
            this.camera.position.copy(position);
            this.camera.zoom = zoom;
            this.camera.updateProjectionMatrix();
            this.controls.update();
            this.transition = null;
            return;
        }

        this.transition = {
            startTime: performance.now(),
            duration: 520,
            fromTarget: this.controls.target.clone(),
            toTarget: target,
            fromPos: this.camera.position.clone(),
            toPos: position,
            fromZoom: this.camera.zoom,
            toZoom: zoom,
        };
    }

    reset(reduceMotion = false) {
        if (reduceMotion) {
            this.controls.target.copy(this.defaultTarget);
            this.camera.position.copy(this.defaultPosition);
            this.camera.zoom = 1;
            this.camera.updateProjectionMatrix();
            this.controls.update();
            this.transition = null;
            return;
        }

        this.transition = {
            startTime: performance.now(),
            duration: 480,
            fromTarget: this.controls.target.clone(),
            toTarget: this.defaultTarget.clone(),
            fromPos: this.camera.position.clone(),
            toPos: this.defaultPosition.clone(),
            fromZoom: this.camera.zoom,
            toZoom: 1,
        };
    }

    update(now) {
        if (this.transition) {
            const elapsed = now - this.transition.startTime;
            const t = Math.min(elapsed / this.transition.duration, 1);
            const eased = 1 - Math.pow(1 - t, 3);

            this.controls.target.lerpVectors(this.transition.fromTarget, this.transition.toTarget, eased);
            this.camera.position.lerpVectors(this.transition.fromPos, this.transition.toPos, eased);
            this.camera.zoom = THREE.MathUtils.lerp(this.transition.fromZoom, this.transition.toZoom, eased);
            this.camera.updateProjectionMatrix();

            if (t >= 1) {
                this.transition = null;
            }
        }

        this.controls.update();
    }

    dispose() {
        this.controls.dispose();
    }
}
