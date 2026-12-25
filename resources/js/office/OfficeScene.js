import * as THREE from 'three';
import { CSS2DObject, CSS2DRenderer } from 'three/examples/jsm/renderers/CSS2DRenderer.js';
import { OfficeCamera } from './OfficeCamera.js';
import { setupOfficeLighting } from './OfficeLighting.js';
import { buildOfficeEnvironment } from './OfficeEnvironment.js';
import { buildWorkstation, updateWorkstationState } from './Workstation.js';
import { createEmployeeCharacter, applyCharacterStatus } from './EmployeeCharacter.js';
import { buildSharedFacility, updateDesignBoardSketch } from './SharedFacility.js';
import { InteractionManager } from './InteractionManager.js';
import { StatusAnimator } from './StatusAnimator.js';

const MEETING_CENTER = new THREE.Vector3(0, 0, -3);
const SERVER_DOCKS = [
    new THREE.Vector3(11.6, 0, 4.9),
    new THREE.Vector3(13.0, 0, 4.9),
    new THREE.Vector3(14.4, 0, 4.9),
];
const DESIGN_BOARD_POS = new THREE.Vector3(-6.5, 0, -2.25);

export class OfficeScene {
    constructor(container, initialState, callbacks = {}) {
        this.container = container;
        this.callbacks = callbacks;
        this.state = initialState;
        this.workstations = new Map();
        this.characters = new Map();
        this.facilities = new Map();
        this.pooledLights = [];
        this.labelsVisible = true;
        this.rafId = null;
        this.reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.clock = new THREE.Clock();
        this.lastElapsed = 0;
        this.disposed = false;

        this.init();
    }

    init() {
        const width = Math.max(this.container.clientWidth, 320);
        const height = Math.max(this.container.clientHeight, 360);

        this.renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        this.renderer.setSize(width, height);
        this.renderer.outputColorSpace = THREE.SRGBColorSpace;
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 1.05;
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;

        this.labelRenderer = new CSS2DRenderer();
        this.labelRenderer.setSize(width, height);
        this.labelRenderer.domElement.style.position = 'absolute';
        this.labelRenderer.domElement.style.inset = '0';
        this.labelRenderer.domElement.style.pointerEvents = 'none';

        this.container.innerHTML = '';
        this.container.appendChild(this.renderer.domElement);
        this.container.appendChild(this.labelRenderer.domElement);

        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0x09090b);

        setupOfficeLighting(this.scene);
        this.scene.add(buildOfficeEnvironment());

        // Two pooled real PointLights snapped dynamically to the top active working rooms for bounce lighting.
        for (let i = 0; i < 2; i++) {
            const pLight = new THREE.PointLight(0xfbbf24, 0, 11, 1.8);
            pLight.position.set(0, 2.5, 0);
            this.scene.add(pLight);
            this.pooledLights.push(pLight);
        }

        this.officeCamera = new OfficeCamera(width, height, this.renderer.domElement);
        this.animator = new StatusAnimator(this.reduceMotion);

        const pickTargets = [];
        for (const agent of this.state.agents || []) {
            const ws = buildWorkstation(agent);
            this.workstations.set(agent.slug, ws);
            this.scene.add(ws);
            pickTargets.push(ws);

            const character = createEmployeeCharacter(agent);
            character.position.copy(ws.userData.homeWorldPos);
            character.rotation.y = ws.userData.homeYaw;
            character.userData.homePos.copy(ws.userData.homeWorldPos);
            character.userData.homeYaw = ws.userData.homeYaw;
            character.userData.targetPos.copy(ws.userData.homeWorldPos);
            character.userData.targetYaw = ws.userData.homeYaw;

            character.traverse((node) => {
                if (node.isMesh) {
                    node.userData = { kind: 'agent', id: agent.id, slug: agent.slug };
                }
            });

            const labelDiv = document.createElement('div');
            labelDiv.className = 'df-office-label';
            const titleSpan = document.createElement('span');
            titleSpan.textContent = agent.name.replace(' Agent', '');
            const subSpan = document.createElement('span');
            subSpan.className = 'df-office-label-sub';
            subSpan.textContent = agent.status_label || agent.status;
            labelDiv.appendChild(titleSpan);
            labelDiv.appendChild(subSpan);

            const labelObj = new CSS2DObject(labelDiv);
            labelObj.position.set(0, 2.35, 0);
            character.add(labelObj);
            character.userData.labelObj = labelObj;
            character.userData.subLabel = subSpan;
            character.userData.agent = agent;

            this.characters.set(agent.slug, character);
            this.scene.add(character);
            pickTargets.push(character);
        }

