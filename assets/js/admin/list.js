/**
 * Actions de la liste : exemple, copie du shortcode, duplication, corbeille.
 */

import { createExample, deleteChart, duplicateChart } from '../api/charts-api.js';

const config = window.OrganigrammeAdmin || {};
const statusEl = document.querySelector('[data-org-status]');

document.addEventListener('click', (event) => {
    const example = event.target.closest('[data-org-example]');
    const copy = event.target.closest('[data-org-copy]');
    const duplicate = event.target.closest('[data-org-duplicate]');
    const remove = event.target.closest('[data-org-delete]');

    if (example) {
        event.preventDefault();
        insertExample(example);
    } else if (copy) {
        event.preventDefault();
        copyShortcode(copy);
    } else if (duplicate) {
        event.preventDefault();
        duplicateOne(duplicate);
    } else if (remove) {
        event.preventDefault();
        trashOne(remove);
    }
});

async function insertExample(button) {
    button.disabled = true;
    setStatus('Création de l’exemple…');
    try {
        const chart = await createExample();
        window.location = (config.editorUrl || '') + chart.id;
    } catch (error) {
        button.disabled = false;
        setStatus(error.message || 'Impossible de créer l’exemple');
    }
}

async function duplicateOne(button) {
    button.disabled = true;
    setStatus('Duplication…');
    try {
        await duplicateChart(button.dataset.orgDuplicate);
        window.location.reload();
    } catch (error) {
        button.disabled = false;
        setStatus(error.message || 'Duplication impossible');
    }
}

async function trashOne(button) {
    if (!window.confirm('Mettre cet organigramme à la corbeille ?')) {
        return;
    }
    button.disabled = true;
    try {
        await deleteChart(button.dataset.orgDelete);
        window.location.reload();
    } catch (error) {
        button.disabled = false;
        setStatus(error.message || 'Suppression impossible');
    }
}

async function copyShortcode(button) {
    const text = button.dataset.orgCopy || '';
    const previous = button.textContent;
    try {
        await navigator.clipboard.writeText(text);
        button.textContent = 'Copié';
    } catch (error) {
        button.textContent = 'À copier à la main';
    }
    window.setTimeout(() => {
        button.textContent = previous;
    }, 1600);
}

function setStatus(message) {
    if (statusEl) {
        statusEl.textContent = message;
    }
}
