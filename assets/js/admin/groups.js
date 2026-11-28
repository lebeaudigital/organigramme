/**
 * Groupes d'une section (diplômes, formations, équipes…).
 * Chaque groupe a un titre, une couleur, 1 ou 2 colonnes, et ses personnes.
 */

import { touch } from './state.js';
import { blankGroup, moveItem } from './factory.js';
import { renderPeopleList } from './people.js';

export function renderGroupsEditor(container, section) {
    container.replaceChildren();
    section.groups.forEach((group, index) => {
        container.append(groupCard(container, section, group, index));
    });
    if (section.groups.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'orga-hint';
        empty.textContent = 'Aucun groupe. Ajoutez-en un pour créer une colonne.';
        container.append(empty);
    }
}

export function bindAddGroup(button, container, section) {
    button.addEventListener('click', () => {
        section.groups.push(blankGroup(section.groups.length));
        renderGroupsEditor(container, section);
        touch();
        const titles = container.querySelectorAll('.orga-group__title');
        const last = titles[titles.length - 1];
        if (last) {
            last.focus();
        }
    });
}

function groupCard(container, section, group, index) {
    const card = document.createElement('article');
    card.className = 'orga-group';

    const bar = document.createElement('div');
    bar.className = 'orga-group__bar';

    const color = document.createElement('input');
    color.type = 'color';
    color.value = hex(group.color);
    color.setAttribute('aria-label', 'Couleur du groupe');
    color.addEventListener('input', () => {
        group.color = color.value;
        touch();
    });

    const title = document.createElement('input');
    title.type = 'text';
    title.className = 'orga-group__title';
    title.value = group.title || '';
    title.placeholder = 'Nom du groupe';
    title.autocomplete = 'off';
    title.addEventListener('input', () => {
        group.title = title.value;
        touch();
    });

    const columns = document.createElement('select');
    columns.innerHTML = '<option value="1">1 colonne</option><option value="2">2 colonnes</option>';
    columns.value = String(group.columns === 2 ? 2 : 1);
    columns.setAttribute('aria-label', 'Nombre de colonnes');
    columns.addEventListener('change', () => {
        group.columns = Number(columns.value) === 2 ? 2 : 1;
        touch();
    });

    const up = smallButton('Monter le groupe', '↑', () => {
        if (moveItem(section.groups, index, -1)) {
            renderGroupsEditor(container, section);
            touch();
        }
    });
    const down = smallButton('Descendre le groupe', '↓', () => {
        if (moveItem(section.groups, index, 1)) {
            renderGroupsEditor(container, section);
            touch();
        }
    });
    const remove = smallButton('Supprimer le groupe', 'Supprimer', () => {
        const filled = group.title || (group.members || []).some((person) => person.name || person.role);
        if (filled && !window.confirm('Supprimer ce groupe ?')) {
            return;
        }
        section.groups.splice(index, 1);
        renderGroupsEditor(container, section);
        touch();
    });

    bar.append(color, title, columns, up, down, remove);

    const hint = document.createElement('p');
    hint.className = 'orga-hint';
    hint.textContent = 'La couleur teinte la pastille du titre et les initiales.';

    const people = document.createElement('div');
    renderPeopleList(people, group.members);

    card.append(bar, hint, people);
    return card;
}

function hex(value) {
    const color = String(value || '').trim();
    return /^#[0-9a-fA-F]{6}$/.test(color) ? color : '#F5B400';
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
