/**
 * Aperçu HTML.
 *
 *   POST organigramme/v1/preview
 */

import { http } from './http.js';

export function fetchPreview(payload) {
    return http.post('preview', payload);
}
