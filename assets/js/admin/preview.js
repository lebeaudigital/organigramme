/**
 * Aperçu live : le HTML vient de l'API, le CSS est celui du site.
 * Le poster est dessiné en 1280 px puis réduit pour tenir dans la colonne.
 */

import { getChart, subscribe } from './state.js';
import { toPayload } from './factory.js';
import { fetchPreview } from '../api/preview-api.js';

const STAGE_WIDTH = 1280;

export function initPreview() {
    const viewport = document.querySelector('[data-org-preview-viewport]');
    const stage = document.querySelector('[data-org-preview]');
    const state = document.querySelector('[data-org-preview-state]');
    if (!viewport || !stage) {
        return;
    }

    let timer = 0;
    let token = 0;

    subscribe(() => {
        window.clearTimeout(timer);
        timer = window.setTimeout(refresh, 280);
    });

    window.addEventListener('resize', fit);
    refresh();

    async function refresh() {
        const current = ++token;
        if (state) {
            state.textContent = 'Mise à jour…';
        }
        try {
            const data = await fetchPreview(toPayload(getChart()));
            if (current !== token) {
                return;
            }
            stage.innerHTML = (data && data.html) || '';
            stage.querySelectorAll('img').forEach((img) => {
                img.addEventListener('load', fit);
            });
            fit();
            if (state) {
                state.textContent = '';
            }
        } catch (error) {
            if (current !== token) {
                return;
            }
            if (state) {
                state.textContent = error.message || 'Aperçu indisponible';
            }
        }
    }

    function fit() {
        const width = viewport.clientWidth || STAGE_WIDTH;
        const scale = Math.min(1, width / STAGE_WIDTH);
        stage.style.width = STAGE_WIDTH + 'px';
        stage.style.transform = 'scale(' + scale + ')';
        const height = stage.offsetHeight * scale;
        viewport.style.height = Math.max(220, Math.ceil(height)) + 'px';
    }
}
