/**
 * Bloc Gutenberg. Le dessin est rendu par PHP (ServerSideRender).
 */
(function () {
    if (!window.wp || !wp.blocks || !wp.element) {
        return;
    }

    const { registerBlockType } = wp.blocks;
    const { SelectControl, ToggleControl, PanelBody, Placeholder } = wp.components;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { createElement: el } = wp.element;
    const ServerSideRender = wp.serverSideRender
        ? (wp.serverSideRender.default || wp.serverSideRender)
        : null;

    registerBlockType('organigramme/chart', {
        apiVersion: 3,
        title: 'Organigramme',
        icon: 'networking',
        category: 'widgets',
        description: 'Affiche un organigramme du club ou de l’association.',
        attributes: {
            chartId: { type: 'number', default: 0 },
            print: { type: 'boolean', default: false },
        },
        supports: {
            align: ['wide', 'full'],
            html: false,
            multiple: true,
        },
        edit: function Edit(props) {
            const charts = (window.OrganigrammeBlock && window.OrganigrammeBlock.charts) || [];
            const id = props.attributes.chartId || 0;
            const options = [{ label: 'Choisir un organigramme', value: '0' }].concat(charts.map(function (chart) {
                const suffix = chart.status === 'draft' ? ' (brouillon)' : '';
                return { label: String(chart.title || 'Sans titre') + suffix, value: String(chart.id) };
            }));

            const controls = el(
                InspectorControls,
                null,
                el(
                    PanelBody,
                    { title: 'Organigramme', initialOpen: true },
                    el(SelectControl, {
                        label: 'Organigramme',
                        value: String(id),
                        options: options,
                        onChange: function (value) {
                            props.setAttributes({ chartId: parseInt(value, 10) || 0 });
                        },
                    }),
                    el(ToggleControl, {
                        label: 'Afficher le bouton Imprimer',
                        checked: !!props.attributes.print,
                        onChange: function (print) {
                            props.setAttributes({ print: !!print });
                        },
                    })
                )
            );

            let canvas;
            if (!id) {
                canvas = el(Placeholder, {
                    icon: 'networking',
                    label: 'Organigramme',
                    instructions: charts.length
                        ? 'Choisissez un organigramme dans le panneau de réglages du bloc.'
                        : 'Créez d’abord un organigramme dans le menu Organigrammes.',
                });
            } else if (ServerSideRender) {
                canvas = el(ServerSideRender, {
                    block: 'organigramme/chart',
                    attributes: props.attributes,
                });
            } else {
                canvas = el('p', null, 'L’aperçu s’affiche sur la page publiée.');
            }

            return el('div', useBlockProps(), controls, canvas);
        },
        save: function () {
            return null;
        },
    });
}());
