import {readFile,mkdir,writeFile} from 'node:fs/promises';
import {spawnSync} from 'node:child_process';
import path from 'node:path';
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

await login('bibliothecaire');await go('/admin/edition?query=Le%20petit%20prince');const edit=await e("document.querySelector('.cat-table .cat-actions a[href$=\"/edit\"]').getAttribute('href')");await go(edit);const original=await e("document.querySelector('[data-cover-url]').value");const work=await e("document.querySelector('[name=\"Edition[oeuvre]\"]').value");if(!original.startsWith('https://'))throw Error('Édition de validation sans source HTTPS');
const evidence={edit,work,original};
async function fileUpload(filename){await e("(()=>{const m=document.querySelector('[data-cover-mode]');m.value='upload';m.dispatchEvent(new Event('change',{bubbles:true}));})()");const doc=await c('DOM.getDocument');const node=await c('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'[data-cover-upload]'});await c('DOM.setFileInputFiles',{nodeId:node.nodeId,files:[filename]});await e("document.querySelector('[data-cover-upload]').dispatchEvent(new Event('change',{bubbles:true}))");}
async function save(){const n=navigations;await e("document.querySelector('form.ea-edit-form').requestSubmit()");await wait(()=>Promise.resolve(navigations>n));}
try{
 const img=await readFile('var/catalogue/petit-prince-check.jpg');const large=Buffer.concat([img,Buffer.alloc(Math.max(0,3000000-img.length))]);await writeFile('var/catalogue-final/cover-valid-3mo.jpg',large);await writeFile('var/catalogue-final/cover-invalid.jpg','<?php echo "not an image";');await writeFile('var/catalogue-final/cover-too-large.jpg',Buffer.concat([img,Buffer.alloc(5000001-img.length)]));
 await fileUpload(path.resolve('var/catalogue-final/cover-valid-3mo.jpg'));if(!await e("document.querySelector('[data-cover-preview]').src.startsWith('blob:')"))throw Error('Aperçu local absent');await save();if(!await e("!!document.querySelector('.alert-success')"))throw Error('Notification de réussite absente');await go(edit);const stored=await e("document.querySelector('[data-cover-url]').value");if(!/^\/images\/covers\/[a-f0-9]{64}\.jpg$/.test(stored))throw Error('Image non enregistrée');evidence.stored=stored;evidence.validUploadBytes=3000000;
 const before=await e("fetch("+JSON.stringify(stored)+",{cache:'no-store'}).then(async r=>({status:r.status,type:r.headers.get('content-type'),bytes:(await r.arrayBuffer()).byteLength}))");if(before.status!==200||before.bytes!==3000000)throw Error('Image non servie');
 await fileUpload(path.resolve('var/catalogue-final/cover-valid-3mo.jpg'));await save();await go(edit);if(await e("document.querySelector('[data-cover-url]').value")!==stored)throw Error('Duplication de fichier');evidence.deduplicated=true;
 const restart=spawnSync('docker',['compose','--env-file','.env.local','restart','app'],{encoding:'utf8'});if(restart.status)throw Error('Redémarrage refusé');await wait(async()=>{try{return (await fetch('http://127.0.0.1:8088'+stored,{cache:'no-store'})).status===200;}catch{return false;}},30000);const after=await(await fetch('http://127.0.0.1:8088'+stored,{cache:'no-store'})).arrayBuffer();if(after.byteLength!==3000000)throw Error('Image perdue au redémarrage');evidence.persistedAfterRestart=true;
 await go('/catalogue/'+work);if(await e("document.querySelector('.detail-cover img').getAttribute('src')")!==stored)throw Error('Couverture publique incohérente');await go('/admin/oeuvre/'+work);if(await e("document.querySelector('.bib-cover').getAttribute('src')")!==stored)throw Error('Couverture œuvre incohérente');const copy=await e("document.querySelector('#exemplaires tbody a').getAttribute('href')");await go(copy);if(await e("document.querySelector('.bib-cover').getAttribute('src')")!==stored)throw Error('Couverture exemplaire incohérente');evidence.sharedReference=true;
 for(const [name,file] of [['invalid','cover-invalid.jpg'],['size','cover-too-large.jpg']]){await go(edit);await fileUpload(path.resolve('var/catalogue-final/'+file));await save();if(!await e("!!document.querySelector('.alert-danger')"))throw Error('Erreur non signalée '+name);evidence[name+'Rejected']=true;}
 await go(edit);await e("document.querySelector('[data-cover-lookup]').click()");await wait(()=>e("!document.querySelector('[data-cover-lookup]').disabled"),20000);evidence.openLibraryMessage=await e("document.querySelector('[data-cover-message]').textContent");evidence.openLibraryLookup=await e("document.querySelector('[data-cover-mode]').value==='openlibrary'");if(evidence.openLibraryLookup){await save();await go(edit);evidence.openLibrarySaved=await e("document.querySelector('[data-cover-url]').value.startsWith('https://covers.openlibrary.org/')");if(!evidence.openLibrarySaved)throw Error('Couverture Open Library non enregistrée');}
 await go('/admin/exemplaire');await c('Browser.grantPermissions',{origin:'http://127.0.0.1:8088',permissions:['clipboardReadWrite','clipboardSanitizedWrite']});await c('Target.activateTarget',{targetId:target.id});await c('Emulation.setFocusEmulationEnabled',{enabled:true});await c('Page.bringToFront');const expected=await e("document.querySelector('[data-copy]').dataset.copy");await e("document.querySelector('[data-copy]').click()");await new Promise(r=>setTimeout(r,250));evidence.clipboard=await e('navigator.clipboard.readText()')===expected;if(!evidence.clipboard)throw Error('Copie de code-barres non fonctionnelle');
}finally{
 await go(edit);await e("(()=>{const m=document.querySelector('[data-cover-mode]');m.value='url';m.dispatchEvent(new Event('change',{bubbles:true}));document.querySelector('[data-cover-url]').value="+JSON.stringify(original)+";})()");await save();await go(edit);evidence.originalRestored=await e("document.querySelector('[data-cover-url]').value")===original;await writeFile('var/catalogue-final/browser-upload.json',JSON.stringify(evidence,null,2));console.log(JSON.stringify(evidence,null,2));await c('Page.close');socket.close();if(!evidence.originalRestored)throw Error('Restauration de la couverture initiale échouée');
}
