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
import { buildCorridorPath } from './Waypoints.js';
import { DESIGN_BOARD_DOCK, DORM_BERTHS, GARDEN_CHAT_SPOTS, MEETING_CENTER as MC, SERVER_DOCKS as SD } from './SpatialLayout.js';

const MEETING_CENTER = new THREE.Vector3(MC.x, 0, MC.z);
const SERVER_DOCKS = SD.map((p) => new THREE.Vector3(p.x, 0, p.z));
const DESIGN_BOARD_POS = new THREE.Vector3(DESIGN_BOARD_DOCK.x, 0, DESIGN_BOARD_DOCK.z);

const HANDOFF_COLORS = {
    crm_brief_submission: 0xf59e0b,
    crm_revision_request: 0xfb923c,
    project_intake: 0xeab308,
    telegram_directive: 0x38bdf8,
    design_revision: 0xa78bfa,
};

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
        this.seenHandoffIds = new Set();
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
        this.renderer.toneMappingExposure = 1.12;
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;

        this.labelRenderer = new CSS2DRenderer();
        this.labelRenderer.setSize(width, height);
        this.labelRenderer.domElement.style.position = 'absolute';
        this.labelRenderer.domElement.style.inset = '0';
        this.labelRenderer.domElement.style.pointerEvents = 'none';
        this.labelRenderer.domElement.style.zIndex = '0';
        this.labelRenderer.domElement.style.isolation = 'isolate';

        this.container.innerHTML = '';
        this.container.appendChild(this.renderer.domElement);
        this.container.appendChild(this.labelRenderer.domElement);

        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0x09090b);

        setupOfficeLighting(this.scene, this.renderer);
        this.envGroup = buildOfficeEnvironment();
        this.scene.add(this.envGroup);

        // Two pooled real PointLights snapped dynamically to the top active working rooms for bounce lighting.
        for (let i = 0; i < 2; i++) {
            const pLight = new THREE.PointLight(0xfbbf24, 0, 11, 1.8);
            pLight.position.set(0, 2.5, 0);
            this.scene.add(pLight);
            this.pooledLights.push(pLight);
        }

        this.officeCamera = new OfficeCamera(width, height, this.renderer.domElement);
        this.animator = new StatusAnimator(this.reduceMotion);
        if (this.state.director_first_name) {
            this.animator.greetingName = this.state.director_first_name;
        }
        for (const h of this.state.recent_handoffs || []) {
            this.seenHandoffIds.add(h.id);
        }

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

            const bubbleDiv = document.createElement('div');
            bubbleDiv.className = 'df-office-bubble hidden';
            labelDiv.appendChild(bubbleDiv);

            const labelObj = new CSS2DObject(labelDiv);
            labelObj.position.set(0, 2.35, 0);
            character.add(labelObj);
            character.userData.labelObj = labelObj;
            character.userData.subLabel = subSpan;
            character.userData.agent = agent;
            character.userData.bubbleEl = bubbleDiv;
            character.userData.bubbleObj = null;

            const ticketMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.28, 0.2, 0.04),
                new THREE.MeshBasicMaterial({ color: 0xfb923c })
            );
            ticketMesh.position.set(0.65, 1.05, 0.52);
            ticketMesh.visible = false;
            character.add(ticketMesh);
            character.userData.ticketMesh = ticketMesh;

            // Attach toggleable physical props for realistic PS, Ping-Pong, and Billiard animations.
            const controllerMesh = new THREE.Mesh(
                new THREE.BoxGeometry(0.42, 0.14, 0.18),
                new THREE.MeshStandardMaterial({ color: 0xf4f4f5, roughness: 0.35 })
            );
            controllerMesh.position.set(0, 0.82, 0.62);
            controllerMesh.visible = false;
            character.add(controllerMesh);
            character.userData.controllerMesh = controllerMesh;

            const paddleMesh = new THREE.Mesh(
                new THREE.CylinderGeometry(0.16, 0.16, 0.04, 12),
                new THREE.MeshStandardMaterial({ color: 0xef4444, roughness: 0.45 })
            );
            paddleMesh.rotation.z = Math.PI / 2;
            paddleMesh.position.set(0.68, 1.0, 0.56);
            paddleMesh.visible = false;
            character.add(paddleMesh);
            character.userData.paddleMesh = paddleMesh;

            const cueMesh = new THREE.Mesh(
                new THREE.CylinderGeometry(0.022, 0.036, 1.85, 8),
                new THREE.MeshStandardMaterial({ color: 0xd6b084, roughness: 0.42 })
            );
            cueMesh.rotation.x = Math.PI / 2;
            cueMesh.position.set(0.42, 0.96, 1.05);
            cueMesh.visible = false;
            character.add(cueMesh);
            character.userData.cueMesh = cueMesh;

            const berthIdx = this.characters.size % DORM_BERTHS.length;
            character.userData.dormBerth = DORM_BERTHS[berthIdx];
            character.userData.path = [];
            character.userData.finalTarget = {
                x: ws.userData.homeWorldPos.x,
                z: ws.userData.homeWorldPos.z,
                yaw: ws.userData.homeYaw,
            };
            character.userData.nextIdleAt = 6 + (agent.id || 1) * 2.2;
            character.userData.idleState = null;
            character.userData.handoff = null;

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
            ch.rotation.order = 'YXZ';
            if (ch.userData.agent?.is_sleeping && ch.userData.dormBerth) {
                const b = ch.userData.dormBerth;
                ch.position.set(b.x, b.y, b.z);
                ch.rotation.y = -Math.PI / 2;
                ch.rotation.x = -Math.PI / 2;
                ch.userData.finalTarget = { x: b.x, z: b.z, yaw: -Math.PI / 2 };
            } else {
                ch.position.copy(ch.userData.targetPos);
                ch.rotation.y = ch.userData.targetYaw;
                ch.rotation.x = 0;
                ch.userData.finalTarget = { x: ch.userData.targetPos.x, z: ch.userData.targetPos.z, yaw: ch.userData.targetYaw };
            }
            ch.userData.path = [];
        }
    }

    assignTargets(state, useCorridors = false) {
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

            let nextX = ch.userData.homePos.x;
            let nextZ = ch.userData.homePos.z;
            let nextYaw = ch.userData.homeYaw;

            if (agent.activity_location === 'meeting_room') {
                const idx = Math.max(0, meetingParticipants.findIndex((a) => a.slug === agent.slug));
                const count = Math.max(1, meetingParticipants.length);
                const angle = (idx / count) * Math.PI * 2;
                nextX = MEETING_CENTER.x + Math.cos(angle) * 2.45;
                nextZ = MEETING_CENTER.z + Math.sin(angle) * 1.85;
                nextYaw = Math.atan2(MEETING_CENTER.x - nextX, MEETING_CENTER.z - nextZ);
                ch.userData.subLabel.textContent = 'In Meeting';
            } else if (agent.activity_location === 'server_room') {
                const idx = Math.max(0, serverVisitors.findIndex((a) => a.slug === agent.slug));
                const dock = SERVER_DOCKS[idx % SERVER_DOCKS.length];
                nextX = dock.x;
                nextZ = dock.z;
                nextYaw = Math.PI;
                ch.userData.subLabel.textContent = 'Saving Data';
            } else if (agent.activity_location === 'design_board') {
                nextX = DESIGN_BOARD_POS.x;
                nextZ = DESIGN_BOARD_POS.z;
                nextYaw = Math.PI;
                ch.userData.subLabel.textContent = 'Sketching';
            } else if (agent.is_sleeping) {
                const berth = ch.userData.dormBerth;
                nextX = berth.x;
                nextZ = berth.z;
                nextYaw = Math.PI / 2;
                ch.userData.subLabel.textContent = agent.status === 'OFFLINE' ? 'Sleeping (Offline)' : `Sleeping (Idle ${agent.idle_minutes}m)`;
            } else if (['WORKING', 'THINKING', 'REVIEWING'].includes(agent.status)) {
                const etaPart = agent.is_over_avg ? `${agent.elapsed_seconds}s` : `~${agent.eta_label}`;
                ch.userData.subLabel.textContent = `${agent.status_label || agent.status} · ${agent.progress_pct || 0}% · ETA ${etaPart}`;
            } else {
                ch.userData.subLabel.textContent = agent.today_completed > 0
                    ? `${agent.status_label || agent.status} · ${agent.today_completed} today`
                    : (agent.status_label || agent.status);
            }

            const targetChanged = Math.hypot(ch.userData.targetPos.x - nextX, ch.userData.targetPos.z - nextZ) > 0.25;
            ch.userData.targetPos.set(nextX, 0, nextZ);
            ch.userData.targetYaw = nextYaw;

            if (!ch.userData.handoff && (!ch.userData.idleState || agent.status !== 'IDLE' || agent.activity_location !== 'desk')) {
                ch.userData.finalTarget = { x: nextX, z: nextZ, yaw: nextYaw };
                if (useCorridors && targetChanged) {
                    ch.userData.path = buildCorridorPath(ch.position, { x: nextX, z: nextZ });
                }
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
        if (nextState.director_first_name) {
            this.animator.greetingName = nextState.director_first_name;
        }
        for (const agent of nextState.agents || []) {
            const ws = this.workstations.get(agent.slug);
            const ch = this.characters.get(agent.slug);
            if (ws) updateWorkstationState(ws, agent);
            if (ch) applyCharacterStatus(ch, agent.status);
        }
        this.assignTargets(nextState, true);

        // Trigger real pair-gathering walk to Garden or Meeting Room when a fresh inter-agent message arrives.
        for (const h of nextState.recent_handoffs || []) {
            if (this.seenHandoffIds.has(h.id)) continue;
            this.seenHandoffIds.add(h.id);
            const sender = this.characters.get(h.from_slug);
            const receiver = this.characters.get(h.to_slug);
            const receiverWs = this.workstations.get(h.to_slug);
            if (!sender || !receiverWs || sender.userData.handoff) continue;

            const snippet = (h.message || h.event_type || 'Syncing').slice(0, 42);
            const useGarden = h.location === 'garden' && receiver && !receiver.userData.handoff && receiver.userData.status !== 'OFFLINE';

            if (useGarden) {
                const spotA = GARDEN_CHAT_SPOTS[0];
                const spotB = GARDEN_CHAT_SPOTS[1];
                sender.userData.idleState = null;
                receiver.userData.idleState = null;
                sender.userData.handoff = {
                    phase: 'delivering',
                    toSlug: h.to_slug,
                    colorHex: HANDOFF_COLORS[h.event_type] ?? 0x38bdf8,
                    label: snippet,
                    meetAtGarden: true,
                };
                receiver.userData.handoff = {
                    phase: 'delivering',
                    toSlug: h.from_slug,
                    colorHex: HANDOFF_COLORS[h.event_type] ?? 0x38bdf8,
                    label: `Listening: ${h.from_name || h.from_slug}`,
                    meetAtGarden: true,
                };
                sender.userData.path = buildCorridorPath(sender.position, spotA);
                sender.userData.finalTarget = { x: spotA.x, z: spotA.z, yaw: spotA.yaw };
                receiver.userData.path = buildCorridorPath(receiver.position, spotB);
                receiver.userData.finalTarget = { x: spotB.x, z: spotB.z, yaw: spotB.yaw };
            } else {
                const dest = receiverWs.userData.homeWorldPos;
                sender.userData.idleState = null;
                sender.userData.handoff = {
                    phase: 'delivering',
                    toSlug: h.to_slug,
                    colorHex: HANDOFF_COLORS[h.event_type] ?? 0xfb923c,
                    label: snippet,
                };
                sender.userData.path = buildCorridorPath(sender.position, { x: dest.x, z: dest.z });
                sender.userData.finalTarget = { x: dest.x, z: dest.z, yaw: receiverWs.userData.homeYaw };
            }
            break;
        }

        if (nextState.latest_design_sketch) {
            updateDesignBoardSketch(this.facilities.get('design-board'), nextState.latest_design_sketch);
        }
    }

    setCameraPreset(presetName) {
        this.officeCamera.setPreset(presetName, this.reduceMotion);
    }

    setIdleLifeEnabled(enabled) {
        this.animator.setIdleLifeEnabled(enabled);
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
            if (ch.userData.bubbleObj) ch.userData.bubbleObj.visible = visible;
        }
        if (this.envGroup?.userData?.dormLabelObj) {
            this.envGroup.userData.dormLabelObj.visible = visible;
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
        this.animator.tick(this.characters, this.workstations, this.facilities, elapsed, delta, this.envGroup);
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
