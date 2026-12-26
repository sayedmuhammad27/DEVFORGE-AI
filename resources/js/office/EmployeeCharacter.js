import * as THREE from 'three';

const STATUS_META = {
    IDLE: { color: '#CBD5E1', hex: 0xcbd5e1, pattern: 'idle' },
    WORKING: { color: '#4ADE80', hex: 0x4ade80, pattern: 'working' },
    THINKING: { color: '#FBBF24', hex: 0xfbbf24, pattern: 'thinking' },
    COMMUNICATING: { color: '#60A5FA', hex: 0x60a5fa, pattern: 'communicating' },
    REVIEWING: { color: '#FB923C', hex: 0xfb923c, pattern: 'reviewing' },
    ERROR: { color: '#F87171', hex: 0xf87171, pattern: 'error' },
    OFFLINE: { color: '#94A3B8', hex: 0x64748b, pattern: 'offline' },
};

// Distinct silhouette, chassis palette, accessory, and hand prop per AI employee.
const ROBOT_PROFILES = {
    'customer-relations-manager': {
        shell: 0xf4f1ea, trim: 0x334155, primary: 0xf59e0b, secondary: 0x38bdf8,
        accessory: 'concierge_headset', prop: 'tablet_chat', btnA: 0xf59e0b, btnB: 0x38bdf8,
    },
    'ceo': {
        shell: 0x333947, trim: 0x181c24, primary: 0xeab308, secondary: 0xf8fafc,
        accessory: 'crown_rail', prop: 'briefcase', btnA: 0xeab308, btnB: 0x94a3b8,
    },
    'project-manager': {
        shell: 0x64748b, trim: 0x1e293b, primary: 0x14b8a6, secondary: 0xe2e8f0,
        accessory: 'radar_dish', prop: 'clipboard', btnA: 0x14b8a6, btnB: 0x38bdf8,
    },
    'business-analyst': {
        shell: 0xe5dfd3, trim: 0x57534e, primary: 0xd97706, secondary: 0x78350f,
        accessory: 'lens_frames', prop: 'notebook', btnA: 0xd97706, btnB: 0x3b82f6,
    },
    'system-architect': {
        shell: 0x3b82f6, trim: 0x1e3a8a, primary: 0x38bdf8, secondary: 0xf1f5f9,
        accessory: 'twin_fins', prop: 'blueprint_roll', btnA: 0x38bdf8, btnB: 0xf59e0b,
    },
    'ui-ux-designer': {
        shell: 0x7c6fa0, trim: 0x3b2f5c, primary: 0xf472b6, secondary: 0xfb923c,
        accessory: 'beret', prop: 'stylus_tablet', btnA: 0xf472b6, btnB: 0xfb923c,
    },
    'frontend-developer': {
        shell: 0xe6edf6, trim: 0x334155, primary: 0x06b6d4, secondary: 0x0284c7,
        accessory: 'headset', prop: 'ui_card', btnA: 0x06b6d4, btnB: 0xf97316,
    },
    'backend-developer': {
        shell: 0x525a66, trim: 0x262b33, primary: 0xf97316, secondary: 0xfbbf24,
        accessory: 'heatsink', prop: 'server_brick', btnA: 0xf97316, btnB: 0x2563eb,
    },
    'database-engineer': {
        shell: 0x4f46e5, trim: 0x1e1b4b, primary: 0x22d3ee, secondary: 0xa5b4fc,
        accessory: 'disk_stack', prop: 'db_core', btnA: 0x22d3ee, btnB: 0x818cf8,
    },
    'qa-engineer': {
        shell: 0x7d9685, trim: 0x28382d, primary: 0x22c55e, secondary: 0xfacc15,
        accessory: 'sensor_dome', prop: 'probe', btnA: 0x22c55e, btnB: 0xfacc15,
    },
    'security-engineer': {
        shell: 0x3f434e, trim: 0x181a20, primary: 0xef4444, secondary: 0xf97316,
        accessory: 'pauldrons', prop: 'shield', btnA: 0xef4444, btnB: 0x64748b,
    },
    'code-reviewer': {
        shell: 0xa8aeb8, trim: 0x44403c, primary: 0xb45309, secondary: 0xd97706,
        accessory: 'ponytail', prop: 'stamp', btnA: 0xb45309, btnB: 0xef4444,
    },
    'devops-engineer': {
        shell: 0x607060, trim: 0x273027, primary: 0xf59e0b, secondary: 0x84cc16,
        accessory: 'hard_hat', prop: 'container', btnA: 0xf59e0b, btnB: 0x84cc16,
    },
};

