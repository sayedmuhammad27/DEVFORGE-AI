import { AMENITY_SPOTS, buildCorridorPath } from './Waypoints.js';
import { ACTIVITY_SLOTS as LAYOUT_SLOTS } from './SpatialLayout.js';

function lerpAngle(current, target, alpha) {
    let diff = ((target - current + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (diff < -Math.PI) diff += Math.PI * 2;
    return current + diff * alpha;
}

function lerpNum(current, target, alpha) {
    return current + (target - current) * Math.min(1, alpha);
}

// Paired activities first so robots naturally team up for Ping-Pong, PS, Billiard, Garden & Coffee!
const ACTIVITY_ROTATION = ['ping_pong', 'playstation', 'billiard', 'garden', 'coffee', 'bookshelf', 'water_cooler'];

export class StatusAnimator {
    constructor(reduceMotion = false) {
        this.reduceMotion = reduceMotion;
        this.idleLifeEnabled = true;
        this.greetingName = 'Director';
        this.slotOccupants = new Map(); // `${key}:${slotIdx}` => slug
    }

    setIdleLifeEnabled(enabled) {
        this.idleLifeEnabled = Boolean(enabled);
    }

    setBubble(data, text) {
        if (!data.bubbleEl) return;
        if (!text) {
            data.bubbleEl.classList.add('hidden');
            data.bubbleEl.textContent = '';
            return;
        }
        data.bubbleEl.textContent = text;
        data.bubbleEl.classList.remove('hidden');
    }

    hideProps(data) {
        if (data.ticketMesh) data.ticketMesh.visible = false;
        if (data.controllerMesh) data.controllerMesh.visible = false;
        if (data.paddleMesh) data.paddleMesh.visible = false;
        if (data.cueMesh) data.cueMesh.visible = false;
    }

    claimSlot(key, slug) {
        const slots = LAYOUT_SLOTS[key];
        if (!slots) return null;
        for (let i = 0; i < slots.length; i++) {
            const id = `${key}:${i}`;
            if (!this.slotOccupants.has(id) || this.slotOccupants.get(id) === slug) {
                this.slotOccupants.set(id, slug);
                return { slotIdx: i, ...slots[i] };
            }
        }
        return null;
    }

    releaseSlugSlots(slug) {
        for (const [id, owner] of this.slotOccupants.entries()) {
            if (owner === slug) this.slotOccupants.delete(id);
        }
    }

    countAtActivity(characters, key) {
        let n = 0;
        for (const ch of characters.values()) {
            const st = ch.userData.idleState;
            if (st?.kind === 'visit' && st.key === key && st.phase === 'at_spot') {
                n += 1;
            }
        }
        return n;
    }

    findWaitingPartnerActivity(characters, mySlug) {
        for (const ch of characters.values()) {
            const st = ch.userData.idleState;
            if (ch.userData.agent?.slug !== mySlug && st?.kind === 'visit' && ['ping_pong', 'playstation', 'billiard', 'garden'].includes(st.key) && st.phase !== 'returning') {
                const slots = LAYOUT_SLOTS[st.key] || [];
                const occupied = [...this.slotOccupants.keys()].filter((k) => k.startsWith(`${st.key}:`)).length;
                if (occupied < slots.length) {
                    return st.key;
                }
            }
        }
        return null;
    }

    tick(characters, workstations, facilities, elapsedSeconds, deltaSeconds = 0.016, envGroup = null) {
        const dt = Math.min(Math.max(deltaSeconds, 0.004), 0.06);
        let serverBusy = false;

        // First count active players at ping-pong so the ball ONLY rallies when 2 real robots are playing!
        const pingPongPlayers = this.countAtActivity(characters, 'ping_pong');
        const billiardPlayers = this.countAtActivity(characters, 'billiard');

        for (const character of characters.values()) {
            const data = character.userData;
            const slug = data.agent?.slug;
            const {
                bodyGroup, leftArm, rightArm, leftLeg, rightLeg, beacon,
                status, baseBodyY, phaseOffset, activityLocation, ticketMesh,
                controllerMesh, paddleMesh, cueMesh, dormBerth,
            } = data;
            if (!bodyGroup) continue;

            character.rotation.order = 'YXZ';

            if (activityLocation === 'server_room') {
                serverBusy = true;
            }

            // Reset props by default each frame; active pose toggles only its own prop ON.
            this.hideProps(data);

            const isSleeping = Boolean(data.agent?.is_sleeping) && !data.handoff;

            // --- 1. SLEEPING IN MESS / DORMITORY BUNK BED (OFFLINE or IDLE >= 30 min) ---
            if (isSleeping && dormBerth) {
                this.releaseSlugSlots(slug);
                data.idleState = null;

                const footDist = Math.hypot(character.position.x - dormBerth.x, character.position.z - dormBerth.z);
                if (footDist > 0.3 && !this.reduceMotion) {
                    // Walk cleanly through the doorway to the bunkbed first, upright!
                    character.position.y = lerpNum(character.position.y, 0, dt * 8);
                    character.rotation.x = lerpAngle(character.rotation.x, 0, dt * 10);
                    if (!data.path || data.path.length === 0) {
                        data.path = buildCorridorPath(character.position, { x: dormBerth.x, z: dormBerth.z });
                        data.finalTarget = { x: dormBerth.x, z: dormBerth.z, yaw: -Math.PI / 2 };
                    }
                    this.setBubble(data, 'To Mess');
                } else {
                    // Climb into mattress & lie flat on back facing UP on pillow!
                    data.path = [];
                    character.position.x = lerpNum(character.position.x, dormBerth.x, this.reduceMotion ? 1 : dt * 8);
                    character.position.z = lerpNum(character.position.z, dormBerth.z, this.reduceMotion ? 1 : dt * 8);
                    character.position.y = lerpNum(character.position.y, dormBerth.y, this.reduceMotion ? 1 : dt * 6);
                    character.rotation.y = lerpAngle(character.rotation.y, -Math.PI / 2, this.reduceMotion ? 1 : dt * 6);
                    character.rotation.x = lerpAngle(character.rotation.x, -Math.PI / 2, this.reduceMotion ? 1 : dt * 6);

                    const breath = Math.sin(elapsedSeconds * 1.4 + phaseOffset) * 0.025;
                    bodyGroup.position.y = baseBodyY + breath;
                    bodyGroup.rotation.set(0, 0, 0);
                    leftArm.rotation.x = 0.08;
                    rightArm.rotation.x = 0.08;
                    if (leftLeg) leftLeg.rotation.x = 0;
                    if (rightLeg) rightLeg.rotation.x = 0;
                    this.setBubble(data, 'zzz');
                    continue;
                }
            } else {
                // Ensure awake robots stand cleanly upright on floor level!
                character.position.y = lerpNum(character.position.y, 0, this.reduceMotion ? 1 : dt * 10);
                character.rotation.x = lerpAngle(character.rotation.x, 0, this.reduceMotion ? 1 : dt * 10);
            }

            // --- 2. IDLE LIFE & MULTIPLAYER PAIRING ---
            if (this.idleLifeEnabled && !this.reduceMotion && !isSleeping && status === 'IDLE' && activityLocation === 'desk' && !data.handoff) {
                if (slug === 'customer-relations-manager') {
                    const greetOn = Math.floor((elapsedSeconds + phaseOffset) / 14) % 2 === 0;
                    this.setBubble(data, greetOn ? `Halo, ${this.greetingName}!` : '');
                } else if (!data.idleState) {
                    if (elapsedSeconds >= (data.nextIdleAt ?? 6)) {
                        // Prefer joining a teammate already waiting for Ping-Pong / PS / Billiard / Garden!
                        const partnerKey = this.findWaitingPartnerActivity(characters, slug);
                        const chosenKey = partnerKey || ACTIVITY_ROTATION[Math.floor((elapsedSeconds + phaseOffset * 3.1) % ACTIVITY_ROTATION.length)];
                        const slot = this.claimSlot(chosenKey, slug);
                        const spot = slot || AMENITY_SPOTS[chosenKey];

                        if (spot) {
                            const duration = AMENITY_SPOTS[chosenKey]?.duration ?? 12;
                            data.idleState = {
                                kind: 'visit',
                                key: chosenKey,
                                pose: slot?.pose || chosenKey,
                                yaw: spot.yaw ?? 0,
                                phase: 'going',
                                until: elapsedSeconds + duration,
                            };
                            data.path = buildCorridorPath(character.position, spot);
                            data.finalTarget = { x: spot.x, z: spot.z, yaw: spot.yaw ?? 0 };
                            this.setBubble(data, chosenKey === 'ping_pong' ? 'Ping-Pong?' : (AMENITY_SPOTS[chosenKey]?.label || chosenKey));
                        } else {
                            data.nextIdleAt = elapsedSeconds + 6;
                        }
                    } else {
                        this.setBubble(data, '');
                    }
                } else if (data.idleState.kind === 'visit' && data.idleState.phase === 'at_spot' && elapsedSeconds >= data.idleState.until) {
                    this.releaseSlugSlots(slug);
                    data.idleState.phase = 'returning';
                    data.path = buildCorridorPath(character.position, data.homePos);
                    data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                    this.setBubble(data, '');
                }
            } else if (data.idleState && !isSleeping) {
                this.releaseSlugSlots(slug);
                data.idleState = null;
                data.nextIdleAt = elapsedSeconds + 8 + (phaseOffset % 6);
                if (!data.handoff) {
                    this.setBubble(data, '');
                }
            }

            // --- 3. HANDOFF TICKET WALK ---
            if (data.handoff) {
                if (ticketMesh) {
                    ticketMesh.visible = data.handoff.phase === 'delivering';
                    ticketMesh.material.color.setHex(data.handoff.colorHex || 0xfb923c);
                }
                this.setBubble(data, data.handoff.phase === 'delivering' ? data.handoff.label : '');
            }

            // --- 4. DOORWAY-FIRST CORRIDOR WALKING ---
            const nextNode = data.path && data.path.length > 0 ? data.path[0] : data.finalTarget || data.targetPos;
            const dx = nextNode.x - character.position.x;
            const dz = nextNode.z - character.position.z;
            const dist = Math.hypot(dx, dz);
            const hasMoreNodes = Boolean(data.path && data.path.length > 1);
            const walking = dist > 0.14 || hasMoreNodes;
            data.isMoving = walking;

            if (this.reduceMotion) {
                if (data.handoff) {
                    const destWs = workstations?.get(data.handoff.toSlug);
                    if (destWs) destWs.userData.handoffFlashUntil = elapsedSeconds + 3.0;
                    data.handoff = null;
                    this.setBubble(data, '');
                }
                data.path = [];
                const ft = data.finalTarget || data.targetPos;
                character.position.set(ft.x, 0, ft.z);
                character.rotation.y = ft.yaw ?? data.targetYaw;
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.set(0, 0, 0);
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                continue;
            }

            if (walking && dist > 0.14) {
                const targetSpeed = data.handoff ? 5.6 : (isSleeping ? 3.0 : (data.idleState ? 3.4 : 4.8));
                const cornerFactor = dist < 0.9 && hasMoreNodes ? 0.65 : (dist < 0.8 ? Math.max(0.45, dist / 0.8) : 1.0);
                const speed = targetSpeed * cornerFactor;
                const step = Math.min(dist, dt * speed);
                character.position.x += (dx / dist) * step;
                character.position.z += (dz / dist) * step;

                const moveYaw = Math.atan2(dx, dz);
                character.rotation.y = lerpAngle(character.rotation.y, moveYaw, Math.min(1, dt * 8.5));

                const strideFreq = targetSpeed * 2.05;
                const stride = Math.sin(elapsedSeconds * strideFreq + phaseOffset);
                bodyGroup.position.y = baseBodyY + Math.abs(stride) * 0.065;
                bodyGroup.rotation.set(0.06, 0, stride * 0.032);
                leftArm.rotation.x = stride * 0.36;
                rightArm.rotation.x = data.handoff?.phase === 'delivering' ? -0.98 : -stride * 0.36;
                if (leftLeg) leftLeg.rotation.x = -stride * 0.48;
                if (rightLeg) rightLeg.rotation.x = stride * 0.48;
                beacon.position.y = 1.98 + Math.abs(stride) * 0.05;
                continue;
            }

            if (data.path && data.path.length > 0 && dist <= 0.14) {
                data.path.shift();
                if (data.path.length === 0) {
                    if (data.idleState?.kind === 'visit' && data.idleState.phase === 'going') {
                        data.idleState.phase = 'at_spot';
                        data.idleState.until = elapsedSeconds + (AMENITY_SPOTS[data.idleState.key]?.duration ?? 12);
                    } else if (data.idleState?.kind === 'visit' && data.idleState.phase === 'returning') {
                        this.releaseSlugSlots(slug);
                        data.idleState = null;
                        data.nextIdleAt = elapsedSeconds + 10 + (phaseOffset % 8);
                    } else if (data.handoff?.phase === 'delivering') {
                        const destWs = workstations?.get(data.handoff.toSlug);
                        if (destWs) destWs.userData.handoffFlashUntil = elapsedSeconds + 3.4;
                        if (data.handoff.meetAtGarden) {
                            data.handoff.phase = 'chatting';
                            data.handoff.chatUntil = elapsedSeconds + 7.5;
                        } else {
                            data.handoff.phase = 'returning';
                            data.path = buildCorridorPath(character.position, data.homePos);
                            data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                            this.setBubble(data, '');
                        }
                    } else if (data.handoff?.phase === 'returning') {
                        data.handoff = null;
                    }
                }
                continue;
            }

            // --- 5. STATIONARY REALISTIC POSES ---
            const desiredYaw = data.finalTarget?.yaw ?? data.targetYaw;
            character.rotation.y = lerpAngle(character.rotation.y, desiredYaw, Math.min(1, dt * 6.5));
            const t = elapsedSeconds + phaseOffset;

            const atPose = data.idleState?.kind === 'visit' && data.idleState.phase === 'at_spot' ? data.idleState.pose : null;

            if (data.handoff?.phase === 'chatting') {
                if (leftLeg) leftLeg.rotation.x = lerpNum(leftLeg.rotation.x, 0, dt * 8);
                if (rightLeg) rightLeg.rotation.x = lerpNum(rightLeg.rotation.x, 0, dt * 8);
                this.setBubble(data, data.handoff.label);
                bodyGroup.position.y = baseBodyY + Math.abs(Math.sin(t * 4.5)) * 0.04;
                bodyGroup.rotation.set(0.03, Math.sin(t * 2.0) * 0.14, 0);
                rightArm.rotation.x = -0.5 + Math.sin(t * 6.0) * 0.22;
                leftArm.rotation.x = -0.25 + Math.cos(t * 6.0) * 0.14;
                if (elapsedSeconds >= (data.handoff.chatUntil || 0)) {
                    data.handoff.phase = 'returning';
                    data.path = buildCorridorPath(character.position, data.homePos);
                    data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                    this.setBubble(data, '');
                }
            } else if (atPose === 'sit_ps') {
                // ACTUALLY SEATED ON SOFA facing TV holding white game controller!
                if (controllerMesh) controllerMesh.visible = true;
                this.setBubble(data, 'Playing PS');
                bodyGroup.position.y = baseBodyY - 0.36 + Math.sin(t * 3.8) * 0.025;
                bodyGroup.rotation.set(0.14 + Math.sin(t * 2.6) * 0.03, Math.sin(t * 2.1) * 0.08, Math.sin(t * 3.2) * 0.03);
                if (leftLeg) leftLeg.rotation.x = -1.45;
                if (rightLeg) rightLeg.rotation.x = -1.45;
                leftArm.rotation.x = -0.82 + Math.sin(t * 10.5) * 0.06;
                rightArm.rotation.x = -0.82 + Math.cos(t * 10.5) * 0.06;
            } else if (atPose === 'sit_bench' || atPose === 'sit_stool') {
                // ACTUALLY SEATED on wooden Garden Bench or Café Stool!
                this.setBubble(data, atPose === 'sit_bench' ? 'Relaxing' : 'Coffee');
                bodyGroup.position.y = baseBodyY - 0.34 + Math.sin(t * 1.6) * 0.015;
                bodyGroup.rotation.set(0.02, Math.sin(t * 0.9) * 0.16, 0);
                if (leftLeg) leftLeg.rotation.x = -1.42;
                if (rightLeg) rightLeg.rotation.x = -1.42;
                leftArm.rotation.x = -0.25;
                rightArm.rotation.x = atPose === 'sit_stool' ? -0.62 + Math.sin(t * 2.2) * 0.16 : -0.25;
            } else if (atPose === 'ping_pong') {
                if (paddleMesh) paddleMesh.visible = true;
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;

                if (pingPongPlayers >= 2) {
                    this.setBubble(data, 'Ping-Pong!');
                    const side = desiredYaw > 0 ? -1 : 1;
                    const swing = Math.sin(elapsedSeconds * 4.4 + (side > 0 ? Math.PI : 0));
                    bodyGroup.position.y = baseBodyY + Math.abs(swing) * 0.05;
                    bodyGroup.rotation.set(0.14, swing * 0.18, side * 0.04);
                    rightArm.rotation.x = -0.65 + swing * 0.58;
                    leftArm.rotation.x = -0.3;
                } else {
                    // Honest multiplayer rule: Ping-Pong cannot be played solo!
                    this.setBubble(data, 'Need partner');
                    bodyGroup.position.y = baseBodyY + Math.sin(t * 1.8) * 0.015;
                    bodyGroup.rotation.set(0, Math.sin(t * 1.2) * 0.25, 0);
                    rightArm.rotation.x = -0.35;
                    leftArm.rotation.x = 0;
                }
            } else if (atPose === 'billiard') {
                if (cueMesh) cueMesh.visible = true;
                this.setBubble(data, billiardPlayers >= 2 ? 'Billiard Match' : 'Practicing Pool');
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                const strokeCycle = (elapsedSeconds * 0.8 + phaseOffset) % 3.2;
                const thrust = strokeCycle > 2.4 ? -0.22 : Math.sin(strokeCycle * 2.0) * 0.1;
                bodyGroup.position.y = baseBodyY - 0.08;
                bodyGroup.rotation.set(0.28, 0, 0);
                rightArm.rotation.x = -0.92 + thrust;
                leftArm.rotation.x = -0.78;
                cueMesh.position.z = 1.05 - thrust * 0.7;
            } else if (activityLocation === 'design_board') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.8) * 0.03;
                bodyGroup.rotation.set(0.05, Math.sin(t * 1.4) * 0.14, Math.sin(t * 2.0) * 0.04);
                rightArm.rotation.x = -0.82 + Math.sin(t * 7.8) * 0.28;
                leftArm.rotation.x = -0.25;
            } else if (activityLocation === 'server_room') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.sin(t * 4.5) * 0.025;
                bodyGroup.rotation.set(0.09, Math.sin(t * 1.8) * 0.08, 0);
                leftArm.rotation.x = -0.68 + Math.sin(t * 9.5) * 0.18;
                rightArm.rotation.x = -0.68 + Math.cos(t * 9.5) * 0.18;
            } else if (status === 'WORKING') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.sin(t * 5.8) * 0.022;
                bodyGroup.rotation.set(0.11 + Math.sin(t * 2.4) * 0.02, Math.sin(t * 1.55) * 0.12, Math.sin(t * 2.9) * 0.02);
                leftArm.rotation.x = -0.72 + Math.sin(t * 13.5) * 0.18;
                rightArm.rotation.x = -0.72 + Math.sin(t * 13.5 + Math.PI * 0.85) * 0.18;
            } else if (status === 'THINKING') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.sin(t * 2.0) * 0.032;
                bodyGroup.rotation.set(-0.02, Math.sin(t * 0.9) * 0.1, Math.sin(t * 1.4) * 0.055);
                rightArm.rotation.x = -0.88 + Math.sin(t * 1.8) * 0.06;
                leftArm.rotation.x = -0.22;
            } else if (status === 'REVIEWING') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.0) * 0.024;
                bodyGroup.rotation.set(0.08 + Math.sin(t * 2.2) * 0.04, Math.sin(t * 1.8) * 0.14, Math.sin(t * 1.6) * 0.035);
                rightArm.rotation.x = -0.62 + Math.sin(t * 4.2) * 0.22;
                leftArm.rotation.x = -0.35;
            } else if (status === 'COMMUNICATING') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY + Math.abs(Math.sin(t * 4.2)) * 0.05;
                bodyGroup.rotation.set(0, Math.sin(t * 1.9) * 0.12, 0);
                rightArm.rotation.x = -0.45 + Math.sin(t * 5.2) * 0.18;
                leftArm.rotation.x = -0.2 + Math.cos(t * 5.2) * 0.1;
            } else if (status === 'ERROR') {
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.set(0, 0, Math.sin(t * 12.0) * 0.04);
                leftArm.rotation.x = -0.3;
                rightArm.rotation.x = -0.3;
            } else {
                if (leftLeg) leftLeg.rotation.x = lerpNum(leftLeg.rotation.x, 0, dt * 8);
                if (rightLeg) rightLeg.rotation.x = lerpNum(rightLeg.rotation.x, 0, dt * 8);
                bodyGroup.position.y = baseBodyY + Math.sin(t * 1.3) * 0.012;
                bodyGroup.rotation.set(0, Math.sin(t * 0.5) * 0.04, 0);
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
            }
        }

        // Workstation monitor scrolling bars & keyboard glow.
        if (workstations) {
            for (const ws of workstations.values()) {
                const { screenBars, screenMat, kbMat, agent, handoffFlashUntil } = ws.userData;
                const flashing = Boolean(handoffFlashUntil && elapsedSeconds < handoffFlashUntil);
                const status = agent?.status;
                const active = ['WORKING', 'THINKING', 'REVIEWING', 'COMMUNICATING'].includes(status);

                if (flashing) {
                    if (!ws.userData.wasFlashing) {
                        ws.userData.savedScreenColor = screenMat.color.getHex();
                        ws.userData.savedScreenEmissive = screenMat.emissive.getHex();
                        ws.userData.savedScreenIntensity = screenMat.emissiveIntensity;
                        ws.userData.wasFlashing = true;
                    }
                    screenMat.color.setHex(0x9fd3ff);
                    screenMat.emissive.setHex(0x9fd3ff);
                    screenMat.emissiveIntensity = 1.6;
                } else if (ws.userData.wasFlashing) {
                    screenMat.color.setHex(ws.userData.savedScreenColor ?? 0x0f1116);
                    screenMat.emissive.setHex(ws.userData.savedScreenEmissive ?? 0x000000);
                    screenMat.emissiveIntensity = ws.userData.savedScreenIntensity ?? 0;
                    ws.userData.wasFlashing = false;
                }

                if (kbMat && status === 'WORKING' && !this.reduceMotion) {
                    kbMat.emissiveIntensity = 0.35 + Math.abs(Math.sin(elapsedSeconds * 10.0)) * 0.45;
                }

                if (screenBars) {
                    for (let i = 0; i < screenBars.length; i++) {
                        const bar = screenBars[i];
                        bar.visible = active || flashing;
                        if (bar.visible && !this.reduceMotion) {
                            const scroll = ((elapsedSeconds * (status === 'WORKING' ? 0.55 : 0.25) + (i % 4) * 0.25) % 1);
                            bar.position.y = 0.16 - scroll * 0.34;
                            bar.scale.x = 0.5 + Math.abs(Math.sin(elapsedSeconds * 2.8 + i * 1.4)) * 0.55;
                        }
                    }
                }
            }
        }

        const serverRoom = facilities?.get('server-room');
        if (serverRoom?.userData) {
            const { rackStrips, dataBeam } = serverRoom.userData;
            if (dataBeam) {
                dataBeam.visible = serverBusy;
                if (serverBusy && !this.reduceMotion) {
                    dataBeam.material.opacity = 0.18 + Math.abs(Math.sin(elapsedSeconds * 5.5)) * 0.3;
                }
            }
            if (rackStrips) {
                for (let i = 0; i < rackStrips.length; i++) {
                    rackStrips[i].emissiveIntensity = serverBusy
                        ? (this.reduceMotion ? 1.8 : 0.9 + Math.abs(Math.sin(elapsedSeconds * 7 + i)) * 1.6)
                        : 0.65;
                    rackStrips[i].emissive.setHex(serverBusy ? 0x22d3ee : 0x22c55e);
                }
            }
        }

        // Living world details: Ping-pong ball ONLY rallies when 2 real robots play!
        if (envGroup?.userData && !this.reduceMotion) {
            const { pingBall, pondRipple, tvScreenMat } = envGroup.userData;
            if (pingBall) {
                if (pingPongPlayers >= 2) {
                    const rally = Math.sin(elapsedSeconds * 4.4);
                    pingBall.position.x = 19.6 + rally * 1.35;
                    pingBall.position.y = 0.95 + Math.abs(Math.cos(elapsedSeconds * 8.8)) * 0.38;
                    pingBall.position.z = 28.6 + Math.sin(elapsedSeconds * 2.2) * 0.28;
                } else {
                    pingBall.position.set(19.1, 0.9, 28.6);
                }
            }
            if (pondRipple) {
                const phase = (elapsedSeconds * 0.48) % 1;
                const sc = 0.7 + phase * 2.5;
                pondRipple.scale.set(sc, sc, 1);
                pondRipple.material.opacity = (1 - phase) * 0.5;
            }
            if (tvScreenMat) {
                const hue = (elapsedSeconds * 0.08) % 1;
                tvScreenMat.emissive.setHSL(0.55 + Math.sin(hue * Math.PI * 2) * 0.18, 0.78, 0.55);
                tvScreenMat.emissiveIntensity = 0.7 + Math.sin(elapsedSeconds * 3.2) * 0.25;
            }
        }
    }
}
