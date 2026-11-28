/**
 * Shortcode de l'organigramme en cours, copiable après le premier enregistrement.
 */

import { getChart } from './state.js';

export function initShortcode() {
    refreshShortcode();
}

export function refreshShortcode() {
    const host = document.querySelector('[data-org-shortcode]');
    const chart = getChart();
    if (!host || !chart) {
        return;
    }

    host.replaceChildren();
    const title = document.createElement('strong');
    title.textContent = 'Intégration';
    host.append(title);

    if (!chart.id) {
        const note = document.createElement('p');
        note.className = 'orga-hint';
        note.textContent = 'Enregistrez pour obtenir le shortcode. Le bloc Gutenberg « Organigramme » liste aussi les organigrammes publiés.';
        host.append(note);
        return;
    }

    const code = '[organigramme id="' + chart.id + '"]';
    const row = document.createElement('p');
    row.className = 'orga-shortcode';
    const snippet = document.createElement('code');
    snippet.textContent = code;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button button-small';
    button.textContent = 'Copier';
    button.addEventListener('click', () => copyText(code, button));
    row.append(snippet, button);

    const help = document.createElement('p');
    help.className = 'orga-hint';
    help.textContent = 'Collez ce shortcode dans une page, ou ajoutez le bloc Organigramme. Attribut print="1" pour le bouton Imprimer.';
    host.append(row, help);
}

async function copyText(text, button) {
    try {
        await navigator.clipboard.writeText(text);
        button.textContent = 'Copié';
    } catch (error) {
        button.textContent = codeFallback(text) ? 'Copié' : 'Sélectionnez le code';
    }
    window.setTimeout(() => {
        button.textContent = 'Copier';
    }, 1600);
}

function codeFallback(text) {
    const area = document.createElement('textarea');
    area.value = text;
    document.body.append(area);
    area.select();
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch (error) {
        ok = false;
    }
    area.remove();
    return ok;
}