const FACE_PATTERNS = {
    reviewing: [
        '0011100000111000',
        '0111110001111100',
        '1111111011111110',
        '1111111011111110',
        '0111110001111100',
        '0000000110000000',
        '0000001001000000',
    ],
    working: [
        '0011100000111000',
        '0111110001111100',
        '0111110001111100',
        '0011100000111000',
        '0000000000000000',
        '0000111111110000',
        '0000000000000000',
    ],
    thinking: [
        '0011000000111100',
        '0111100001111110',
        '0111100001111110',
        '0011000000111100',
        '0000000000000000',
        '0000001111000000',
        '0000000000000000',
    ],
    communicating: [
        '0001100000110000',
        '0010010001001000',
        '0100001010000100',
        '0000000000000000',
        '0010000000001000',
        '0001111111110000',
        '0000000000000000',
    ],
    idle: [
        '0000000000000000',
        '0011100000111000',
        '0011100000111000',
        '0000000000000000',
        '0000011111000000',
        '0000000000000000',
        '0000000000000000',
    ],
    error: [
        '0100010001000100',
        '0010100000101000',
        '0001000000010000',
        '0010100000101000',
        '0100010001000100',
        '0000001110000000',
        '0000010001000000',
    ],
    offline: [
        '0000000000000000',
        '0000000000000000',
        '0111110001111100',
        '0000000000000000',
        '0000000000000000',
        '0000001110000000',
        '0000000000000000',
    ],
};

function drawDotMatrixFace(canvas, status) {
    const ctx = canvas.getContext('2d');
    const meta = STATUS_META[status] ?? STATUS_META.OFFLINE;
    const rows = FACE_PATTERNS[meta.pattern] ?? FACE_PATTERNS.idle;
    const w = canvas.width;
    const h = canvas.height;

    ctx.fillStyle = '#0B0C10';
    ctx.fillRect(0, 0, w, h);

    const cols = 16;
    const rowCount = 7;
    const cellW = w / cols;
    const cellH = h / rowCount;

    for (let r = 0; r < rowCount; r++) {
        for (let c = 0; c < cols; c++) {
            const on = rows[r]?.[c] === '1';
            const x = c * cellW + cellW * 0.16;
            const y = r * cellH + cellH * 0.18;
            const pw = cellW * 0.68;
            const ph = cellH * 0.64;

            if (on) {
                ctx.shadowColor = meta.color;
                ctx.shadowBlur = status === 'OFFLINE' ? 4 : 12;
                ctx.fillStyle = status === 'OFFLINE' ? '#94A3B8' : '#FFF7ED';
                ctx.fillRect(x, y, pw, ph);
                ctx.fillStyle = status === 'OFFLINE' ? '#64748B' : meta.color;
                ctx.globalAlpha = status === 'OFFLINE' ? 0.55 : 0.7;
                ctx.fillRect(x - 1, y - 1, pw + 2, ph + 2);
                ctx.globalAlpha = 1;
                ctx.shadowBlur = 0;
            } else {
                ctx.fillStyle = 'rgba(255, 255, 255, 0.04)';
                ctx.fillRect(x, y, pw, ph);
            }
        }
    }
}

