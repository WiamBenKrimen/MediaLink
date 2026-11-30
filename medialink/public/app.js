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
    formulaire.addEventListener('submit', () => formulaire.setAttribute('aria-busy', 'true'));
});
if (window.lucide) window.lucide.createIcons();
