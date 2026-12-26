import * as THREE from 'three';
import { CSS2DObject } from 'three/examples/jsm/renderers/CSS2DRenderer.js';
import { getRoomLayout } from './SpatialLayout.js';

function drawDesignBoardCanvas(canvas, sketch) {
    const ctx = canvas.getContext('2d');
    const w = canvas.width;
    const h = canvas.height;

    ctx.fillStyle = '#0B0C10';
    ctx.fillRect(0, 0, w, h);

    ctx.strokeStyle = '#363A48';
    ctx.lineWidth = 4;
    ctx.strokeRect(4, 4, w - 8, h - 8);

    if (!sketch || !sketch.canvas_data) {
        ctx.fillStyle = '#FB923C';
        ctx.font = 'bold 20px sans-serif';
        ctx.fillText('DESIGN BOARD', 26, 44);
        ctx.fillStyle = '#94A3B8';
        ctx.font = '14px sans-serif';
        ctx.fillText('Awaiting initial UI/UX sketch...', 26, 74);

        const cols = [26, 180, 334];
        for (const cx of cols) {
            ctx.fillStyle = '#181A22';
            ctx.strokeStyle = '#343846';
            ctx.lineWidth = 2;
            ctx.fillRect(cx, 102, 134, 128);
            ctx.strokeRect(cx, 102, 134, 128);
        }
        return;
    }

    const pal = sketch.canvas_data.palette || {};
    ctx.fillStyle = /^#[0-9a-fA-F]{6}$/.test(pal.bg || '') ? pal.bg : '#0B0C10';
    ctx.fillRect(0, 0, w, h);
    ctx.strokeStyle = '#363A48';
    ctx.lineWidth = 4;
    ctx.strokeRect(4, 4, w - 8, h - 8);

    const accColor = /^#[0-9a-fA-F]{6}$/.test(pal.accent || '') ? pal.accent : '#FB923C';
    const statusColor = sketch.status === 'approved' ? '#4ADE80' : (sketch.status === 'revision_requested' ? '#FBBF24' : accColor);
    ctx.fillStyle = statusColor;
    ctx.font = 'bold 16px sans-serif';
    ctx.fillText(`${sketch.title} v${sketch.version} [${String(sketch.status).toUpperCase()}]`.slice(0, 44), 18, 28);

    const blocks = sketch.canvas_data.blocks || [];
    const scaleX = (w - 28) / (sketch.canvas_data.canvas?.w || 640);
    const scaleY = (h - 46) / (sketch.canvas_data.canvas?.h || 360);
    const surfColor = /^#[0-9a-fA-F]{6}$/.test(pal.surface || '') ? pal.surface : '#161922';

    for (const b of blocks) {
        const bx = 14 + b.x * scaleX;
        const by = 40 + b.y * scaleY;
        const bw = b.w * scaleX;
        const bh = b.h * scaleY;
        ctx.fillStyle = b.tone === 'accent' ? '#271705' : surfColor;
        ctx.strokeStyle = b.tone === 'accent' ? accColor : '#475569';
        ctx.lineWidth = 2;
        ctx.fillRect(bx, by, bw, bh);
        ctx.strokeRect(bx, by, bw, bh);
    }
}