function addAccessory(bodyGroup, profile, jointMat, primaryMat, secondaryMat) {
    switch (profile.accessory) {
        case 'concierge_headset': {
            const band = new THREE.Mesh(new THREE.TorusGeometry(0.61, 0.04, 8, 22, Math.PI), primaryMat);
            band.position.set(0, 0.14, 0);
            bodyGroup.add(band);
            const earL = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.14, 0.11, 12), primaryMat);
            earL.rotation.z = Math.PI / 2;
            earL.position.set(-0.61, 0.1, 0.02);
            bodyGroup.add(earL);
            const micBoom = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.035, 0.035), jointMat);
            micBoom.position.set(-0.46, 0.02, 0.34);
            micBoom.rotation.y = 0.6;
            bodyGroup.add(micBoom);
            const micTip = new THREE.Mesh(new THREE.SphereGeometry(0.055, 8, 8), secondaryMat);
            micTip.position.set(-0.32, 0.02, 0.44);
            bodyGroup.add(micTip);
            const badge = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.14, 0.05), secondaryMat);
            badge.position.set(0.28, -0.18, 0.44);
            bodyGroup.add(badge);
            break;
        }
        case 'crown_rail': {
            const bar = new THREE.Mesh(new THREE.BoxGeometry(0.96, 0.12, 0.18), primaryMat);
            bar.position.set(0, 0.62, -0.05);
            bodyGroup.add(bar);
            for (const x of [-0.34, 0, 0.34]) {
                const prong = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.14, 0.14), primaryMat);
                prong.position.set(x, 0.72, -0.05);
                bodyGroup.add(prong);
            }
            const tie = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.3, 0.06), primaryMat);
            tie.position.set(0.08, -0.26, 0.45);
            bodyGroup.add(tie);
            break;
        }
        case 'radar_dish': {
            const mast = new THREE.Mesh(new THREE.CylinderGeometry(0.035, 0.04, 0.36, 8), jointMat);
            mast.position.set(0.32, 0.72, -0.15);
            bodyGroup.add(mast);
            const dish = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.04, 0.1, 12), primaryMat);
            dish.rotation.x = 0.7;
            dish.position.set(0.32, 0.9, -0.08);
            bodyGroup.add(dish);
            break;
        }
        case 'lens_frames': {
            for (const lx of [-0.2, 0.2]) {
                const ring = new THREE.Mesh(new THREE.TorusGeometry(0.16, 0.03, 8, 18), primaryMat);
                ring.position.set(lx, 0.12, 0.475);
                bodyGroup.add(ring);
            }
            const bridge = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.03, 0.03), primaryMat);
            bridge.position.set(0, 0.14, 0.475);
            bodyGroup.add(bridge);
            break;
        }
        case 'twin_fins': {
            for (const fx of [-0.36, 0.36]) {
                const fin = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.34, 0.56), primaryMat);
                fin.position.set(fx, 0.7, -0.06);
                bodyGroup.add(fin);
            }
            break;
        }
        case 'beret': {
            const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.46, 0.36, 0.16, 18), primaryMat);
            cap.position.set(-0.08, 0.62, 0.02);
            cap.rotation.z = 0.18;
            cap.castShadow = true;
            bodyGroup.add(cap);
            const stem = new THREE.Mesh(new THREE.SphereGeometry(0.06, 8, 8), secondaryMat);
            stem.position.set(-0.1, 0.74, 0.02);
            bodyGroup.add(stem);
            break;
        }
        case 'headset': {
            const band = new THREE.Mesh(new THREE.TorusGeometry(0.62, 0.045, 8, 24, Math.PI), primaryMat);
            band.position.set(0, 0.14, 0);
            bodyGroup.add(band);
            for (const ex of [-0.62, 0.62]) {
                const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.15, 0.15, 0.12, 14), primaryMat);
                cup.rotation.z = Math.PI / 2;
                cup.position.set(ex, 0.12, 0.02);
                bodyGroup.add(cup);
            }
            break;
        }
        case 'heatsink': {
            for (let i = -2; i <= 2; i++) {
                const vane = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.24, 0.58), i % 2 === 0 ? primaryMat : jointMat);
                vane.position.set(i * 0.19, 0.66, -0.08);
                bodyGroup.add(vane);
            }
            break;
        }
        case 'disk_stack': {
            for (let i = 0; i < 3; i++) {
                const platter = new THREE.Mesh(new THREE.CylinderGeometry(0.32, 0.32, 0.08, 16), i === 1 ? primaryMat : secondaryMat);
                platter.position.set(0, 0.6 + i * 0.11, -0.05);
                bodyGroup.add(platter);
            }
            break;
        }
        case 'sensor_dome': {
            const dome = new THREE.Mesh(new THREE.SphereGeometry(0.24, 14, 10, 0, Math.PI * 2, 0, Math.PI / 2), primaryMat);
            dome.position.set(0, 0.56, 0);
            bodyGroup.add(dome);
            const band = new THREE.Mesh(new THREE.BoxGeometry(0.72, 0.08, 0.04), secondaryMat);
            band.position.set(0, -0.42, 0.44);
            bodyGroup.add(band);
            break;
        }
        case 'pauldrons': {
            for (const sx of [-0.66, 0.66]) {
                const pad = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.36, 0.58), primaryMat);
                pad.position.set(sx, 0.28, 0);
                pad.castShadow = true;
                bodyGroup.add(pad);
            }
            const crest = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.22, 0.12), primaryMat);
            crest.position.set(0, 0.65, 0.2);
            bodyGroup.add(crest);
            break;
        }
        case 'ponytail': {
            // Braided bronze cable ponytail arching from the rear chassis (nod to DietrichGebert/ponytail).
            const clip = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.14, 12), secondaryMat);
            clip.rotation.x = Math.PI / 2;
            clip.position.set(0, 0.42, -0.46);
            bodyGroup.add(clip);
            for (let i = 0; i < 4; i++) {
                const seg = new THREE.Mesh(new THREE.SphereGeometry(0.11 - i * 0.015, 10, 10), i % 2 === 0 ? primaryMat : secondaryMat);
                seg.position.set(0, 0.38 - i * 0.18, -0.6 - i * 0.09);
                seg.castShadow = true;
                bodyGroup.add(seg);
            }
            const monocle = new THREE.Mesh(new THREE.TorusGeometry(0.14, 0.025, 8, 16), primaryMat);
            monocle.position.set(0.2, 0.12, 0.48);
            bodyGroup.add(monocle);
            break;
        }
        case 'hard_hat': {
            const dome = new THREE.Mesh(new THREE.SphereGeometry(0.42, 16, 10, 0, Math.PI * 2, 0, Math.PI / 2), primaryMat);
            dome.scale.set(1.18, 0.68, 0.96);
            dome.position.set(0, 0.54, 0.02);
            dome.castShadow = true;
            bodyGroup.add(dome);
            const brim = new THREE.Mesh(new THREE.BoxGeometry(1.06, 0.06, 0.34), primaryMat);
            brim.position.set(0, 0.55, 0.36);
            bodyGroup.add(brim);
            break;
        }
    }
}

