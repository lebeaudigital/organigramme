/**
 * Écran d'édition : relie l'en-tête, les sections, les couleurs, l'aperçu et l'enregistrement.
 */

import { createChart, updateChart } from '../api/charts-api.js';
import { initAppearance } from './appearance.js';
import { hydrateChart, toPayload } from './factory.js';
import { initHeader } from './header-form.js';
import { initPreview } from './preview.js';
import { initSections } from './sections.js';
import { refreshShortcode } from './shortcode.js';
import { getChart, setChart, subscribe } from './state.js';

const titleInput = document.querySelector('[data-org-title]');
const statusInput = document.querySelector('[data-org-status]');
const saveButton = document.querySelector('[data-org-save]');
const statusMsg = document.querySelector('[data-org-status-msg]');

const source = (window.OrganigrammeAdmin && window.OrganigrammeAdmin.chart) || {};
setChart(hydrateChart(source));

if (titleInput) {
    titleInput.value = getChart().title || '';
}
if (statusInput) {
    statusInput.value = getChart().status === 'draft' ? 'draft' : 'publish';
}

initHeader();
initSections();
initAppearance();
initPreview();
refreshShortcode();

let dirty = false;
subscribe(() => {
    dirty = true;
    setMessage('Modifications non enregistrées', '');
});

if (saveButton) {
    saveButton.addEventListener('click', () => {
        save();
    });
}

document.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        save();
    }
});

window.addEventListener('beforeunload', (event) => {
    if (!dirty) {
        return;
    }
    event.preventDefault();
    event.returnValue = '';
});

async function save() {
    const chart = getChart();
    chart.title = titleInput ? titleInput.value.trim() : (chart.title || '');
    chart.status = statusInput ? statusInput.value : 'publish';
    if (!chart.title) {
        chart.title = (chart.headline || '').trim() || 'Organigramme';
        if (titleInput) {
            titleInput.value = chart.title;
        }
    }

    if (saveButton) {
        saveButton.disabled = true;
    }
    setMessage('Enregistrement…', '');

    try {
        const payload = toPayload(chart);
        const saved = chart.id ? await updateChart(chart.id, payload) : await createChart(payload);
        chart.id = saved.id;
        chart.status = saved.status || chart.status;
        dirty = false;
        const url = new URL(window.location.href);
        url.searchParams.set('action', 'edit');
        url.searchParams.set('chart', String(saved.id));
        window.history.replaceState({}, '', url.toString());
        refreshShortcode();
        setMessage('Enregistré', 'is-ok');
    } catch (error) {
        setMessage(error.message || 'Enregistrement impossible', 'is-error');
    } finally {
        if (saveButton) {
            saveButton.disabled = false;
        }
    }
}

function setMessage(text, className) {
    if (!statusMsg) {
        return;
    }
    statusMsg.textContent = text;
    statusMsg.className = 'orga-status' + (className ? ' ' + className : '');
}
