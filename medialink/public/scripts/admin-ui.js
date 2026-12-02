'use strict';
document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-admin-sidebar-toggle]');
    if (button) {
        function reflect() {
            const compact = document.body.classList.contains('ml-sidebar-compact');
            button.setAttribute('aria-expanded',String(!compact));
            button.setAttribute('aria-label',compact?'Développer la sidebar':'Réduire la sidebar');
        }
        button.addEventListener('click',()=>document.querySelector('[data-sidebar-collapse]')?.click());
        new MutationObserver(reflect).observe(document.body,{attributes:true,attributeFilter:['class']});
        reflect();
    }
    document.querySelectorAll('.ml-account-menu').forEach(menu => {
        document.addEventListener('click',event => { if(!menu.contains(event.target))menu.open=false; });
        menu.addEventListener('keydown',event=>{if(event.key==='Escape'){menu.open=false;menu.querySelector('summary').focus();}});
    });
    document.querySelectorAll('[data-admin-operation]').forEach(button=>{
        const details=document.getElementById(button.dataset.adminOperation);
        button.addEventListener('click',()=>{details.open=true;details.querySelector('input:not([type=hidden]),select')?.focus();});
        details.addEventListener('toggle',()=>button.setAttribute('aria-expanded',String(details.open)));
    });
    const title = document.querySelector('.ml-management-content h1');
    const description = title?.nextElementSibling;
    if (title) {
        title.classList.add('ml-page-title');
        if(description?.tagName==='P')description.classList.add('ml-page-description');
    }
});