        for (const facility of this.state.facilities || []) {
            const fac = buildSharedFacility(facility);
            this.facilities.set(facility.slug, fac);
            this.scene.add(fac);
            pickTargets.push(fac);
        }

        this.assignTargets(this.state);
        if (this.state.latest_design_sketch) {
            updateDesignBoardSketch(this.facilities.get('design-board'), this.state.latest_design_sketch);
        }
        this.snapAllCharacters();

        this.interactions = new InteractionManager(this.renderer.domElement, this.officeCamera.camera, pickTargets, {
            onHover: (hit, event) => {
                if (!this.callbacks.onHover) return;
                if (!hit) {
                    this.callbacks.onHover(null, event);
                    return;
                }
                const data = hit.kind === 'agent'
                    ? this.workstations.get(hit.slug)?.userData.agent
                    : this.facilities.get(hit.slug)?.userData.facility;
                this.callbacks.onHover({ kind: hit.kind, data }, event);
            },
            onSelect: (hit) => {
                if (hit.kind === 'agent') {
                    const ws = this.workstations.get(hit.slug);
                    const ch = this.characters.get(hit.slug);
                    if (ws && ch) {
                        this.officeCamera.focusOn(ch.position.x, ch.position.z, 1.7, this.reduceMotion);
                        this.callbacks.onSelectAgent?.(ws.userData.agent);
                    }
                } else if (hit.kind === 'facility') {
                    const fac = this.facilities.get(hit.slug);
                    if (fac) {
                        this.callbacks.onSelectFacility?.(fac.userData.facility);
                    }
                }
            },
        });

        this.resizeObserver = new ResizeObserver(() => this.handleResize());
        this.resizeObserver.observe(this.container);

