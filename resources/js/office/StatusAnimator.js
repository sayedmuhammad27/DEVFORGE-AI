import { AMENITY_SPOTS, buildCorridorPath } from './Waypoints.js';

function lerpAngle(current, target, alpha) {
    let diff = ((target - current + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (diff < -Math.PI) diff += Math.PI * 2;
    return current + diff * alpha;
}

const AMENITY_KEYS = ['coffee', 'playstation', 'billiard', 'ping_pong', 'garden', 'water_cooler', 'bookshelf'];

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

    tick(characters, workstations, facilities, elapsedSeconds, deltaSeconds = 0.016, envGroup = null) {
        const dt = Math.min(Math.max(deltaSeconds, 0.004), 0.06);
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

            // Smooth doorway-first corridor waypoint navigation.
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
                    if (ticketMesh) ticketMesh.visible = false;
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
                // Gently ramp walking speed down right before turning a corner for fluid, weighty movement.
                const targetSpeed = data.handoff ? 5.6 : (data.idleState ? 3.2 : 4.8);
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
                bodyGroup.rotation.x = 0.06; // subtle forward walk lean
                bodyGroup.rotation.y = 0;
                bodyGroup.rotation.z = stride * 0.032;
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
                        data.idleState.until = elapsedSeconds + AMENITY_SPOTS[data.idleState.key].duration;
                    } else if (data.idleState?.kind === 'visit' && data.idleState.phase === 'returning') {
                        data.idleState = null;
                        data.nextIdleAt = elapsedSeconds + 18 + (phaseOffset % 9);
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

            // Smoothly settle legs and rotate toward desk/facility.
            if (leftLeg) leftLeg.rotation.x = lerpAngle(leftLeg.rotation.x, 0, dt * 8);
            if (rightLeg) rightLeg.rotation.x = lerpAngle(rightLeg.rotation.x, 0, dt * 8);
            const desiredYaw = data.finalTarget?.yaw ?? data.targetYaw;
            character.rotation.y = lerpAngle(character.rotation.y, desiredYaw, Math.min(1, dt * 6));

            const t = elapsedSeconds + phaseOffset;

            if (data.handoff?.phase === 'chatting') {
                this.setBubble(data, data.handoff.label);
                bodyGroup.position.y = baseBodyY + Math.abs(Math.sin(t * 4.5)) * 0.04;
                bodyGroup.rotation.x = 0.03;
                bodyGroup.rotation.y = Math.sin(t * 2.0) * 0.14;
                rightArm.rotation.x = -0.5 + Math.sin(t * 6.0) * 0.22;
                leftArm.rotation.x = -0.25 + Math.cos(t * 6.0) * 0.14;
                if (elapsedSeconds >= (data.handoff.chatUntil || 0)) {
                    data.handoff.phase = 'returning';
                    data.path = buildCorridorPath(character.position, data.homePos);
                    data.finalTarget = { x: data.homePos.x, z: data.homePos.z, yaw: data.homeYaw };
                    this.setBubble(data, '');
                }
            } else if (data.idleState?.kind === 'visit' && data.idleState.phase === 'at_spot' && data.idleState.key === 'playstation') {
                bodyGroup.position.y = baseBodyY - 0.08 + Math.sin(t * 3.2) * 0.02;
                bodyGroup.rotation.x = 0.14;
                bodyGroup.rotation.y = Math.sin(t * 2.2) * 0.08;
                leftArm.rotation.x = -0.78 + Math.sin(t * 9.0) * 0.08;
                rightArm.rotation.x = -0.78 + Math.cos(t * 9.0) * 0.08;
            } else if (data.idleState?.kind === 'visit' && data.idleState.phase === 'at_spot' && ['billiard', 'ping_pong'].includes(data.idleState.key)) {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.0) * 0.025;
                bodyGroup.rotation.x = 0.16;
                bodyGroup.rotation.y = Math.sin(t * 1.4) * 0.1;
                rightArm.rotation.x = -0.68 + Math.sin(t * 5.0) * 0.26;
                leftArm.rotation.x = -0.45;
            } else if (activityLocation === 'design_board') {
                // Active drawing sweep with stylus across the Design Board.
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.8) * 0.03;
                bodyGroup.rotation.x = 0.05;
                bodyGroup.rotation.y = Math.sin(t * 1.4) * 0.14;
                bodyGroup.rotation.z = Math.sin(t * 2.0) * 0.04;
                rightArm.rotation.x = -0.82 + Math.sin(t * 7.8) * 0.28;
                leftArm.rotation.x = -0.25;
                beacon.position.y = 1.95 + Math.sin(t * 3.2) * 0.05;
            } else if (activityLocation === 'server_room') {
                // Rapid alternating rack-console programming + cyan pulse.
                bodyGroup.position.y = baseBodyY + Math.sin(t * 4.5) * 0.025;
                bodyGroup.rotation.x = 0.09;
                bodyGroup.rotation.y = Math.sin(t * 1.8) * 0.08;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = -0.68 + Math.sin(t * 9.5) * 0.18;
                rightArm.rotation.x = -0.68 + Math.cos(t * 9.5) * 0.18;
                beacon.position.y = 1.95 + Math.sin(t * 6.0) * 0.06;
            } else if (data.idleState?.kind === 'doze') {
                bodyGroup.position.y = baseBodyY - 0.06 + Math.sin(t * 1.1) * 0.015;
                bodyGroup.rotation.x = 0.12;
                bodyGroup.rotation.y = 0;
                bodyGroup.rotation.z = 0.08;
                leftArm.rotation.x = 0.12;
                rightArm.rotation.x = 0.12;
            } else if (status === 'WORKING') {
                // Expressive typing posture: leaned forward, alternating rapid typing strokes, scanning dual monitors!
                bodyGroup.position.y = baseBodyY + Math.sin(t * 5.8) * 0.022;
                bodyGroup.rotation.x = 0.11 + Math.sin(t * 2.4) * 0.02;
                bodyGroup.rotation.y = Math.sin(t * 1.55) * 0.12;
                bodyGroup.rotation.z = Math.sin(t * 2.9) * 0.02;
                leftArm.rotation.x = -0.72 + Math.sin(t * 13.5) * 0.18;
                rightArm.rotation.x = -0.72 + Math.sin(t * 13.5 + Math.PI * 0.85) * 0.18;
                beacon.position.y = 1.96 + Math.sin(t * 4.2) * 0.045;
            } else if (status === 'THINKING') {
                // Focused tilt + raised arm checking chin + slow hover pulse.
                bodyGroup.position.y = baseBodyY + Math.sin(t * 2.0) * 0.032;
                bodyGroup.rotation.x = -0.02;
                bodyGroup.rotation.y = Math.sin(t * 0.9) * 0.1;
                bodyGroup.rotation.z = Math.sin(t * 1.4) * 0.055;
                rightArm.rotation.x = -0.88 + Math.sin(t * 1.8) * 0.06;
                leftArm.rotation.x = -0.22;
                beacon.position.y = 1.99 + Math.sin(t * 2.4) * 0.06;
            } else if (status === 'REVIEWING') {
                // Deliberate inspection lean + rhythmic stamp/probe arm movement.
                bodyGroup.position.y = baseBodyY + Math.sin(t * 3.0) * 0.024;
                bodyGroup.rotation.x = 0.08 + Math.sin(t * 2.2) * 0.04;
                bodyGroup.rotation.y = Math.sin(t * 1.8) * 0.14;
                bodyGroup.rotation.z = Math.sin(t * 1.6) * 0.035;
                rightArm.rotation.x = -0.62 + Math.sin(t * 4.2) * 0.22;
                leftArm.rotation.x = -0.35;
                beacon.position.y = 1.97 + Math.sin(t * 3.0) * 0.05;
            } else if (status === 'COMMUNICATING') {
                bodyGroup.position.y = baseBodyY + Math.abs(Math.sin(t * 4.2)) * 0.05;
                bodyGroup.rotation.x = 0;
                bodyGroup.rotation.y = Math.sin(t * 1.9) * 0.12;
                bodyGroup.rotation.z = 0;
                rightArm.rotation.x = -0.45 + Math.sin(t * 5.2) * 0.18;
                leftArm.rotation.x = -0.2 + Math.cos(t * 5.2) * 0.1;
                beacon.position.y = 2.0 + Math.abs(Math.sin(t * 4.0)) * 0.08;
            } else if (status === 'ERROR') {
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.x = 0;
                bodyGroup.rotation.y = 0;
                bodyGroup.rotation.z = Math.sin(t * 12.0) * 0.04;
                leftArm.rotation.x = -0.3;
                rightArm.rotation.x = -0.3;
                beacon.position.y = 2.0 + Math.sin(t * 8.0) * 0.06;
            } else {
                bodyGroup.position.y = baseBodyY + Math.sin(t * 1.3) * 0.012;
                bodyGroup.rotation.x = 0;
                bodyGroup.rotation.y = Math.sin(t * 0.5) * 0.04;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
            }
        }

        // Animate monitor scrolling code bars, keyboard typing pulse, and handoff receiver flashes.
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

        // Living world details: bouncing ping-pong ball, Zen pond ripple ring, and pulsing PlayStation TV!
        if (envGroup?.userData && !this.reduceMotion) {
            const { pingBall, pondRipple, tvScreenMat } = envGroup.userData;
            if (pingBall) {
                const rally = Math.sin(elapsedSeconds * 3.8);
                pingBall.position.x = 19.6 + rally * 1.15;
                pingBall.position.y = 0.95 + Math.abs(Math.cos(elapsedSeconds * 7.6)) * 0.36;
                pingBall.position.z = 28.6 + Math.sin(elapsedSeconds * 1.9) * 0.35;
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