function addProp(rightArm, profile, jointMat, primaryMat, secondaryMat) {
    switch (profile.prop) {
        case 'tablet_chat': {
            const pad = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.32, 0.04), jointMat);
            pad.position.set(0.14, -0.22, 0.4);
            pad.rotation.x = -0.35;
            rightArm.add(pad);
            const chatBubble = new THREE.Mesh(new THREE.PlaneGeometry(0.2, 0.22), new THREE.MeshBasicMaterial({ color: 0x38bdf8 }));
            chatBubble.position.set(0.14, -0.21, 0.425);
            chatBubble.rotation.x = -0.35;
            rightArm.add(chatBubble);
            break;
        }
        case 'briefcase': {
            const caseMesh = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.22, 0.09), primaryMat);
            caseMesh.position.set(0.16, -0.34, 0.38);
            rightArm.add(caseMesh);
            break;
        }
        case 'clipboard':
        case 'notebook': {
            const board = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.32, 0.05), secondaryMat);
            board.position.set(0.14, -0.22, 0.4);
            board.rotation.y = -0.3;
            rightArm.add(board);
            const clip = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.05, 0.06), primaryMat);
            clip.position.set(0.14, -0.06, 0.4);
            rightArm.add(clip);
            break;
        }
        case 'blueprint_roll': {
            const roll = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 0.44, 10), primaryMat);
            roll.rotation.z = 0.5;
            roll.position.set(0.18, -0.22, 0.38);
            rightArm.add(roll);
            break;
        }
        case 'stylus_tablet': {
            const tablet = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.22, 0.04), jointMat);
            tablet.position.set(0.14, -0.24, 0.4);
            tablet.rotation.x = -0.45;
            rightArm.add(tablet);
            const screen = new THREE.Mesh(new THREE.PlaneGeometry(0.22, 0.16), new THREE.MeshBasicMaterial({ color: 0xf472b6 }));
            screen.position.set(0.14, -0.22, 0.425);
            screen.rotation.x = -0.45;
            rightArm.add(screen);
            break;
        }
        case 'ui_card': {
            const card = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.18, 0.04), primaryMat);
            card.position.set(0.14, -0.22, 0.4);
            rightArm.add(card);
            break;
        }
        case 'server_brick':
        case 'container': {
            const brick = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.18, 0.18), primaryMat);
            brick.position.set(0.14, -0.26, 0.42);
            rightArm.add(brick);
            break;
        }
        case 'db_core': {
            const core = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.28, 12), primaryMat);
            core.position.set(0.14, -0.24, 0.4);
            rightArm.add(core);
            break;
        }
        case 'probe': {
            const wand = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.36, 8), jointMat);
            wand.position.set(0.14, -0.2, 0.4);
            rightArm.add(wand);
            const tip = new THREE.Mesh(new THREE.SphereGeometry(0.08, 10, 10), primaryMat);
            tip.position.set(0.14, -0.02, 0.4);
            rightArm.add(tip);
            break;
        }
        case 'shield': {
            const shield = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.16, 0.06, 6), primaryMat);
            shield.rotation.x = Math.PI / 2;
            shield.position.set(0.18, -0.2, 0.44);
            rightArm.add(shield);
            break;
        }
        default: {
            const stamp = new THREE.Mesh(new THREE.BoxGeometry(0.22, 0.15, 0.06), primaryMat);
            stamp.position.set(0.14, -0.24, 0.38);
            rightArm.add(stamp);
            break;
        }
    }
}

