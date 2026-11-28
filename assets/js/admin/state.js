/**
 * État de l'organigramme en cours d'édition.
 * Les modules mutent le même objet, puis appellent touch() pour prévenir l'aperçu.
 */

let chart = null;
const listeners = new Set();

export function getChart() {
    return chart;
}

export function setChart(next) {
    chart = next;
    listeners.forEach((fn) => fn(chart));
}

export function touch() {
    listeners.forEach((fn) => fn(chart));
}

export function subscribe(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}
