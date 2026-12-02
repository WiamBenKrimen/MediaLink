import {readFile,mkdir,writeFile} from 'node:fs/promises';
const configuration=await readFile('.env.local','utf8');
const motDePasse=configuration.match(/^DEMO_PASSWORD=(.+)$/m)?.[1].trim();
if(!motDePasse)throw new Error('Mot de passe local non configure.');
const target=await(await fetch('http://127.0.0.1:9223/json/new?about:blank',{method:'PUT'})).json();
const socket=new WebSocket(target.webSocketDebuggerUrl);
await new Promise((ok,ko)=>{socket.onopen=ok;socket.onerror=ko;});
let id=0;const attente=new Map();const erreurs=[];
socket.onmessage=({data})=>{const m=JSON.parse(data);if(m.method==='Runtime.exceptionThrown')erreurs.push(m.params.exceptionDetails.text);if(attente.has(m.id)){const p=attente.get(m.id);attente.delete(m.id);m.error?p.ko(new Error(m.error.message)):p.ok(m.result);}};
function c(method,params={}){return new Promise((ok,ko)=>{const identifiant=++id;attente.set(identifiant,{ok,ko});socket.send(JSON.stringify({id:identifiant,method,params}));});}
async function e(expression){const r=await c('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.text);return r.result.value;}
async function attendrePage(chemin){
    const limite=Date.now()+20000;
    while(Date.now()<limite){
        try { if(await e("location.pathname==="+JSON.stringify(chemin)+"&&['interactive','complete'].includes(document.readyState)")) { await e("document.fonts.ready");return; } }
        catch(error){ if(!/context|navigated|closed/i.test(error.message))throw error; }
        await new Promise(ok=>setTimeout(ok,100));
    }
    throw new Error('Navigation inachevee vers '+chemin);
}
async function charger(chemin){await c('Page.navigate',{url:'http://127.0.0.1:8088'+chemin});await attendrePage(chemin);}
async function capture(nom,largeur=1440,hauteur=900){
    await c('Emulation.setDeviceMetricsOverride',{width:largeur,height:hauteur,deviceScaleFactor:1,mobile:false});
    await e("document.fonts.ready");
    await new Promise(ok=>setTimeout(ok,500));
    if(largeur<992 && await e("document.getElementById('ml-admin-sidebar')!==null")){
        if(!await e("document.getElementById('ml-admin-sidebar').inert"))throw new Error('Menu mobile ouvert sans action');
        await e("document.querySelector('[data-sidebar-open]').click()");
        if(!await e("document.querySelector('[data-sidebar-open]').getAttribute('aria-expanded')==='true'"))throw new Error('Menu administration inaccessible');
        await e("document.querySelector('[data-sidebar-close]').click()");
        await new Promise(ok=>setTimeout(ok,250));
    }else if(largeur<992 && await e("document.querySelector('.ea-sidebar')!==null")){
        if(!await e("getComputedStyle(document.querySelector('.ea-sidebar')).visibility==='hidden'"))throw new Error('Menu mobile ouvert sans action');
        await e("document.querySelector('#navigation-toggler').click()");
        if(!await e("document.querySelector('#navigation-toggler').getAttribute('aria-expanded')==='true'"))throw new Error('Menu administration inaccessible');
        await e("document.querySelector('#navigation-toggler').click()");
        await new Promise(ok=>setTimeout(ok,500));
    }
    const r=await e("({largeur:document.documentElement.scrollWidth,viewport:innerWidth,titre:document.title})");
    if(r.largeur>r.viewport)throw new Error('Debordement '+nom+' '+JSON.stringify(r)+' attendu '+largeur);
    if(await e("document.querySelector('.exception-summary, .exception-message')!==null"))throw new Error('Erreur Symfony '+nom);
    const s=await c('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
    await writeFile('var/captures/'+nom+'.png',Buffer.from(s.data,'base64'));console.log(nom+' : rendu sans debordement.');
}
await mkdir('var/captures',{recursive:true});await c('Page.enable');await c('Runtime.enable');await c('Network.enable');
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});


let navigations=0;const prior=socket.onmessage;socket.onmessage=event=>{const m=JSON.parse(event.data);if(m.method==='Page.domContentEventFired')navigations++;prior(event);};
async function wait(fn,ms=20000){const limit=Date.now()+ms;while(Date.now()<limit){try{if(await fn())return;}catch{}await new Promise(r=>setTimeout(r,100));}throw Error('Attente expirée');}
async function go(url){const n=navigations;await c('Page.navigate',{url:new URL(url,'http://127.0.0.1:8088').href});await wait(()=>Promise.resolve(navigations>n));await e('document.fonts.ready');}
async function login(role){await c('Network.clearBrowserCookies');await go('/connexion');const n=navigations;await e("document.querySelector('[name=\"_username\"]').value="+JSON.stringify(role+'@medialink.test')+";document.querySelector('[name=\"_password\"]').value="+JSON.stringify(motDePasse)+";setTimeout(()=>document.querySelector('form.private-form').requestSubmit(),100)");await wait(async()=>navigations>n&&await e("location.pathname==='/admin'"));}
await mkdir('var/modernisation',{recursive:true});await c('Emulation.setFocusEmulationEnabled',{enabled:true});await c('Page.bringToFront');
const results={pages:[],checks:[]};function check(value,name,detail={}){if(!value)throw Error(name+' '+JSON.stringify(detail));results.checks.push({name,...detail});}
const common=['/admin','/admin/oeuvre','/admin/edition','/admin/exemplaire','/admin/contributeur','/admin/contribution','/admin/adherent','/gestion/abonnements','/gestion/emprunts','/gestion/retours','/gestion/nouvel-emprunt','/gestion/reservations','/gestion/transferts','/gestion/penalites','/gestion/import-isbn','/gestion/statistiques'];
for(const role of ['bibliothecaire','admin']){
 await login(role);
 const routes=[...common,...(role==='admin'?['/admin/utilisateur','/admin/mediatheque','/admin/formule-abonnement']:[])];
 for(const url of routes){await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await go(url);const page=await e("({title:document.querySelector('h1')?.textContent.trim(),css:!!document.querySelector('link[href=\"/styles/backoffice.css\"]'),script:!!document.getElementById('ml-shared-tooltip'),flashes:document.querySelectorAll('[data-toast-stack]').length,old:document.querySelectorAll('#flash-messages').length,overflow:document.documentElement.scrollWidth>innerWidth,filters:document.querySelectorAll('.action-filters-button').length,rows:[...document.querySelectorAll('.datagrid tbody tr,.operation-table tbody tr')].map(r=>r.offsetHeight)})");check(page.title&&page.css&&page.script&&page.flashes===1&&!page.old&&!page.overflow,'page',{role,url,...page});results.pages.push({role,url,...page});console.log(role+' '+url+' OK');if(role==='bibliothecaire'&&['/admin/edition','/admin/adherent','/gestion/emprunts','/gestion/reservations','/gestion/statistiques'].includes(url))await capture('modernisation-'+url.split('/').pop());if(url.startsWith('/admin/')&&!url.endsWith('/new'))check(page.filters===1&&await e("!!document.querySelector('.datagrid-filters .action-filters-button:not(.disabled)')"),'native-filters',{role,url});
 }
 if(role==='bibliothecaire'){for(const url of ['/admin/utilisateur','/admin/mediatheque','/admin/formule-abonnement'])check(await e('fetch('+JSON.stringify(url)+').then(r=>r.status)')===403,'permission-403',{url});}
 for(const type of role==='admin'?['adherent','utilisateur','mediatheque','formule-abonnement']:['adherent']){await go('/admin/'+type);const links=await e("[...document.querySelectorAll('td.actions a')].slice(0,2).map(a=>({url:a.href,label:a.getAttribute('aria-label')}))");check(links.length===2&&links.every(a=>a.label),'native-action-labels',{type,role});for(const link of links){await go(link.url);check(!await e("!!document.querySelector('.exception-message')"),'native-action-route',{type,role,label:link.label});}await go('/admin/'+type+'/new');check(await e("!!document.querySelector('.form-fieldset')"),'form-sections',{type,role});}
}
await writeFile('var/modernisation/browser-progress.json',JSON.stringify(results,null,2));
// The actual long publisher stored in MySQL stays complete in the detail.
await go('/admin/edition?query=Gandahar');const long=await e("(()=>{const r=document.querySelector('.cat-table tbody tr[data-id]');const v=r.cells[1].querySelector('[data-full-text]');return {text:v.dataset.fullText,id:r.dataset.id,height:r.offsetHeight,width:v.offsetWidth,scroll:v.scrollHeight,client:v.clientHeight,detail:r.querySelector('[aria-label=\"Consulter la fiche\"]').href};})()");check(long.height<=80&&long.scroll>long.client,'long-publisher-clamped',long);await e("document.querySelector('.cat-table tbody tr td:nth-child(2) [data-full-text]').focus()");check(await e("!document.querySelector('.ml-tooltip').hidden&&document.querySelector('.ml-tooltip').textContent==="+JSON.stringify(long.text)),'full-keyboard-tooltip');await c('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});check(await e("document.querySelector('.ml-tooltip').hidden"),'escape-tooltip');await e("document.querySelector('.cat-table tbody tr td:nth-child(2) [data-full-text]').dispatchEvent(new MouseEvent('mouseover',{bubbles:true}))");check(await e("!document.querySelector('.ml-tooltip').hidden"),'hover-tooltip');await capture('modernisation-gandahar-tooltip');await go(long.detail);check(await e('document.body.textContent.includes('+JSON.stringify(long.text)+')'),'full-publisher-detail');
// Real successful save without changing a field: Symfony is the only toast source.
await go('/admin/edition/'+long.id+'/edit');let n=navigations;await e("document.querySelector('form.ea-edit-form').requestSubmit()");await wait(()=>Promise.resolve(navigations>n));await wait(()=>e("!!document.querySelector('[data-toast-kind=success]')"));const toast=await e("(()=>{const t=document.querySelector('[data-toast-kind=success]'),r=t.getBoundingClientRect(),h=document.querySelector('.ml-admin-topbar').getBoundingClientRect();return {top:r.top,headerBottom:h.bottom,right:r.right,width:r.width,z:getComputedStyle(t.parentElement).zIndex,role:t.getAttribute('role'),old:!!document.querySelector('#flash-messages')};})()");check(toast.top>toast.headerBottom&&toast.right<=1440&&toast.z>2000&&toast.role==='status'&&!toast.old,'real-success-position',toast);await capture('modernisation-toast-success');await new Promise(ok=>setTimeout(ok,5400));check(!await e("!!document.querySelector('[data-toast-kind=success]')"),'success-auto-dismiss');
// Failed loan: nonexistent user/copy, valid CSRF, transaction rejected by existing service.
await go('/gestion/nouvel-emprunt');n=navigations;await e("document.querySelector('.ml-management-content form[method=post]').requestSubmit()");await wait(()=>Promise.resolve(navigations>n));await wait(()=>e("!!document.querySelector('[data-toast-kind=error]')"));check(!await e("!!document.querySelector('[data-toast-kind=success]')"),'no-success-on-failure');await new Promise(ok=>setTimeout(ok,5300));check(await e("!!document.querySelector('[data-toast-kind=error][role=alert]')"),'error-persists');await capture('modernisation-toast-error');await e("document.querySelector('[data-toast-kind=error] [data-toast-close]').click()");check(!await e("!!document.querySelector('[data-toast-kind=error]')"),'error-close');
// Queue two genuine server outcomes with manual redirects; consume both on one page.
await go('/gestion/emprunts');const rejected=await e("(()=>{const f=document.querySelector('dialog .return-form');return {url:f.action,token:f.querySelector('[name=_token]').value};})()");
await go('/admin/edition/'+long.id+'/edit');await e("fetch(location.href,{method:'POST',body:new FormData(document.querySelector('form.ea-edit-form')),redirect:'manual'})");await e('fetch('+JSON.stringify(rejected.url)+',{method:"POST",body:new URLSearchParams('+JSON.stringify({_token:rejected.token,etat:'INVALIDE'})+'),redirect:"manual"})');await go('/gestion/emprunts');check(await e("document.querySelectorAll('[data-toast]').length===2&&!!document.querySelector('[data-toast-kind=success]')&&!!document.querySelector('[data-toast-kind=error]')"),'multiple-real-notifications');await capture('modernisation-toasts-multiples');
await writeFile('var/modernisation/browser-progress.json',JSON.stringify(results,null,2));
// Native action dialog and confirmation cancellation must leave every record intact.
await e("document.querySelector('[data-operation-dialog]').click()");check(await e("!!document.querySelector('dialog[open] .return-form input[name=_token]')"),'dialog-opens-with-csrf');await capture('modernisation-operation-dialog');await c('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});await c('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});await wait(()=>e("!document.querySelector('dialog[open]')"));check(await e("document.activeElement.matches('[data-operation-dialog]')"),'dialog-focus-restored');
await go('/admin/oeuvre');let dialogs=0;const handler=socket.onmessage;socket.onmessage=event=>{const m=JSON.parse(event.data);if(m.method==='Page.javascriptDialogOpening'){dialogs++;c('Page.handleJavaScriptDialog',{accept:false});}handler(event);};n=navigations;await e("document.querySelector('[data-confirm-archive]').click()");await wait(()=>Promise.resolve(dialogs===1));await new Promise(ok=>setTimeout(ok,400));check(navigations===n&&!await e("document.querySelector('form.cat-archive').getAttribute('aria-busy')"),'confirmation-cancelled');socket.onmessage=handler;
// Large native choice list: search is accent-insensitive and preserves selected values.
await go('/gestion/reservations');await e("document.querySelector('[data-admin-operation]').click()");const choice=await e("(()=>{const input=document.querySelector('.ml-select-search'),s=document.getElementById(input.getAttribute('aria-controls'));const before=s.options.length;input.value='Camille';input.dispatchEvent(new Event('input',{bubbles:true}));return {before,after:s.options.length,linked:!!s,selected:s.value};})()");check(choice.linked&&choice.after<choice.before,'searchable-entity-list',choice);
for(const url of ['/admin/edition','/admin/adherent','/gestion/emprunts','/gestion/reservations','/gestion/import-isbn','/gestion/statistiques','/admin/edition/'+long.id+'/edit']){for(const width of [1024,390]){await go(url);await capture('modernisation-'+url.replaceAll('/','-')+'-'+width,width,width===390?844:768);results.checks.push({name:'responsive',url,width});}}
// Sort and paginator keep their real routes.
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await go('/admin/edition');const sort=await e("document.querySelector('.cat-table th a').href");await go(sort);check(new URL(await e('location.href')).search.includes('sort'),'sort-route');const next=await e("[...document.querySelectorAll('a.page-link')].find(a=>new URL(a.href).searchParams.get('page')==='2')?.href");check(next,'pagination-link');await go(next);check(new URL(await e('location.href')).searchParams.get('page')==='2','pagination-route');
check(!erreurs.length,'no-js-errors',{errors:erreurs});await writeFile('var/modernisation/browser.json',JSON.stringify(results,null,2));console.log(JSON.stringify({pages:results.pages.length,checks:results.checks.length}));await c('Page.close');socket.close();