export function createEmployeeCharacter(agent) {
    const root = new THREE.Group();
    root.name = `robot_${agent.slug}`;

    const profile = ROBOT_PROFILES[agent.slug] ?? {
        shell: 0xd5d9e0, trim: 0x8e95a3, primary: 0xf97316, secondary: 0x2563eb,
        accessory: 'crown_rail', prop: 'stamp', btnA: 0xf97316, btnB: 0x2563eb,
    };

    const shellMat = new THREE.MeshStandardMaterial({ color: profile.shell, roughness: 0.42, metalness: 0.14 });
    const trimMat = new THREE.MeshStandardMaterial({ color: profile.trim, roughness: 0.5, metalness: 0.24 });
    const jointMat = new THREE.MeshStandardMaterial({ color: 0x262a34, roughness: 0.55, metalness: 0.35 });
    const primaryMat = new THREE.MeshStandardMaterial({ color: profile.primary, roughness: 0.38, metalness: 0.18 });
    const secondaryMat = new THREE.MeshStandardMaterial({ color: profile.secondary, roughness: 0.42, metalness: 0.16 });
    const btnAMat = new THREE.MeshStandardMaterial({ color: profile.btnA, roughness: 0.36 });
    const btnBMat = new THREE.MeshStandardMaterial({ color: profile.btnB, roughness: 0.36 });
    const shoeMat = new THREE.MeshStandardMaterial({ color: 0x9ca3af, roughness: 0.58, metalness: 0.1 });
    const soleMat = new THREE.MeshStandardMaterial({ color: 0x4b5563, roughness: 0.78 });

    const legs = [];
    for (const sx of [-0.26, 0.26]) {
        const legGroup = new THREE.Group();
        legGroup.position.set(sx, 0.42, 0);

        const sneaker = new THREE.Group();
        sneaker.position.set(0, -0.42, 0);
        const sole = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.08, 0.56), soleMat);
        sole.position.set(0, 0.04, 0.06);
        sole.castShadow = true;
        sneaker.add(sole);

        const upper = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.2, 0.48), shoeMat);
        upper.position.set(0, 0.17, 0.04);
        upper.castShadow = true;
        sneaker.add(upper);

        const toe = new THREE.Mesh(new THREE.SphereGeometry(0.16, 12, 10), shoeMat);
        toe.scale.set(1, 0.62, 0.9);
        toe.position.set(0, 0.17, 0.26);
        sneaker.add(toe);

        const laceStripe = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.04, 0.14), primaryMat);
        laceStripe.position.set(0, 0.27, 0.12);
        sneaker.add(laceStripe);

        const ankle = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 0.26, 10), jointMat);
        ankle.position.set(0, 0.36, 0);
        sneaker.add(ankle);

        legGroup.add(sneaker);
        root.add(legGroup);
        legs.push(legGroup);
    }

    const bodyGroup = new THREE.Group();
    bodyGroup.position.set(0, 0.98, 0);

    const chassis = new THREE.Mesh(new THREE.BoxGeometry(1.12, 1.0, 0.86), shellMat);
    chassis.castShadow = true;
    chassis.receiveShadow = true;
    bodyGroup.add(chassis);

    const topCap = new THREE.Mesh(new THREE.BoxGeometry(1.14, 0.1, 0.88), trimMat);
    topCap.position.set(0, 0.52, -0.01);
    topCap.castShadow = true;
    bodyGroup.add(topCap);

    const deptStripe = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.62, 0.58), primaryMat);
    deptStripe.position.set(0.57, 0.05, 0);
    bodyGroup.add(deptStripe);

    const sideSticker = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.34, 0.44), secondaryMat);
    sideSticker.position.set(-0.57, 0.16, -0.05);
    bodyGroup.add(sideSticker);

    addAccessory(bodyGroup, profile, jointMat, primaryMat, secondaryMat);

    const bezel = new THREE.Mesh(new THREE.BoxGeometry(0.96, 0.46, 0.08), jointMat);
    bezel.position.set(0, 0.12, 0.41);
    bodyGroup.add(bezel);

    const faceCanvas = document.createElement('canvas');
    faceCanvas.width = 256;
    faceCanvas.height = 112;
    drawDotMatrixFace(faceCanvas, agent.status);

    const faceTexture = new THREE.CanvasTexture(faceCanvas);
    faceTexture.colorSpace = THREE.SRGBColorSpace;
    const faceMat = new THREE.MeshBasicMaterial({ map: faceTexture });
    const visorScreen = new THREE.Mesh(new THREE.PlaneGeometry(0.86, 0.38), faceMat);
    visorScreen.position.set(0, 0.12, 0.455);
    bodyGroup.add(visorScreen);

    const btnX = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.12, 0.08, 16), btnAMat);
    btnX.rotation.x = Math.PI / 2;
    btnX.position.set(-0.3, -0.24, 0.44);
    bodyGroup.add(btnX);

    const btnY = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.12, 0.08, 16), btnBMat);
    btnY.rotation.x = Math.PI / 2;
    btnY.position.set(-0.08, -0.34, 0.44);
    bodyGroup.add(btnY);

    const cardSlot = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.28, 0.06), jointMat);
    cardSlot.position.set(0.32, -0.28, 0.43);
    bodyGroup.add(cardSlot);

    const leftArm = new THREE.Group();
    const lShoulder = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.22, 12), jointMat);
    lShoulder.rotation.z = Math.PI / 2;
    leftArm.add(lShoulder);
    const lForearm = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.42, 0.2), shellMat);
    lForearm.position.set(-0.14, -0.18, 0.14);
    lForearm.rotation.x = -0.65;
    lForearm.castShadow = true;
    leftArm.add(lForearm);
    const lHand = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.12, 0.14), jointMat);
    lHand.position.set(-0.14, -0.32, 0.34);
    leftArm.add(lHand);
    leftArm.position.set(-0.62, -0.05, 0.06);
    bodyGroup.add(leftArm);

    const rightArm = new THREE.Group();
    const rShoulder = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 0.22, 12), jointMat);
    rShoulder.rotation.z = Math.PI / 2;
    rightArm.add(rShoulder);
    const rForearm = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.42, 0.2), shellMat);
    rForearm.position.set(0.14, -0.18, 0.14);
    rForearm.rotation.x = -0.75;
    rForearm.castShadow = true;
    rightArm.add(rForearm);
    addProp(rightArm, profile, jointMat, primaryMat, secondaryMat);
    rightArm.position.set(0.62, -0.05, 0.06);
    bodyGroup.add(rightArm);

    root.add(bodyGroup);

    const meta = STATUS_META[agent.status] ?? STATUS_META.OFFLINE;
    const statusRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.58, 0.035, 8, 28),
        new THREE.MeshBasicMaterial({ color: meta.hex })
    );
    statusRing.rotation.x = Math.PI / 2;
    statusRing.position.set(0, 0.08, 0.05);
    root.add(statusRing);

    const beacon = new THREE.Mesh(
        new THREE.SphereGeometry(0.09, 12, 12),
        new THREE.MeshStandardMaterial({
            color: meta.hex,
            emissive: meta.hex,
            emissiveIntensity: agent.status === 'OFFLINE' ? 0 : 0.75,
            roughness: 0.3,
        })
    );
    beacon.position.set(0, 1.95, -0.2);
    beacon.visible = agent.status !== 'IDLE' && agent.status !== 'OFFLINE';
    root.add(beacon);

    root.userData = {
        bodyGroup,
        shellMat,
        shellBaseColor: new THREE.Color(profile.shell),
        leftArm,
        rightArm,
        leftLeg: legs[0],
        rightLeg: legs[1],
        statusRing,
        beacon,
        faceCanvas,
        faceTexture,
        status: agent.status,
        baseBodyY: 0.98,
        phaseOffset: (agent.id || 1) * 0.9,
        activityLocation: agent.activity_location || 'desk',
        homePos: new THREE.Vector3(),
        homeYaw: 0,
        targetPos: new THREE.Vector3(),
        targetYaw: 0,
        isMoving: false,
    };

    applyCharacterStatus(root, agent.status);
    return root;
}

export function applyCharacterStatus(root, status) {
    const meta = STATUS_META[status] ?? STATUS_META.OFFLINE;
    const { shellMat, shellBaseColor, statusRing, beacon, faceCanvas, faceTexture } = root.userData;

    root.userData.status = status;
    statusRing.material.color.setHex(meta.hex);
    beacon.material.color.setHex(meta.hex);
    beacon.material.emissive.setHex(meta.hex);

    const isOffline = status === 'OFFLINE';
    if (shellBaseColor) {
        shellMat.color.copy(shellBaseColor);
        if (isOffline) {
            shellMat.color.lerp(new THREE.Color(0x525866), 0.38);
        }
    }
    beacon.material.emissiveIntensity = isOffline ? 0 : 0.85;
    beacon.visible = status === 'WORKING' || status === 'THINKING' || status === 'COMMUNICATING' || status === 'REVIEWING' || status === 'ERROR';

    if (faceCanvas && faceTexture) {
        drawDotMatrixFace(faceCanvas, status);
        faceTexture.needsUpdate = true;
    }
}
