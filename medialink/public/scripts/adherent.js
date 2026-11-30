'use strict';
const onglets = document.querySelector('.member-tabs');
const actif = onglets?.querySelector('[aria-current="page"]');
function centrerOngletActif() {
    if (actif && onglets.scrollWidth > onglets.clientWidth) {
        onglets.scrollLeft += actif.getBoundingClientRect().left - onglets.getBoundingClientRect().left - (onglets.clientWidth - actif.offsetWidth) / 2;
    }
}
centrerOngletActif();
window.addEventListener('resize', centrerOngletActif);
