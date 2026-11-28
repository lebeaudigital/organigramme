/**
 * Client HTTP des appels REST du plugin.
 * Ajoute le nonce WordPress et remonte le message d'erreur de l'API.
 */

function config() {
    return window.OrganigrammeAdmin || {};
}

function buildUrl(path) {
    const base = config().restUrl || '/wp-json/organigramme/v1/';
    if (String(path).startsWith('http')) {
        return path;
    }
    const route = String(path).replace(/^\//, '');
    return base.replace(/\/?$/, '/') + route;
}

async function request(path, options = {}) {
    const headers = Object.assign(
        {
            'Content-Type': 'application/json',
            'X-WP-Nonce': config().nonce || '',
        },
        options.headers || {}
    );

    const response = await fetch(buildUrl(path), {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    if (response.status === 204) {
        return null;
    }

    let data = null;
    try {
        data = await response.json();
    } catch (error) {
        data = null;
    }

    if (!response.ok) {
        const message = (data && data.message) || response.statusText || ('HTTP ' + response.status);
        const err = new Error(message);
        err.status = response.status;
        err.data = data;
        throw err;
    }

    return data;
}

export const http = {
    get: (path) => request(path, { method: 'GET' }),
    post: (path, body) => request(path, { method: 'POST', body: JSON.stringify(body || {}) }),
    put: (path, body) => request(path, { method: 'PUT', body: JSON.stringify(body || {}) }),
    del: (path) => request(path, { method: 'DELETE' }),
};
