import * as THREE from 'three';

export class InteractionManager {
    constructor(domElement, camera, targets, callbacks) {
        this.domElement = domElement;
        this.camera = camera;
        this.targets = targets;
        this.callbacks = callbacks;
        this.raycaster = new THREE.Raycaster();
        this.pointer = new THREE.Vector2();
        this.downPos = { x: 0, y: 0 };

        this.onPointerDown = this.handlePointerDown.bind(this);
        this.onPointerMove = this.handlePointerMove.bind(this);
        this.onPointerUp = this.handlePointerUp.bind(this);

        domElement.addEventListener('pointerdown', this.onPointerDown);
        domElement.addEventListener('pointermove', this.onPointerMove);
        domElement.addEventListener('pointerup', this.onPointerUp);
    }

    updatePointer(event) {
        const rect = this.domElement.getBoundingClientRect();
        this.pointer.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
        this.pointer.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
    }

    pick(event) {
        this.updatePointer(event);
        this.raycaster.setFromCamera(this.pointer, this.camera);
        const hits = this.raycaster.intersectObjects(this.targets, true);
        for (const hit of hits) {
            if (hit.object.userData && hit.object.userData.kind) {
                return hit.object.userData;
            }
        }
        return null;
    }

    handlePointerDown(event) {
        this.downPos = { x: event.clientX, y: event.clientY };
    }

    handlePointerMove(event) {
        const hit = this.pick(event);
        this.domElement.style.cursor = hit ? 'pointer' : 'grab';
        if (this.callbacks.onHover) {
            this.callbacks.onHover(hit, event);
        }
    }

    handlePointerUp(event) {
        const dist = Math.hypot(event.clientX - this.downPos.x, event.clientY - this.downPos.y);
        if (dist > 6) return;

        const hit = this.pick(event);
        if (hit && this.callbacks.onSelect) {
            this.callbacks.onSelect(hit);
        }
    }

    dispose() {
        this.domElement.removeEventListener('pointerdown', this.onPointerDown);
        this.domElement.removeEventListener('pointermove', this.onPointerMove);
        this.domElement.removeEventListener('pointerup', this.onPointerUp);
    }
}
