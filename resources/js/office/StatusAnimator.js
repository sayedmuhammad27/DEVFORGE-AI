import { AMENITY_SPOTS, buildCorridorPath } from './Waypoints.js';

function lerpAngle(current, target, alpha) {
    let diff = ((target - current + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (diff < -Math.PI) diff += Math.PI * 2;
    return current + diff * alpha;
}

const AMENITY_KEYS = ['coffee', 'water_cooler', 'lounge_sofa', 'ping_pong', 'bookshelf'];

export class StatusAnimator {
    constructor(reduceMotion = false) {
        this.reduceMotion = reduceMotion;
        this.idleLifeEnabled = true;
        this.greetingName = 'Director';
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

    tick(characters, workstations, facilities, elapsedSeconds, deltaSeconds = 0.016) {
        const dt = Math.min(Math.max(deltaSeconds, 0.004), 0.1);
        let serverBusy = false;

        for (const character of characters.values()) {
            const data = character.userData;
            const {
                bodyGroup, leftArm, rightArm, leftLeg, rightLeg, beacon,
                status, baseBodyY, phaseOffset, activityLocation, ticketMesh,
            } = data;
            if (!bodyGroup) continue;

            if (activityLocation === 'server_room') {
                serverBusy = true;
            }

            // Manage subtle idle life ONLY when truly idle at home desk and no handoff walk is running.
            if (this.idleLifeEnabled && !this.reduceMotion && status === 'IDLE' && activityLocation === 'desk' && !data.handoff) {
                if (data.agent?.slug === 'customer-relations-manager') {
                    const greetOn = Math.floor((elapsedSeconds + phaseOffset) / 14) % 2 === 0;
                    this.setBubble(data, greetOn ? `Halo, ${this.greetingName}!` : '');
                } else if (!data.idleState) {
                    if (elapsedSeconds >= (data.nextIdleAt ?? 10)) {
                        const dozeRoll = ((elapsedSeconds + phaseOffset) % 10) > 6.5;
                        if (dozeRoll) {
                            data.idleState = { kind: 'doze', until: elapsedSeconds + 12 };
                            this.setBubble(data, 'zzz');
                        } else {
                            const key = AMENITY_KEYS[Math.floor((elapsedSeconds + phaseOffset * 3) % AMENITY_KEYS.length)];
                            const spot = AMENITY_SPOTS[key];
                            data.idleState = { kind: 'visit', key, phase: 'going', until: elapsedSeconds + spot.duration };
                            data.path = buildCorridorPath(character.position, spot);
                            data.finalTarget = { x: spot.x, z: spot.z, yaw: spot.yaw };
                            this.setBubble(data, spot.label);
                        }
                    } else {
                        this.setBubble(data, '');
                    }
                } else if (data.idleState.kind === 'doze' && elapsedSeconds >= data.idleState.until) {
                    data.idleState = null;
                    data.nextIdleAt = elapsedSeconds + 16 + (phaseOffset % 8);
                    this.setBubble(data, '');
                } else if (data.idleState.kind === 'visit' && data.idleState.phase === 'at_spot' && elapsedSeconds >= data.idleState.until) {
                    data.idleState.phase = 'returning';
                    data.path = buildCorridorPath(character.position, data.homePos);
                    data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                    this.setBubble(data, '');
                }
            } else if (data.idleState) {
                data.idleState = null;
                data.nextIdleAt = elapsedSeconds + 12 + (phaseOffset % 8);
                if (!data.handoff) {
                    this.setBubble(data, '');
                }
            }

            // Manage active Handoff Ticket Walk.
            if (data.handoff) {
                if (ticketMesh) {
                    ticketMesh.visible = data.handoff.phase === 'delivering';
                    ticketMesh.material.color.setHex(data.handoff.colorHex || 0xfb923c);
                }
                this.setBubble(data, data.handoff.phase === 'delivering' ? data.handoff.label : '');
            } else if (ticketMesh) {
                ticketMesh.visible = false;
            }

            // Follow queued corridor waypoint path.
            const nextNode = data.path && data.path.length > 0 ? data.path[0] : data.finalTarget || data.targetPos;
            const dx = nextNode.x - character.position.x;
            const dz = nextNode.z - character.position.z;
            const dist = Math.hypot(dx, dz);
            const walking = dist > 0.12 || (data.path && data.path.length > 1);
            data.isMoving = walking;

            if (this.reduceMotion) {
                if (data.handoff) {
                    const destWs = workstations?.get(data.handoff.toSlug);
                    if (destWs) destWs.userData.handoffFlashUntil = elapsedSeconds + 3.0;
                    data.handoff = null;
                    this.setBubble(data, '');
                    if (ticketMesh) ticketMesh.visible = false;
                }
                data.path = [];
                const ft = data.finalTarget || data.targetPos;
                character.position.set(ft.x, 0, ft.z);
                character.rotation.y = ft.yaw ?? data.targetYaw;
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                continue;
            }

            if (walking && dist > 0.12) {
                const speed = data.handoff ? 4.8 : (data.idleState ? 2.6 : 4.2);
                const step = Math.min(dist, dt * speed);
                character.position.x += (dx / dist) * step;
                character.position.z += (dz / dist) * step;

                const moveYaw = Math.atan2(dx, dz);
                character.rotation.y = lerpAngle(character.rotation.y, moveYaw, Math.min(1, dt * 10));

                const stride = Math.sin(elapsedSeconds * (data.handoff ? 12 : 9.5) + phaseOffset);
                bodyGroup.position.y = baseBodyY + Math.abs(stride) * 0.06;
                bodyGroup.rotation.z = stride * 0.035;
                leftArm.rotation.x = stride * 0.34;
                rightArm.rotation.x = data.handoff?.phase === 'delivering' ? -0.95 : -stride * 0.34;
                if (leftLeg) leftLeg.rotation.x = -stride * 0.44;
                if (rightLeg) rightLeg.rotation.x = stride * 0.44;
                beacon.position.y = 1.98 + Math.abs(stride) * 0.05;
                continue;
            }

            if (data.path && data.path.length > 0 && dist <= 0.12) {
                data.path.shift();
                if (data.path.length === 0) {
                    if (data.idleState?.kind === 'visit' && data.idleState.phase === 'going') {
                        data.idleState.phase = 'at_spot';
                        data.idleState.until = elapsedSeconds + AMENITY_SPOTS[data.idleState.key].duration;
                    } else if (data.idleState?.kind === 'visit' && data.idleState.phase === 'returning') {
                        data.idleState = null;
                        data.nextIdleAt = elapsedSeconds + 18 + (phaseOffset % 9);
                    } else if (data.handoff?.phase === 'delivering') {
                        const destWs = workstations?.get(data.handoff.toSlug);
                        if (destWs) destWs.userData.handoffFlashUntil = elapsedSeconds + 3.2;
                        data.handoff.phase = 'returning';
                        data.path = buildCorridorPath(character.position, data.homePos);
                        data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                        this.setBubble(data, '');
                    } else if (data.handoff?.phase === 'returning') {
                        data.handoff = null;
                    }
                }
                continue;
            }

            if (leftLeg) leftLeg.rotation.x = 0;
            if (rightLeg) rightLeg.rotation.x = 0;
            const desiredYaw = data.finalTarget?.yaw ?? data.targetYaw;
            character.rotation.y = lerpAngle(character.rotation.y, desiredYaw, Math.min(1, dt * 6));

            const t = elapsedSeconds + phaseOffset;

            if (activityLocation === 'design_board') {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.8) * 0.03;
                bodyGroup.rotation.z = Math.sin(t * 1.9) * 0.04;
                rightArm.rotation.x = -0.7 + Math.sin(t * 7.5) * 0.25;
                leftArm.rotation.x = -0.15;
                beacon.position.y = 1.95 + Math.sin(t * 3.2) * 0.05;
            } else if (activityLocation === 'server_room') {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 4.5) * 0.025;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = -0.45 + Math.sin(t * 5.0) * 0.14;
                rightArm.rotation.x = -0.45 + Math.cos(t * 5.0) * 0.14;
                beacon.position.y = 1.95 + Math.sin(t * 6.0) * 0.06;
            } else if (data.idleState?.kind === 'doze') {
                bodyGroup.position.y = baseBodyY - 0.06 + Math.sin(t * 1.1) * 0.015;
                bodyGroup.rotation.z = 0.09;
                leftArm.rotation.x = 0.15;
                rightArm.rotation.x = 0.15;
            } else if (status === 'WORKING') {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 5.2) * 0.025;
                bodyGroup.rotation.z = Math.sin(t * 2.6) * 0.02;
                leftArm.rotation.x = Math.sin(t * 6.0) * 0.09;
                rightArm.rotation.x = -Math.sin(t * 6.0) * 0.09;
                beacon.position.y = 1.95 + Math.sin(t * 3.5) * 0.04;
            } else if (status === 'THINKING' || status === 'REVIEWING') {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 2.1) * 0.028;
                bodyGroup.rotation.z = Math.sin(t * 1.4) * 0.045;
                beacon.position.y = 1.98 + Math.sin(t * 2.2) * 0.06;
            } else if (status === 'COMMUNICATING') {
                bodyGroup.position.y = baseBodyY + Math.abs(Math.sin(t * 4.0)) * 0.05;
                rightArm.rotation.x = -0.35 + Math.sin(t * 5.0) * 0.14;
                beacon.position.y = 2.0 + Math.abs(Math.sin(t * 4.0)) * 0.08;
            } else if (status === 'ERROR') {
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.z = Math.sin(t * 12.0) * 0.035;
                beacon.position.y = 2.0 + Math.sin(t * 8.0) * 0.06;
            } else {
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
            }
        }

        // Animate monitor scrolling code bars and handoff receiver flashes.
        if (workstations) {
            for (const ws of workstations.values()) {
                const { screenBars, screenMat, agent, handoffFlashUntil } = ws.userData;
                const flashing = Boolean(handoffFlashUntil && elapsedSeconds < handoffFlashUntil);
                const active = ['WORKING', 'THINKING', 'REVIEWING', 'COMMUNICATING'].includes(agent?.status);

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

                if (screenBars) {
                    for (let i = 0; i < screenBars.length; i++) {
                        const bar = screenBars[i];
                        bar.visible = active || flashing;
                        if (bar.visible && !this.reduceMotion) {
                            const scroll = ((elapsedSeconds * 0.35 + i * 0.25) % 1);
                            bar.position.y = 1.4 - scroll * 0.32;
                            bar.scale.x = 0.55 + Math.abs(Math.sin(elapsedSeconds * 2.5 + i * 1.4)) * 0.45;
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
    }
}
