/**
 * Couleurs du bandeau : bleu nuit, bleu et or.
 */

import { getChart, touch } from './state.js';

const FIELDS = [
    ['navy', 'Bleu nuit'],
    ['blue', 'Bleu'],
    ['gold', 'Or'],
];

export function initAppearance() {
    const host = document.querySelector('[data-org-appearance]');
    const chart = getChart();
    if (!host || !chart) {
        return;
    }

    const head = document.createElement('header');
    head.className = 'orga-card__head';
    const title = document.createElement('h2');
    title.textContent = 'Couleurs';
    head.append(title);

    const row = document.createElement('div');
    row.className = 'orga-colors';
    FIELDS.forEach(([key, label]) => {
        const field = document.createElement('label');
        field.className = 'orga-color';
        const input = document.createElement('input');
        input.type = 'color';
        input.value = hex(chart.colors[key], key === 'gold' ? '#F5B400' : '#0C2461');
        input.addEventListener('input', () => {
            chart.colors[key] = input.value;
            touch();
        });
        const span = document.createElement('span');
        span.textContent = label;
        field.append(input, span);
        row.append(field);
    });

    const hint = document.createElement('p');
    hint.className = 'orga-hint';
    hint.textContent = 'Ces couleurs habillent l’en-tête, les pastilles du bureau et le bandeau de saison. Chaque groupe a sa propre couleur.';

    host.append(head, row, hint);
}

function hex(value, fallback) {
    const color = String(value || '').trim();
    return /^#[0-9a-fA-F]{6}$/.test(color) ? color : fallback;
}
