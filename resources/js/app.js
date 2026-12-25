import './bootstrap';

window.DevForgeOffice = {
    async mount(container, initialState, callbacks) {
        const { OfficeScene, isWebGLAvailable } = await import('./office/OfficeScene.js');
        if (!isWebGLAvailable()) {
            return { ok: false, reason: 'WebGL is unavailable in this browser.' };
        }
        try {
            const instance = new OfficeScene(container, initialState, callbacks);
            return { ok: true, instance };
        } catch (err) {
            return { ok: false, reason: err instanceof Error ? err.message : 'Unable to initialize 3D scene.' };
        }
    },
};
