/**
 * En-tête public : organisation, titres, saison, logo et image d'ambiance.
 */

import { getChart, touch } from './state.js';

export function initHeader() {
    const host = document.querySelector('[data-org-header]');
    const chart = getChart();
    if (!host || !chart) {
        return;
    }

    host.innerHTML = [
        '<header class="orga-card__head"><h2>En-tête</h2></header>',
        '<div class="orga-grid-2">',
        field('organization', 'Organisation', 'Association, club, entreprise…'),
        field('season', 'Saison', 'Saison 2026 – 2027'),
        field('headline', 'Titre', 'Organigramme'),
        field('headline_accent', 'Deuxième ligne', 'du club'),
        '</div>',
        '<div class="orga-media-row">',
        '<div data-media="logo"></div>',
        '<div data-media="decor"></div>',
        '</div>',
    ].join('');

    host.querySelectorAll('[data-field]').forEach((input) => {
        const key = input.dataset.field;
        input.value = chart[key] || '';
        input.addEventListener('input', () => {
            chart[key] = input.value;
            if (key === 'headline') {
                maybeFillTitle(input.value);
            }
            touch();
        });
    });

    mountMedia(host.querySelector('[data-media="logo"]'), {
        title: 'Logo',
        idKey: 'logo_id',
        urlKey: 'logo_url',
        choose: 'Choisir un logo',
    });
    mountMedia(host.querySelector('[data-media="decor"]'), {
        title: 'Image d’ambiance',
        idKey: 'decor_id',
        urlKey: 'decor_url',
        choose: 'Image de fond (optionnelle)',
    });
}

function field(key, label, placeholder) {
    return '<label class="orga-field"><span>' + label + '</span>'
        + '<input data-field="' + key + '" type="text" autocomplete="off" placeholder="' + placeholder + '"></label>';
}

function maybeFillTitle(headline) {
    const title = document.querySelector('[data-org-title]');
    const chart = getChart();
    if (!title || title.value.trim() !== '' || (chart.title || '').trim() !== '') {
        return;
    }
    title.value = headline;
}

function mountMedia(host, options) {
    const chart = getChart();
    const label = document.createElement('p');
    label.className = 'orga-field-label';
    label.textContent = options.title;

    const preview = document.createElement('div');
    preview.className = 'orga-media__preview';
    const img = document.createElement('img');
    img.alt = '';
    const url = chart[options.urlKey];
    if (url) {
        img.src = url;
    } else {
        preview.hidden = true;
    }
    preview.append(img);

    const choose = document.createElement('button');
    choose.type = 'button';
    choose.className = 'button';
    choose.textContent = options.choose;

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'button-link';
    remove.textContent = 'Retirer';
    remove.hidden = !chart[options.idKey];

    let frame = null;
    choose.addEventListener('click', () => {
        if (!window.wp || !wp.media) {
            return;
        }
        if (!frame) {
            frame = wp.media({
                title: options.title,
                button: { text: 'Utiliser cette image' },
                multiple: false,
                library: { type: 'image' },
            });
            frame.on('select', () => {
                const attachment = frame.state().get('selection').first().toJSON();
                chart[options.idKey] = attachment.id;
                chart[options.urlKey] = attachment.sizes && attachment.sizes.large
                    ? attachment.sizes.large.url
                    : attachment.url;
                img.src = chart[options.urlKey];
                preview.hidden = false;
                remove.hidden = false;
                touch();
            });
        }
        frame.open();
    });

    remove.addEventListener('click', () => {
        chart[options.idKey] = 0;
        chart[options.urlKey] = '';
        img.removeAttribute('src');
        preview.hidden = true;
        remove.hidden = true;
        touch();
    });

    host.append(label, preview, choose, remove);
}
