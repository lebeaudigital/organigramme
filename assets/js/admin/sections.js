/**
 * Sections de l'organigramme : hiérarchie, ligne ou groupes.
 */

import { getChart, touch } from './state.js';
import { blankGroup, blankSection, moveItem } from './factory.js';
import { renderPeopleList, renderPersonForm } from './people.js';
import { bindAddGroup, renderGroupsEditor } from './groups.js';

const HELP = {
    hierarchy: 'Une personne en tête, éventuellement reliée en pointillés, puis une rangée en dessous.',
    row: 'Une ligne de cartes, sans lien hiérarchique. Par exemple des membres d’honneur.',
    groups: 'Des colonnes (diplômes, statuts, équipes), avec une personne principale facultative.',
};

export function initSections() {
    renderSections();
    const add = document.querySelector('[data-org-add-section]');
    if (!add) {
        return;
    }
    add.addEventListener('click', () => {
        getChart().sections.push(blankSection('hierarchy'));
        renderSections();
        touch();
    });
}

function renderSections() {
    const host = document.querySelector('[data-org-sections]');
    if (!host) {
        return;
    }
    const { sections } = getChart();
    host.replaceChildren();
    sections.forEach((section, index) => {
        host.append(sectionCard(section, index));
    });
}

function sectionCard(section, index) {
    const article = document.createElement('article');
    article.className = 'orga-section';

    const bar = document.createElement('div');
    bar.className = 'orga-section__bar';

    const indexEl = document.createElement('span');
    indexEl.className = 'orga-section__index';
    indexEl.textContent = String(index + 1);

    const label = document.createElement('input');
    label.type = 'text';
    label.value = section.label || '';
    label.placeholder = 'Titre de la section';
    label.autocomplete = 'off';
    label.addEventListener('input', () => {
        section.label = label.value;
        touch();
    });

    const layout = document.createElement('select');
    layout.innerHTML = [
        '<option value="hierarchy">Hiérarchie</option>',
        '<option value="row">Ligne</option>',
        '<option value="groups">Groupes</option>',
    ].join('');
    layout.value = section.layout || 'hierarchy';
    layout.setAttribute('aria-label', 'Mise en page');

    const help = document.createElement('p');
    help.className = 'orga-hint';
    help.textContent = HELP[section.layout] || HELP.hierarchy;

    const body = document.createElement('div');
    body.className = 'orga-section__body';
    renderBody(section, body);

    layout.addEventListener('change', () => {
        section.layout = layout.value;
        if (section.layout === 'groups' && section.groups.length === 0) {
            section.groups.push(blankGroup(0));
        }
        if (section.layout !== 'row') {
            section.show_lead = true;
        }
        help.textContent = HELP[section.layout] || '';
        renderBody(section, body);
        touch();
    });

    const up = smallButton('Monter la section', '↑', () => {
        if (moveItem(getChart().sections, index, -1)) {
            renderSections();
            touch();
        }
    });
    const down = smallButton('Descendre la section', '↓', () => {
        if (moveItem(getChart().sections, index, 1)) {
            renderSections();
            touch();
        }
    });
    const remove = smallButton('Supprimer la section', 'Supprimer', () => {
        if (sectionHasContent(section) && !window.confirm('Supprimer cette section ?')) {
            return;
        }
        getChart().sections.splice(index, 1);
        renderSections();
        touch();
    });

    bar.append(indexEl, label, layout, up, down, remove);
    article.append(bar, help, body);
    return article;
}

function renderBody(section, body) {
    body.replaceChildren();
    if (section.layout === 'groups') {
        renderGroupsBody(section, body);
        return;
    }
    if (section.layout === 'row') {
        const host = document.createElement('div');
        renderPeopleList(host, section.members);
        body.append(host);
        return;
    }
    renderHierarchyBody(section, body);
}

function renderHierarchyBody(section, body) {
    const leadTitle = heading('Personne principale');
    const leadHost = document.createElement('div');
    renderPersonForm(leadHost, section.lead, { variant: true });

    const asideToggle = check('Personne associée (lien pointillé)', section.show_aside, (checked) => {
        section.show_aside = checked;
        asideHost.hidden = !checked;
        touch();
    });
    const asideHost = document.createElement('div');
    asideHost.hidden = !section.show_aside;
    renderPersonForm(asideHost, section.aside, { variant: false });

    const membersTitle = heading('Personnes rattachées');
    const membersHost = document.createElement('div');
    renderPeopleList(membersHost, section.members);

    body.append(leadTitle, leadHost, asideToggle, asideHost, membersTitle, membersHost);
}

function renderGroupsBody(section, body) {
    const leadHost = document.createElement('div');
    leadHost.hidden = !section.show_lead;
    renderPersonForm(leadHost, section.lead, { variant: true });

    const toggle = check('Personne principale au-dessus des groupes', section.show_lead, (checked) => {
        section.show_lead = checked;
        leadHost.hidden = !checked;
        touch();
    });

    const groupsHost = document.createElement('div');
    groupsHost.className = 'orga-groups';
    renderGroupsEditor(groupsHost, section);

    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'button orga-add';
    add.textContent = 'Ajouter un groupe';
    bindAddGroup(add, groupsHost, section);

    body.append(toggle, leadHost, groupsHost, add);
}

function sectionHasContent(section) {
    const people = [section.lead, section.aside, ...(section.members || [])];
    (section.groups || []).forEach((group) => {
        if (group.title) {
            people.push({ name: group.title });
        }
        people.push(...(group.members || []));
    });
    return people.some((person) => person && (person.name || person.role));
}

function heading(text) {
    const title = document.createElement('h3');
    title.className = 'orga-sub';
    title.textContent = text;
    return title;
}

function check(text, checked, onChange) {
    const label = document.createElement('label');
    label.className = 'orga-check';
    const input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = Boolean(checked);
    input.addEventListener('change', () => onChange(input.checked));
    label.append(input, document.createTextNode(' ' + text));
    return label;
}

function smallButton(label, text, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button button-small';
    button.textContent = text;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', onClick);
    return button;
}
