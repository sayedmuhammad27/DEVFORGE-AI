function lerpAngle(current, target, alpha) {
    let diff = ((target - current + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (diff < -Math.PI) diff += Math.PI * 2;
    return current + diff * alpha;
}

export class StatusAnimator {
    constructor(reduceMotion = false) {
        this.reduceMotion = reduceMotion;
    }

    tick(characters, facilities, elapsedSeconds, deltaSeconds = 0.016) {
        const dt = Math.min(Math.max(deltaSeconds, 0.004), 0.1);
        let serverBusy = false;

        for (const character of characters.values()) {
            const data = character.userData;
            const { bodyGroup, leftArm, rightArm, leftLeg, rightLeg, beacon, status, baseBodyY, phaseOffset, targetPos, targetYaw, activityLocation } = data;
            if (!bodyGroup) continue;

            if (activityLocation === 'server_room') {
                serverBusy = true;
            }

            const dx = targetPos.x - character.position.x;
            const dz = targetPos.z - character.position.z;
            const dist = Math.hypot(dx, dz);
            const walking = dist > 0.08;
            data.isMoving = walking;

            if (this.reduceMotion) {
                character.position.copy(targetPos);
                character.rotation.y = targetYaw;
                bodyGroup.position.y = baseBodyY;
                bodyGroup.rotation.z = 0;
                leftArm.rotation.x = 0;
                rightArm.rotation.x = 0;
                if (leftLeg) leftLeg.rotation.x = 0;
                if (rightLeg) rightLeg.rotation.x = 0;
                continue;
            }

            if (walking) {
                const step = Math.min(dist, dt * 4.2);
                character.position.x += (dx / dist) * step;
                character.position.z += (dz / dist) * step;

                const moveYaw = Math.atan2(dx, dz);
                character.rotation.y = lerpAngle(character.rotation.y, moveYaw, Math.min(1, dt * 9));

                const stride = Math.sin(elapsedSeconds * 11 + phaseOffset);
                bodyGroup.position.y = baseBodyY + Math.abs(stride) * 0.065;
                bodyGroup.rotation.z = stride * 0.04;
                leftArm.rotation.x = stride * 0.35;
                rightArm.rotation.x = -stride * 0.35;
                if (leftLeg) leftLeg.rotation.x = -stride * 0.45;
                if (rightLeg) rightLeg.rotation.x = stride * 0.45;
                beacon.position.y = 1.98 + Math.abs(stride) * 0.06;
                continue;
            }

            if (leftLeg) leftLeg.rotation.x = 0;
            if (rightLeg) rightLeg.rotation.x = 0;
            character.rotation.y = lerpAngle(character.rotation.y, targetYaw, Math.min(1, dt * 6));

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
