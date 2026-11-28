/**
 * Appels REST des organigrammes.
 *
 *   GET    organigramme/v1/charts
 *   POST   organigramme/v1/charts
 *   POST   organigramme/v1/charts/example
 *   GET    organigramme/v1/charts/{id}
 *   PUT    organigramme/v1/charts/{id}
 *   DELETE organigramme/v1/charts/{id}
 *   POST   organigramme/v1/charts/{id}/duplicate
 */

import { http } from './http.js';

export function listCharts() {
    return http.get('charts');
}

export function getChart(id) {
    return http.get('charts/' + encodeURIComponent(id));
}

export function createChart(payload) {
    return http.post('charts', payload);
}

export function createExample() {
    return http.post('charts/example', {});
}

export function updateChart(id, payload) {
    return http.put('charts/' + encodeURIComponent(id), payload);
}

export function deleteChart(id) {
    return http.del('charts/' + encodeURIComponent(id));
}

export function duplicateChart(id) {
    return http.post('charts/' + encodeURIComponent(id) + '/duplicate', {});
}
