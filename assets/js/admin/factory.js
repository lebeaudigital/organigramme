/**
 * Fabrique des personnes, groupes et sections, et prépare le JSON envoyé à l'API.
 */

export function uid(prefix) {
    const bytes = crypto.getRandomValues(new Uint8Array(4));
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    return prefix + hex;
}

export function suggestInitials(name) {
    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return '';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toLocaleUpperCase('fr');
    }
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toLocaleUpperCase('fr');
}

export function blankPerson() {
    return {
        id: uid('p'),
        initials: '',
        name: '',
        role: '',
        variant: 'light',
        initialsManual: false,
    };
}

export function blankGroup(index = 0) {
    const palette = ['#F5B400', '#1D4ED8', '#22B8CF', '#16A34A', '#7C3AED'];
    return {
        id: uid('grp'),
        title: '',
        color: palette[index % palette.length],
        columns: 1,
        members: [],
    };
}

export function blankSection(layout = 'hierarchy') {
    const labels = {
        hierarchy: 'Nouvelle section',
        row: 'Nouvelle ligne',
        groups: 'Nouvelle équipe',
    };
    return {
        id: uid('sec'),
        label: labels[layout] || labels.hierarchy,
        layout,
        show_lead: layout !== 'row',
        show_aside: false,
        lead: blankPerson(),
        aside: blankPerson(),
        members: [],
        groups: layout === 'groups' ? [blankGroup(0)] : [],
    };
}

function ensurePerson(person) {
    const next = Object.assign(blankPerson(), person || {});
    if (!next.id) {
        next.id = uid('p');
    }
    next.variant = next.variant === 'dark' ? 'dark' : 'light';
    next.initialsManual = String(next.initials || '') !== ''
        && next.initials !== suggestInitials(next.name || '');
    return next;
}

export function hydrateChart(chart) {
    const next = chart || {};
    next.colors = Object.assign(
        { navy: '#0C2461', blue: '#1D4ED8', gold: '#F5B400' },
        next.colors || {}
    );
    next.sections = Array.isArray(next.sections) ? next.sections : [];
    next.sections.forEach((section) => {
        section.layout = ['hierarchy', 'row', 'groups'].includes(section.layout) ? section.layout : 'hierarchy';
        section.show_lead = Boolean(section.show_lead);
        section.show_aside = Boolean(section.show_aside);
        section.lead = ensurePerson(section.lead);
        section.aside = ensurePerson(section.aside);
        section.members = (section.members || []).map(ensurePerson);
        section.groups = (section.groups || []).map((group, index) => ({
            id: group.id || uid('grp'),
            title: group.title || '',
            color: group.color || ['#F5B400', '#1D4ED8', '#22B8CF'][index % 3],
            columns: Number(group.columns) === 2 ? 2 : 1,
            members: (group.members || []).map(ensurePerson),
        }));
    });
    return next;
}

export function toPayload(chart) {
    const copy = JSON.parse(JSON.stringify(chart));
    const clean = (person) => {
        if (person && typeof person === 'object') {
            delete person.initialsManual;
        }
    };
    (copy.sections || []).forEach((section) => {
        clean(section.lead);
        clean(section.aside);
        (section.members || []).forEach(clean);
        (section.groups || []).forEach((group) => {
            (group.members || []).forEach(clean);
        });
    });
    delete copy.logo_url;
    delete copy.decor_url;
    delete copy.modified;
    return copy;
}

export function moveItem(list, index, direction) {
    const target = index + direction;
    if (target < 0 || target >= list.length) {
        return false;
    }
    const [item] = list.splice(index, 1);
    list.splice(target, 0, item);
    return true;
}
