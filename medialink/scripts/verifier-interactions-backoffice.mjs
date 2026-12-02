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
await c('Emulation.setFocusEmulationEnabled',{enabled:true});await c('Page.bringToFront');await login('admin');const results=[];function check(ok,name,detail={}){if(!ok)throw Error(name+JSON.stringify(detail));results.push({name,...detail});}
await go('/admin/edition?query=Gandahar');const scroller=await e("(()=>{const s=document.querySelector('.cat-table-scroll');s.scrollTop=100;const h=s.querySelector('th').getBoundingClientRect();return {top:h.top,container:s.getBoundingClientRect().top,scroll:s.scrollTop};})()");
console.log('Checking sticky header');await go('/admin/edition');await e("document.querySelector('.cat-table-scroll').scrollTop=250");await new Promise(ok=>setTimeout(ok,200));const sticky=await e("(()=>{const s=document.querySelector('.cat-table-scroll');return {top:s.querySelector('th').getBoundingClientRect().top,container:s.getBoundingClientRect().top,scroll:s.scrollTop};})()");check(sticky.scroll>0&&Math.abs(sticky.top-sticky.container)<3,'sticky-header',sticky);
console.log('Checking double submit');const edit=await e("document.querySelector('.cat-table tbody [aria-label=\"Modifier la fiche\"]').href");await go(edit);await e("(()=>{const iframe=document.createElement('iframe');iframe.name='ml-save-proof';iframe.hidden=true;document.body.append(iframe);document.querySelector('form.ea-edit-form').target=iframe.name;})()");let post;
const handler=socket.onmessage;socket.onmessage=event=>{const m=JSON.parse(event.data);if(m.method==='Fetch.requestPaused'){if(m.params.request.method==='POST'){if(post)throw Error('Deux POST sortants');post=m.params;}else c('Fetch.continueRequest',{requestId:m.params.requestId});}handler(event);};await c('Fetch.enable',{patterns:[{urlPattern:'*://127.0.0.1:8088/admin/edition/*/edit',requestStage:'Request'}]});
const submissions=await e("(()=>{const f=document.querySelector('form.ea-edit-form'),b=document.querySelector('.action-saveAndReturn');if(!b)throw Error('Bouton de sauvegarde absent');window.__submits=[];document.addEventListener('submit',e=>window.__submits.push(e.defaultPrevented));setTimeout(()=>{f.requestSubmit(b);f.requestSubmit(b);},100);return {name:b.name,value:b.value};})()");await wait(()=>Promise.resolve(!!post));submissions.submits=await e('window.__submits');check(JSON.stringify(submissions.submits)==='[false,true]','double-submit-prevented',submissions);await new Promise(ok=>setTimeout(ok,100));const busy=await e("({busy:document.querySelector('form.ea-edit-form').getAttribute('aria-busy'),disabled:document.querySelector('.action-saveAndReturn').disabled,spinner:!!document.querySelector('.action-saveAndReturn .ml-submit-spinner')})");check(busy.busy==='true'&&busy.disabled&&busy.spinner,'loading-while-pending',busy);const body=post.request.postData||'';check(body.includes(submissions.name)&&body.includes(submissions.value),'submitter-value-preserved');await c('Fetch.continueRequest',{requestId:post.requestId});await wait(()=>e("!!document.querySelector('iframe').contentDocument?.querySelector('[data-toast-kind=success]')"));await c('Fetch.disable');socket.onmessage=handler;check(true,'save-completes-after-loading');await go(edit);const n=navigations;await e("setTimeout(()=>document.querySelector('form.ea-edit-form').requestSubmit(),100)");await wait(()=>Promise.resolve(navigations>n));await wait(()=>e("!!document.querySelector('[data-toast-kind=success]')"));
await c('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:false});const toast=await e("(()=>{const t=document.querySelector('[data-toast]'),r=t.getBoundingClientRect(),h=document.querySelector('.ml-admin-topbar').getBoundingClientRect();return {left:r.left,right:r.right,top:r.top,bottom:h.bottom};})()");check(toast.left>=0&&toast.right<=390&&toast.top>toast.bottom,'mobile-toast-position',toast);await capture('modernisation-toast-mobile',390,844);
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await go('/gestion/emprunts');await e("document.querySelector('[data-operation-dialog]').click()");let confirmations=0;const before=navigations,handler2=socket.onmessage;socket.onmessage=event=>{const m=JSON.parse(event.data);if(m.method==='Page.javascriptDialogOpening'){confirmations++;c('Page.handleJavaScriptDialog',{accept:false});}handler2(event);};await e("document.querySelector('dialog[open] .return-form button').click()");await wait(()=>Promise.resolve(confirmations===1));check(navigations===before&&await e("!document.querySelector('dialog[open] .return-form').getAttribute('aria-busy')"),'cancelled-return-stays-idle');socket.onmessage=handler2;check(!erreurs.length,'no-js-errors',{errors:erreurs});await writeFile('var/modernisation/interactions.json',JSON.stringify(results,null,2));console.log(JSON.stringify({checks:results.length}));await c('Page.close');socket.close();