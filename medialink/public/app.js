'use strict';
const menu = document.querySelector('.menu-toggle');
menu?.addEventListener('click', () => {
    const ouvert = menu.getAttribute('aria-expanded') === 'true';
    menu.setAttribute('aria-expanded', String(!ouvert));
    document.getElementById('navigation')?.classList.toggle('is-open', !ouvert);
});
document.querySelectorAll('img[data-fallback]').forEach(image => {
    image.addEventListener('error', () => {
        if (image.src !== new URL(image.dataset.fallback, location.href).href) image.src = image.dataset.fallback;
    });
});
document.querySelectorAll('form').forEach(formulaire => {
    formulaire.addEventListener('submit', () => { if (!document.body.matches('.ea,.ml-backoffice')) formulaire.setAttribute('aria-busy', 'true'); });
});
if (window.lucide) window.lucide.createIcons();

document.querySelector('[data-password-toggle]')?.addEventListener('click', event => {
    const bouton = event.currentTarget;
    const champ = document.getElementById(bouton.getAttribute('aria-controls'));
    const afficher = champ.type === 'password';
    champ.type = afficher ? 'text' : 'password';
    bouton.textContent = afficher ? 'Masquer' : 'Afficher';
    bouton.setAttribute('aria-pressed', String(afficher));
});
document.addEventListener('submit', event => {
    if (document.body.matches('.ea,.ml-backoffice')) return;
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) { event.preventDefault(); event.stopImmediatePropagation(); }
}, true);
document.querySelectorAll('form[data-loading]').forEach(form => form.addEventListener('submit', event => { if (!event.defaultPrevented && !document.body.matches('.ea,.ml-backoffice')) form.querySelector('.loading-message')?.removeAttribute('hidden'); }));