        this.animate(performance.now());
    }

    snapAllCharacters() {
        for (const ch of this.characters.values()) {
            ch.position.copy(ch.userData.targetPos);
            ch.rotation.y = ch.userData.targetYaw;
        }
    }

    assignTargets(state) {
        const agents = state.agents || [];
        const meetingParticipants = agents.filter((a) => a.activity_location === 'meeting_room');
        const serverVisitors = agents.filter((a) => a.activity_location === 'server_room');

        const activeRooms = [];

        for (const agent of agents) {
            const ws = this.workstations.get(agent.slug);
            const ch = this.characters.get(agent.slug);
            if (!ws || !ch) continue;

            ch.userData.agent = agent;
            ch.userData.activityLocation = agent.activity_location || 'desk';

            if (agent.activity_location === 'meeting_room') {
                const idx = Math.max(0, meetingParticipants.findIndex((a) => a.slug === agent.slug));
                const count = Math.max(1, meetingParticipants.length);
                const angle = (idx / count) * Math.PI * 2;
                const sx = MEETING_CENTER.x + Math.cos(angle) * 2.15;
                const sz = MEETING_CENTER.z + Math.sin(angle) * 1.65;
                ch.userData.targetPos.set(sx, 0, sz);
                ch.userData.targetYaw = Math.atan2(MEETING_CENTER.x - sx, MEETING_CENTER.z - sz);
                ch.userData.subLabel.textContent = 'In Meeting';
            } else if (agent.activity_location === 'server_room') {
                const idx = Math.max(0, serverVisitors.findIndex((a) => a.slug === agent.slug));
                const dock = SERVER_DOCKS[idx % SERVER_DOCKS.length];
                ch.userData.targetPos.copy(dock);
                ch.userData.targetYaw = Math.PI;
                ch.userData.subLabel.textContent = 'Saving Data';
            } else if (agent.activity_location === 'design_board') {
                ch.userData.targetPos.copy(DESIGN_BOARD_POS);
                ch.userData.targetYaw = Math.PI;
                ch.userData.subLabel.textContent = 'Sketching';
            } else {
                ch.userData.targetPos.copy(ch.userData.homePos);
                ch.userData.targetYaw = ch.userData.homeYaw;
                ch.userData.subLabel.textContent = agent.status_label || agent.status;
            }

            if (['WORKING', 'THINKING', 'REVIEWING', 'COMMUNICATING'].includes(agent.status)) {
                activeRooms.push({ ws, status: agent.status });
            }
        }

        // Update pooled bounce lights for up to 2 active rooms.
        for (let i = 0; i < this.pooledLights.length; i++) {
            const light = this.pooledLights[i];
            const entry = activeRooms[i];
            if (!entry) {
                light.intensity = 0;
                continue;
            }
            const colorMap = { WORKING: 0x4ade80, THINKING: 0xfbbf24, REVIEWING: 0xfb923c, COMMUNICATING: 0x60a5fa };
            light.color.setHex(colorMap[entry.status] ?? 0xfbbf24);
            light.position.set(entry.ws.position.x, 2.55, entry.ws.position.z);
            light.intensity = entry.status === 'WORKING' ? 5.5 : 3.5;
        }
    }

    handleResize() {
        if (this.disposed) return;
        const width = Math.max(this.container.clientWidth, 320);
        const height = Math.max(this.container.clientHeight, 360);
        this.officeCamera.resize(width, height);
        this.renderer.setSize(width, height);
        this.labelRenderer.setSize(width, height);
        this.renderer.render(this.scene, this.officeCamera.camera);
        this.labelRenderer.render(this.scene, this.officeCamera.camera);
    }

    applyStateUpdate(nextState) {
        this.state = nextState;
        for (const agent of nextState.agents || []) {
            const ws = this.workstations.get(agent.slug);
            const ch = this.characters.get(agent.slug);
            if (ws) updateWorkstationState(ws, agent);
            if (ch) applyCharacterStatus(ch, agent.status);
        }
        this.assignTargets(nextState);
        if (nextState.latest_design_sketch) {
            updateDesignBoardSketch(this.facilities.get('design-board'), nextState.latest_design_sketch);
        }
    }

    focusDepartment(zoneSlug) {
        if (zoneSlug === 'all') {
            this.officeCamera.reset(this.reduceMotion);
            for (const ch of this.characters.values()) {
                ch.userData.labelObj.visible = this.labelsVisible;
            }
            return;
        }

        let sumX = 0;
        let sumZ = 0;
        let count = 0;
        for (const ws of this.workstations.values()) {
            const match = ws.userData.agent.department_slug === zoneSlug;
            const ch = this.characters.get(ws.userData.slug);
            if (ch) ch.userData.labelObj.visible = this.labelsVisible && match;
            if (match) {
                sumX += ws.position.x;
                sumZ += ws.position.z;
                count += 1;
            }
        }
        if (count > 0) {
            this.officeCamera.focusOn(sumX / count, sumZ / count, 1.45, this.reduceMotion);
        }
    }

    focusAgent(slug) {
        const ws = this.workstations.get(slug);
        const ch = this.characters.get(slug);
        if (!ws || !ch) return;
        this.officeCamera.focusOn(ch.position.x, ch.position.z, 1.75, this.reduceMotion);
        this.callbacks.onSelectAgent?.(ws.userData.agent);
    }

    setLabelsVisible(visible) {
        this.labelsVisible = visible;
        for (const ch of this.characters.values()) {
            ch.userData.labelObj.visible = visible;
        }
        for (const fac of this.facilities.values()) {
            fac.userData.labelObj.visible = visible;
        }
    }

    resetCamera() {
        this.officeCamera.reset(this.reduceMotion);
    }

    animate(now) {
        if (this.disposed) return;
        this.rafId = requestAnimationFrame((t) => this.animate(t));
        const elapsed = this.clock.getElapsedTime();
        const delta = elapsed - this.lastElapsed;
        this.lastElapsed = elapsed;

        this.officeCamera.update(now);
        this.animator.tick(this.characters, this.facilities, elapsed, delta);
        this.renderer.render(this.scene, this.officeCamera.camera);
        this.labelRenderer.render(this.scene, this.officeCamera.camera);
    }

    dispose() {
        this.disposed = true;
        if (this.rafId !== null) cancelAnimationFrame(this.rafId);
        this.resizeObserver?.disconnect();
        this.interactions?.dispose();
        this.officeCamera?.dispose();

        this.scene?.traverse((obj) => {
            if (obj.userData?.faceTexture) obj.userData.faceTexture.dispose();
            if (obj.userData?.boardTexture) obj.userData.boardTexture.dispose();
            if (obj.isMesh) {
                obj.geometry?.dispose();
                const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
                for (const mat of mats) {
                    if (!mat) continue;
                    mat.map?.dispose();
                    mat.normalMap?.dispose();
                    mat.roughnessMap?.dispose();
                    mat.dispose();
                }
            }
            if (obj.isCSS2DObject && obj.element?.parentNode) {
                obj.element.parentNode.removeChild(obj.element);
            }
        });

        this.renderer?.dispose();
    }
}

export function isWebGLAvailable() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(
            window.WebGLRenderingContext &&
            (canvas.getContext('webgl2') || canvas.getContext('webgl'))
        );
    } catch {
        return false;
    }
}
