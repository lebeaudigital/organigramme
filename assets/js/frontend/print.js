/**
 * Bouton Imprimer d'un organigramme publié.
 */

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-orgm-print]');
    if (!button) {
        return;
    }
    event.preventDefault();
    window.print();
});
