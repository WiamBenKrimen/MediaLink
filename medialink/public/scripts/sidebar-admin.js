'use strict';
(() => {
    const panel = document.getElementById('ml-admin-sidebar');
    if (!panel) return;
    const media = matchMedia('(max-width: 991px)');
    const buttons = [...panel.querySelectorAll('[data-sidebar-toggle]')];
    const collapse = panel.querySelector('[data-sidebar-collapse]');
    const openers = [...document.querySelectorAll('[data-sidebar-open]')];
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const timers = new WeakMap();
    const key = 'medialink.admin.sidebar.compact';
    let compact = false, remembered = buttons.find(b => b.getAttribute('aria-expanded') === 'true');
    let opener = null;
    const background = new Map();
    const tooltip = document.createElement('div');
    tooltip.id = 'ml-sidebar-tooltip'; tooltip.className = 'ml-sidebar-tooltip'; tooltip.role = 'tooltip'; tooltip.hidden = true;
    document.body.append(tooltip);
    let tooltipOwner;
    function hideTooltip() {
        tooltip.hidden = true;
        tooltipOwner?.removeAttribute('aria-describedby');
        tooltipOwner = null;
    }
    function showTooltip(control) {
        if (!compact || media.matches) return;
        hideTooltip(); tooltipOwner = control;
        tooltip.textContent = control.dataset.tooltip;
        tooltip.hidden = false;
        const rect = control.getBoundingClientRect();
        tooltip.style.left = (rect.right + 12) + 'px';
        tooltip.style.top = Math.max(8, Math.min(innerHeight - tooltip.offsetHeight - 8, rect.top + (rect.height - tooltip.offsetHeight) / 2)) + 'px';
        control.setAttribute('aria-describedby', tooltip.id);
    }
    panel.querySelectorAll('[data-tooltip]').forEach(control => {
        control.addEventListener('pointerenter', () => showTooltip(control));
        control.addEventListener('focus', () => showTooltip(control));
        control.addEventListener('pointerleave', hideTooltip);
        control.addEventListener('blur', hideTooltip);
    });
    function setGroup(button, open, instant = false) {
        const submenu = document.getElementById(button.getAttribute('aria-controls'));
        clearTimeout(timers.get(submenu));
        if (open) {
            submenu.hidden = false; submenu.inert = false;
            submenu.getBoundingClientRect();
            button.setAttribute('aria-expanded', 'true');
        } else {
            button.setAttribute('aria-expanded', 'false'); submenu.inert = true;
            if (instant) submenu.hidden = true;
            else timers.set(submenu, setTimeout(() => { if (button.getAttribute('aria-expanded') === 'false') submenu.hidden = true; }, 190));
        }
    }
    function setCompact(value, save = true) {
        compact = value;
        hideTooltip();
        if (value && !media.matches) {
            remembered = buttons.find(b => b.getAttribute('aria-expanded') === 'true') || remembered;
            buttons.forEach(b => setGroup(b, false, true));
        }
        document.body.classList.toggle('ml-sidebar-compact', value);
        collapse.setAttribute('aria-expanded', String(!value));
        collapse.setAttribute('aria-label', value ? 'Développer la navigation' : 'Réduire la navigation');
        collapse.dataset.tooltip = collapse.getAttribute('aria-label');
        collapse.querySelector('.ml-nav-label').textContent = value ? 'Développer le menu' : 'Réduire le menu';
        if (!value && remembered) { buttons.forEach(b => setGroup(b, b === remembered, true)); }
        if (save) { try { localStorage.setItem(key, String(value)); } catch {} }
    }
    buttons.forEach(button => {
        const submenu = document.getElementById(button.getAttribute('aria-controls'));
        submenu.inert = button.getAttribute('aria-expanded') !== 'true';
        button.addEventListener('click', () => {
            const open = button.getAttribute('aria-expanded') !== 'true';
            if (compact && !media.matches) setCompact(false);
            buttons.forEach(other => setGroup(other, other === button && open));
            remembered = open ? button : null;
        });
    });
    collapse.addEventListener('click', () => setCompact(!compact));
    function setMobile(open, trigger = opener) {
        hideTooltip();
        if (open) opener = trigger;
        document.body.classList.toggle('ml-sidebar-mobile-open', open);
        openers.forEach(button => button.setAttribute('aria-expanded', String(open)));
        backdrop.hidden = !open;
        panel.inert = media.matches && !open;
        panel.setAttribute('aria-hidden', String(media.matches && !open));
        if (open) {
            panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-modal', 'true');
            document.querySelectorAll('.main-content,.responsive-header,.workspace-content,.site-header,.home-footer').forEach(node => {
                if (!node.contains(panel)) { background.set(node, node.inert); node.inert = true; }
            });
            panel.querySelector('[data-sidebar-close]').focus();
        } else {
            panel.removeAttribute('role'); panel.removeAttribute('aria-modal');
            background.forEach((value, node) => { node.inert = value; }); background.clear();
            if (trigger && media.matches) trigger.focus();
        }
    }
    openers.forEach(button => button.addEventListener('click', () => setMobile(true, button)));
    backdrop.addEventListener('click', () => setMobile(false));
    panel.querySelector('[data-sidebar-close]').addEventListener('click', () => setMobile(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            hideTooltip();
            if (document.body.classList.contains('ml-sidebar-mobile-open')) { event.preventDefault(); setMobile(false); }
        }
        if (event.key !== 'Tab' || !document.body.classList.contains('ml-sidebar-mobile-open')) return;
        const controls = [...panel.querySelectorAll('a[href],button')].filter(el => !el.disabled && !el.closest('[inert]') && el.getClientRects().length);
        const first = controls[0], last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    try { compact = localStorage.getItem(key) === 'true'; } catch {}
    setCompact(compact, false);
    function adapt() {
        setMobile(false, null);
        if (media.matches) {
            if (remembered) buttons.forEach(b => setGroup(b, b === remembered, true));
        } else {
            panel.inert = false; panel.setAttribute('aria-hidden', 'false');
            setCompact(compact, false);
        }
    }
    media.addEventListener('change', adapt);
    window.addEventListener('resize', hideTooltip);
    panel.querySelector('.ml-sidebar-nav').addEventListener('scroll', hideTooltip);
    adapt();
})();