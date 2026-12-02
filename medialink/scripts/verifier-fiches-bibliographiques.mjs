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

await c('Network.clearBrowserCookies');await charger('/connexion');await e("document.querySelector('[name=\"_username\"]').value='bibliothecaire@medialink.test';document.querySelector('[name=\"_password\"]').value="+JSON.stringify(motDePasse)+";setTimeout(()=>document.querySelector('form.private-form').requestSubmit(),100)");await attendrePage('/admin');
await charger('/admin/oeuvre/600');const links=await e("({edition:document.querySelector('#editions tbody a').getAttribute('href'),exemplaire:document.querySelector('#exemplaires tbody a').getAttribute('href'),contributeur:document.querySelector('#contributeurs tbody a').getAttribute('href')})");
const result=[];for(const [kind,url] of Object.entries({oeuvre:'/admin/oeuvre/600',...links})){await charger(new URL(url,'http://127.0.0.1:8088').pathname);const state=await e("({type:document.querySelector('[data-bibliographic-detail]')?.dataset.bibliographicDetail,title:document.querySelector('.bib-hero h1')?.textContent,sections:document.querySelectorAll('.bib-section').length,cover:document.querySelector('.bib-cover')?.getAttribute('src'),sidebar:!!document.querySelector('#ml-admin-sidebar')})");if(state.type!==kind||!state.sidebar)throw Error(JSON.stringify(state));result.push(state);await e("Promise.race([document.querySelector('.bib-cover')?.decode().catch(()=>null),new Promise(r=>setTimeout(r,35000))])");await capture('fiche-'+kind);const checked=await e("Promise.all([...document.querySelectorAll('.bib-dossier a[href]')].map(a=>a.getAttribute('href')).filter(u=>u.startsWith('/')).slice(0,18).map(async u=>({url:u,status:(await fetch(u)).status})))");if(checked.some(r=>r.status!==200))throw Error(JSON.stringify(checked));}
await charger('/admin/oeuvre/600');await capture('fiche-oeuvre-mobile',390,844);await writeFile('var/catalogue/fiches-browser.json',JSON.stringify(result,null,2));console.log(JSON.stringify(result));await c('Page.close');socket.close();
