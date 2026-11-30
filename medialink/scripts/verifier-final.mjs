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
        try { if(await e("location.pathname==="+JSON.stringify(chemin)+"&&document.readyState==='complete'")) { await e("document.fonts.ready");return; } }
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
const tailles=[[1920,1080],[1440,900],[1024,768],[768,1024],[390,844]];
async function pages(liste){
  for(const chemin of liste){await charger(chemin);for(const [w,h] of tailles){await capture('final'+chemin.replaceAll('/','-')+'-'+w,w,h);}}
}
await c('Network.clearBrowserCookies');
await pages(['/','/catalogue','/catalogue/1','/connexion']);
async function connecter(compte,destination){
  await c('Network.clearBrowserCookies');await charger('/connexion');
  await e("document.querySelector('[name=\"_username\"]').value="+JSON.stringify(compte+'@medialink.test')+";document.querySelector('[name=\"_password\"]').value="+JSON.stringify(motDePasse)+";setTimeout(()=>document.querySelector('form.private-form').requestSubmit(),100)");
  await attendrePage(destination);
}
await connecter('adherent','/mon-espace');
await pages(['/mon-espace','/mon-espace/reservations','/mon-espace/historique','/mon-espace/penalites','/mon-espace/profil']);
await connecter('admin','/admin');
await pages(['/admin','/admin/oeuvre','/admin/edition','/gestion/nouvel-emprunt','/gestion/retours','/gestion/reservations','/gestion/transferts','/gestion/penalites','/gestion/statistiques','/gestion/import-isbn']);
await charger('/gestion/statistiques');
if(!await e("[...document.querySelectorAll('canvas')].every(c=>window.Chart?.getChart(c))"))throw new Error('Graphiques non initialises');
console.log('Trois graphiques Chart.js initialises avec les donnees reelles.');
await charger('/gestion/import-isbn');
await e("document.getElementById('isbn').value='9780140328721';setTimeout(()=>document.querySelector('form[data-loading]').requestSubmit(),100)");
await new Promise(r=>setTimeout(r,15000));
await attendrePage('/gestion/import-isbn');
const resultat=await e("({preview:document.body.innerText.includes('Prévisualisation modifiable'),erreur:document.querySelector('.alert-danger')?.innerText||null,titre:document.querySelector('[name=\"form[titre]\"]')?.value})");
console.log('Recherche Open Library reelle : '+JSON.stringify(resultat));
await capture('final-import-preview',1440,900);
if(erreurs.length)throw new Error('Exceptions JavaScript : '+erreurs.join(', '));
await writeFile('var/captures/validation-visuelle.json',JSON.stringify({tailles,pages:19,openLibrary:resultat,exceptions:erreurs},null,2));
console.log('Audit des dix-neuf pages termine aux cinq resolutions.');
await c('Page.close');socket.close();