export function buildSharedFacility(facility) {
    const layout = getRoomLayout(facility.slug, facility.position);
    const group = new THREE.Group();
    group.name = `facility_${facility.slug}`;
    group.position.set(layout.x, 0, layout.z);

    const accent = new THREE.Color(facility.accent_hex || '#fb923c');
    const panelMat = new THREE.MeshStandardMaterial({ color: 0x2a3040, roughness: 0.72, metalness: 0.18 });
    const slateMat = new THREE.MeshStandardMaterial({ color: 0x161922, roughness: 0.5, metalness: 0.3 });
    const walnutMat = new THREE.MeshStandardMaterial({ color: 0x57453a, roughness: 0.56 });
    const accentMat = new THREE.MeshStandardMaterial({ color: accent, roughness: 0.42, metalness: 0.18 });
    const orangeMat = new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.4 });
    const glassMat = new THREE.MeshStandardMaterial({
        color: 0x94a3b8,
        transparent: true,
        opacity: 0.24,
        roughness: 0.12,
        metalness: 0.3,
    });

    const w = 5.4;
    const d = 4.6;
    const pad = new THREE.Mesh(
        new THREE.BoxGeometry(w, 0.1, d),
        new THREE.MeshStandardMaterial({ color: 0x222734, roughness: 0.86, metalness: 0.1 })
    );
    pad.position.y = 0.05;
    pad.receiveShadow = true;
    group.add(pad);

    let boardCanvas = null;
    let boardTexture = null;
    const rackStrips = [];
    let dataBeam = null;

    switch (facility.slug) {
        case 'meeting-room': {
            const table = new THREE.Mesh(new THREE.CylinderGeometry(1.45, 1.45, 0.12, 24), walnutMat);
            table.scale.set(1.25, 1, 0.78);
            table.position.set(0, 0.76, 0);
            table.castShadow = true;
            table.receiveShadow = true;
            group.add(table);

            const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.28, 0.72, 12), slateMat);
            leg.position.set(0, 0.36, 0);
            group.add(leg);

            for (const [cx, cz] of [[-1.6, -1.0], [0, -1.35], [1.6, -1.0], [-1.6, 1.0], [0, 1.35], [1.6, 1.0]]) {
                const chair = new THREE.Mesh(new THREE.BoxGeometry(0.48, 0.48, 0.48), panelMat);
                chair.position.set(cx, 0.28, cz);
                chair.castShadow = true;
                group.add(chair);
            }

            const glassBack = new THREE.Mesh(new THREE.BoxGeometry(w, 1.75, 0.08), glassMat);
            glassBack.position.set(0, 0.92, -d / 2);
            group.add(glassBack);
            break;
        }
        case 'server-room': {
            for (const rx of [-1.4, 0, 1.4]) {
                const rack = new THREE.Mesh(new THREE.BoxGeometry(0.92, 2.25, 1.0), slateMat);
                rack.position.set(rx, 1.18, -0.5);
                rack.castShadow = true;
                group.add(rack);

                const stripMat = new THREE.MeshStandardMaterial({
                    color: 0x4ade80,
                    emissive: 0x22c55e,
                    emissiveIntensity: 0.7,
                });
                const strip = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.08, 0.05), stripMat);
                strip.position.set(rx, 1.75, 0.02);
                group.add(strip);
                rackStrips.push(stripMat);
            }

            dataBeam = new THREE.Mesh(
                new THREE.CylinderGeometry(0.18, 0.48, 2.1, 14, 1, true),
                new THREE.MeshBasicMaterial({ color: 0x22d3ee, transparent: true, opacity: 0.28, side: THREE.DoubleSide })
            );
            dataBeam.position.set(0, 1.15, 0.5);
            dataBeam.visible = false;
            group.add(dataBeam);

            const enclosure = new THREE.Mesh(new THREE.BoxGeometry(w, 2.1, 0.08), glassMat);
            enclosure.position.set(0, 1.1, d / 2 - 0.15);
            group.add(enclosure);
            break;
        }
        case 'security-gate': {
            const leftPillar = new THREE.Mesh(new THREE.BoxGeometry(0.55, 2.35, 0.85), orangeMat);
            leftPillar.position.set(-1.65, 1.22, 0);
            leftPillar.castShadow = true;
            group.add(leftPillar);

            const rightPillar = new THREE.Mesh(new THREE.BoxGeometry(0.55, 2.35, 0.85), orangeMat);
            rightPillar.position.set(1.65, 1.22, 0);
            rightPillar.castShadow = true;
            group.add(rightPillar);

            const header = new THREE.Mesh(new THREE.BoxGeometry(3.9, 0.45, 0.9), slateMat);
            header.position.set(0, 2.45, 0);
            header.castShadow = true;
            group.add(header);

            const consoleDesk = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.95, 0.65), panelMat);
            consoleDesk.position.set(0, 0.52, -0.8);
            consoleDesk.castShadow = true;
            group.add(consoleDesk);
            break;
        }
        case 'central-command': {
            const arc = new THREE.Mesh(new THREE.CylinderGeometry(1.9, 1.9, 0.88, 24, 1, false, Math.PI * 0.15, Math.PI * 0.7), panelMat);
            arc.position.set(0, 0.5, 0.25);
            arc.castShadow = true;
            group.add(arc);

            const screenWall = new THREE.Mesh(new THREE.BoxGeometry(4.2, 1.8, 0.16), slateMat);
            screenWall.position.set(0, 1.3, -1.6);
            screenWall.castShadow = true;
            group.add(screenWall);

            const display = new THREE.Mesh(new THREE.PlaneGeometry(3.7, 1.3), new THREE.MeshBasicMaterial({ color: 0xfb923c }));
            display.position.set(0, 1.3, -1.5);
            group.add(display);
            break;
        }
        case 'design-board': {
            const frame = new THREE.Mesh(new THREE.BoxGeometry(4.2, 2.15, 0.16), slateMat);
            frame.position.set(0, 1.4, -1.1);
            frame.castShadow = true;
            group.add(frame);

            boardCanvas = document.createElement('canvas');
            boardCanvas.width = 512;
            boardCanvas.height = 260;
            drawDesignBoardCanvas(boardCanvas, null);
            boardTexture = new THREE.CanvasTexture(boardCanvas);
            boardTexture.colorSpace = THREE.SRGBColorSpace;

            const boardFace = new THREE.Mesh(
                new THREE.PlaneGeometry(3.88, 1.9),
                new THREE.MeshBasicMaterial({ map: boardTexture })
            );
            boardFace.position.set(0, 1.4, -1.0);
            group.add(boardFace);
            break;
        }
        case 'kanban-wall':
        case 'whiteboard': {
            const frame = new THREE.Mesh(new THREE.BoxGeometry(4.0, 2.0, 0.16), slateMat);
            frame.position.set(0, 1.35, -1.1);
            frame.castShadow = true;
            group.add(frame);

            const board = new THREE.Mesh(new THREE.BoxGeometry(3.72, 1.72, 0.06), panelMat);
            board.position.set(0, 1.35, -1.0);
            group.add(board);

            const cols = facility.slug === 'kanban-wall' ? 4 : 2;
            const stripColor = facility.slug === 'kanban-wall' ? 0x60a5fa : 0xf4f4f5;
            for (let i = 0; i < cols; i++) {
                const strip = new THREE.Mesh(
                    new THREE.BoxGeometry(3.1 / cols - 0.15, 0.95, 0.04),
                    new THREE.MeshStandardMaterial({ color: stripColor, roughness: 0.45, opacity: 0.85, transparent: true })
                );
                strip.position.set(-1.55 + (i + 0.5) * (3.1 / cols), 1.35, -0.94);
                group.add(strip);
            }
            break;
        }
        default: {
            for (const sx of [-1.5, 0, 1.5]) {
                const shelf = new THREE.Mesh(new THREE.BoxGeometry(0.95, 2.05, 0.65), walnutMat);
                shelf.position.set(sx, 1.07, -1.0);
                shelf.castShadow = true;
                group.add(shelf);
            }
            const podium = new THREE.Mesh(new THREE.BoxGeometry(1.15, 0.82, 0.72), accentMat);
            podium.position.set(0, 0.45, 0.85);
            podium.castShadow = true;
            group.add(podium);
            break;
        }
    }

    group.traverse((child) => {
        if (child.isMesh) {
            child.userData = { kind: 'facility', slug: facility.slug };
        }
    });

    const labelDiv = document.createElement('div');
    labelDiv.className = 'df-office-label df-office-label-facility';
    labelDiv.textContent = facility.label;

    const labelObj = new CSS2DObject(labelDiv);
    labelObj.position.set(0, 2.85, 0);
    group.add(labelObj);

    group.userData = {
        kind: 'facility',
        slug: facility.slug,
        labelObj,
        facility,
        boardCanvas,
        boardTexture,
        rackStrips,
        dataBeam,
    };

    return group;
}

export function updateDesignBoardSketch(group, sketch) {
    if (!group?.userData?.boardCanvas || !group?.userData?.boardTexture) return;
    drawDesignBoardCanvas(group.userData.boardCanvas, sketch);
    group.userData.boardTexture.needsUpdate = true;
}
