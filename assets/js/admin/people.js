/**
 * Formulaires de personne : fiche complète (responsable) ou ligne compacte.
 */

import { touch } from './state.js';
import { blankPerson, moveItem, suggestInitials } from './factory.js';

function textInput(value, label) {
    const input = document.createElement('input');
    input.type = 'text';
    input.value = value || '';
    input.autocomplete = 'off';
    input.setAttribute('aria-label', label);
    return input;
}

export function renderPersonForm(container, person, options = {}) {
    container.replaceChildren();
    const grid = document.createElement('div');
    grid.className = 'orga-person-form';

    const initialsWrap = labeled('Initiales', textInput(person.initials, 'Initiales'));
    const nameWrap = labeled('Nom', textInput(person.name, 'Nom'));
    const roleWrap = labeled('Fonction', textInput(person.role, 'Fonction'));
    initialsWrap.input.maxLength = 4;
    nameWrap.input.placeholder = 'Prénom Nom';
    roleWrap.input.placeholder = 'Fonction';
    nameWrap.input.dataset.field = 'name';

    nameWrap.input.addEventListener('input', () => {
        person.name = nameWrap.input.value;
        if (!person.initialsManual) {
            person.initials = suggestInitials(person.name);
            initialsWrap.input.value = person.initials;
        }
        touch();
    });
    initialsWrap.input.addEventListener('input', () => {
        person.initials = initialsWrap.input.value.toLocaleUpperCase('fr').slice(0, 4);
        initialsWrap.input.value = person.initials;
        person.initialsManual = person.initials !== '' && person.initials !== suggestInitials(person.name);
        touch();
    });
    roleWrap.input.addEventListener('input', () => {
        person.role = roleWrap.input.value;
        touch();
    });

    grid.append(initialsWrap.wrap, nameWrap.wrap, roleWrap.wrap);

    if (options.variant) {
        const select = document.createElement('select');
        select.innerHTML = '<option value="light">Carte claire</option><option value="dark">Carte foncée</option>';
        select.value = person.variant === 'dark' ? 'dark' : 'light';
        select.addEventListener('change', () => {
            person.variant = select.value === 'dark' ? 'dark' : 'light';
            touch();
        });
        grid.append(labeled('Style de carte', select).wrap);
    }

    container.append(grid);
}

export function renderPeopleList(container, people) {
    container.replaceChildren();

    if (people.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'orga-hint';
        empty.textContent = 'Aucune personne pour le moment.';
        container.append(empty);
    }

    people.forEach((person, index) => {
        const row = document.createElement('div');
        row.className = 'orga-person';

        const initials = textInput(person.initials, 'Initiales');
        initials.maxLength = 4;
        initials.className = 'orga-person__initials';
        initials.placeholder = 'AB';

        const name = textInput(person.name, 'Nom');
        name.placeholder = 'Nom';
        name.dataset.field = 'name';

        const role = textInput(person.role, 'Fonction');
        role.placeholder = 'Fonction';

        name.addEventListener('input', () => {
            person.name = name.value;
            if (!person.initialsManual) {
                person.initials = suggestInitials(person.name);
                initials.value = person.initials;
            }
            touch();
        });
        initials.addEventListener('input', () => {
            person.initials = initials.value.toLocaleUpperCase('fr').slice(0, 4);
            initials.value = person.initials;
            person.initialsManual = person.initials !== '' && person.initials !== suggestInitials(person.name);
            touch();
        });
        role.addEventListener('input', () => {
            person.role = role.value;
            touch();
        });

        const up = iconButton('Monter', '↑', () => {
            if (moveItem(people, index, -1)) {
                renderPeopleList(container, people);
                touch();
            }
        });
        const down = iconButton('Descendre', '↓', () => {
            if (moveItem(people, index, 1)) {
                renderPeopleList(container, people);
                touch();
            }
        });
        const remove = iconButton('Retirer', '×', () => {
            people.splice(index, 1);
            renderPeopleList(container, people);
            touch();
        });
        remove.classList.add('is-danger');

        row.append(initials, name, role, up, down, remove);
        container.append(row);
    });

    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'button orga-add';
    add.textContent = 'Ajouter une personne';
    add.addEventListener('click', () => {
        people.push(blankPerson());
        renderPeopleList(container, people);
        touch();
        const last = container.querySelector('.orga-person:last-of-type input[data-field="name"]');
        if (last) {
            last.focus();
        }
    });
    container.append(add);
}

function labeled(label, control) {
    const wrap = document.createElement('label');
    wrap.className = 'orga-field';
    const span = document.createElement('span');
    span.textContent = label;
    wrap.append(span, control);
    return { wrap, input: control };
}

function iconButton(label, text, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'orga-icon';
    button.textContent = text;
    button.title = label;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', onClick);
    return button;
}
