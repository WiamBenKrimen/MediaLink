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
const roles=['bibliothecaire','admin'];const types=['oeuvre','edition','exemplaire','contributeur','contribution'];const results=[];
for(const role of roles){await login(role);for(const type of types){await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await go('/admin/'+type);await wait(()=>e("!!document.querySelector('.action-filters-button:not(.disabled)')"));const first=await e("({id:document.querySelector('.cat-table tbody tr[data-id]')?.dataset.id,rows:document.querySelectorAll('.cat-table tbody tr[data-id]').length,role:document.querySelector('.ml-topbar-left nav>a').textContent})");if(!first.id||first.role!==(role==='admin'?'Administration':'Espace professionnel'))throw Error(JSON.stringify(first));results.push({role,type,view:'index',rows:first.rows});if(role==='bibliothecaire')await capture('catalogue-final-'+type+'-index');
for(const [view,url] of [['detail','/admin/'+type+'/'+first.id],['new','/admin/'+type+'/new'],['edit','/admin/'+type+'/'+first.id+'/edit']]){await go(url);const ok=await e("!!document.querySelector("+JSON.stringify(view==='detail'?'[data-bibliographic-detail="'+type+'"]':'[data-catalogue-form="'+type+'"]')+")");if(!ok)throw Error('Vue absente '+role+' '+type+' '+view);results.push({role,type,view});if(role==='bibliothecaire')await capture('catalogue-final-'+type+'-'+view);}
await go('/admin/'+type);const property={oeuvre:'typeDocument',edition:'langue',exemplaire:'etatPhysique',contributeur:'role',contribution:'roleContributeur'}[type];const value={oeuvre:'BD',edition:'fr',exemplaire:'BON',contributeur:'AUTEUR',contribution:'AUTEUR'}[type];await e("document.querySelector('.action-filters-button').click()");await wait(()=>e("!!document.querySelector('#modal-filters [data-filter-property="+JSON.stringify(property)+"]')"));await e("(()=>{const f=document.querySelector('#modal-filters [data-filter-property="+JSON.stringify(property)+"]');const check=f.querySelector('.filter-checkbox');if(!check.checked)check.click();const select=f.querySelector('select[name$=\"[value]\"]');select.value="+JSON.stringify(value)+";select.dispatchEvent(new Event('change',{bubbles:true}));document.getElementById('modal-apply-button').click();})()");await wait(()=>e("!!document.querySelector('.cat-active')"));const filtered=await e("document.querySelectorAll('.cat-table tbody tr[data-id]').length");if(!filtered)throw Error('Filtre sans résultat '+type);results.push({role,type,view:'filter',rows:filtered});
const title=await e("document.querySelector('.cat-table tbody td a')?.textContent.trim()");const combined=new URL(await e('location.href'));combined.searchParams.set('query',title);await go(combined.href);if(!await e("document.querySelectorAll('.cat-table tbody tr[data-id]').length>0"))throw Error('Recherche et filtre '+type);
if(role==='bibliothecaire'){await c('Emulation.setDeviceMetricsOverride',{width:1024,height:768,deviceScaleFactor:1,mobile:false});await capture('catalogue-final-'+type+'-1024',1024,768);await c('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:false});await capture('catalogue-final-'+type+'-mobile',390,844);}
}}
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await go('/admin/oeuvre');const one=await e("document.querySelector('.cat-table tr[data-id]').dataset.id");const next=await e("[...document.querySelectorAll('a.page-link')].find(a=>new URL(a.href).searchParams.get('page')==='2')?.href");if(!next)throw Error('Pagination absente');await go(next);if(await e("document.querySelector('.cat-table tr[data-id]').dataset.id")===one)throw Error('Pagination inchangée');results.push({pagination:true});await go('/admin/oeuvre?vue=grille');if(!await e("document.querySelectorAll('.cat-card').length>0"))throw Error('Grille absente');results.push({grid:true});
if(erreurs.length)throw Error(JSON.stringify(erreurs));await writeFile('var/catalogue-final/browser-pages.json',JSON.stringify(results,null,2));console.log('Catalogue: '+results.length+' contrôles navigateur réussis, deux rôles, trois largeurs.');await c('Page.close');socket.close();
