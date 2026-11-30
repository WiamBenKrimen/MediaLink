import { mkdir, writeFile } from 'node:fs/promises';
const base = 'http://127.0.0.1:9223';
const target = await (await fetch(base + '/json/new?about:blank', { method: 'PUT' })).json();
const socket = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
let id = 0;
const pending = new Map();
const erreurs = [];
socket.onmessage = ({data}) => {
    const message = JSON.parse(data);
    if (message.method === 'Runtime.exceptionThrown') erreurs.push(message.params.exceptionDetails.text);
    if (message.id && pending.has(message.id)) {
        const {resolve, reject} = pending.get(message.id);
        pending.delete(message.id);
        message.error ? reject(new Error(JSON.stringify(message.error))) : resolve(message.result);
    }
};
function commande(method, params = {}) {
    return new Promise((resolve, reject) => {
        const identifiant = ++id;
        pending.set(identifiant, {resolve, reject});
        socket.send(JSON.stringify({id:identifiant, method, params}));
    });
}
async function evaluer(expression) {
    const resultat = await commande('Runtime.evaluate', {expression, returnByValue:true, awaitPromise:true});
    if (resultat.exceptionDetails) throw new Error(JSON.stringify(resultat.exceptionDetails));
    return resultat.result.value;
}
await commande('Page.enable');
await commande('Runtime.enable');
await mkdir('var/captures', {recursive:true});
for (const [largeur, hauteur] of [[1440,900],[390,844],[768,1024]]) {
    await commande('Emulation.setDeviceMetricsOverride', {width:largeur,height:hauteur,deviceScaleFactor:1,mobile:false});
    await commande('Page.navigate', {url:'http://127.0.0.1:8088/'});
    await evaluer("new Promise(resolve => { const attendre=()=>document.readyState==='complete'?document.fonts.ready.then(()=>requestAnimationFrame(()=>requestAnimationFrame(resolve))):setTimeout(attendre,100); attendre(); })");
    const mesures=await evaluer("(() => { const hero=document.querySelector('.home-hero');const rectangle=hero.getBoundingClientRect();const selecteurs=['h1','.home-hero-content > p','.home-search','.hero-shortcuts'];return {viewport:innerWidth,largeur:document.documentElement.scrollWidth,fond:getComputedStyle(hero).backgroundImage,superposes:selecteurs.every(s=>{const r=hero.querySelector(s).getBoundingClientRect();return r.top>=rectangle.top&&r.bottom<=rectangle.bottom&&r.left>=0&&r.right<=innerWidth;}),chevauchement:rectangle.bottom-document.querySelector('#acquisitions').getBoundingClientRect().top,raccourcis:document.querySelectorAll('.hero-shortcuts a').length,acquisitions:document.querySelectorAll('#acquisitions .document-card').length,populaires:document.querySelectorAll('#populaires .document-card').length,navigationFixe:getComputedStyle(document.querySelector('.site-header')).position};})()");
    if(mesures.largeur>largeur||!mesures.superposes||Math.abs(mesures.chevauchement-65)>2||mesures.raccourcis!==4||mesures.acquisitions!==5||mesures.navigationFixe!=='fixed'||mesures.fond==='none')throw new Error(JSON.stringify(mesures));
    if(largeur<800){
        await evaluer("document.querySelector('.menu-toggle').click()");
        if(!await evaluer("document.querySelector('.menu-toggle').getAttribute('aria-expanded')==='true'"))throw new Error('Menu inaccessible');
        await evaluer("document.querySelector('.menu-toggle').click()");
    }
    const capture=await commande('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
    await writeFile('var/captures/accueil-'+largeur+'.png',Buffer.from(capture.data,'base64'));
    await evaluer("document.querySelectorAll('img[loading]').forEach(img=>img.loading='eager')");
    const images=await evaluer("Promise.all(Array.from(document.images).map(img=>img.decode().then(()=>({src:img.getAttribute('src'),ok:img.naturalWidth>0})).catch(()=>({src:img.getAttribute('src'),ok:false}))))");
    if(images.some(img=>!img.ok))throw new Error('Images non chargees: '+JSON.stringify(images));
    const fondCharge=await evaluer("new Promise(resolve=>{const img=new Image();img.onload=()=>resolve(true);img.onerror=()=>resolve(false);img.src=getComputedStyle(document.querySelector('.home-hero')).backgroundImage.slice(5,-2)})");
    if(!fondCharge)throw new Error('Photographie du hero non chargee');
    if(largeur===1440){
        const dimensions=await commande('Page.getLayoutMetrics');
        const pleine=await commande('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width:largeur,height:dimensions.cssContentSize.height,scale:1}});
        await writeFile('var/captures/accueil-complet-1440.png',Buffer.from(pleine.data,'base64'));
    }
    console.log('Accueil '+largeur+' x '+hauteur+' : hero superpose, chevauchement 65 px, navigation fixe, images et debordements verifies.');
}
const liens=await evaluer("Array.from(new Set(Array.from(document.querySelectorAll('main a[href], header a[href], footer a[href]')).map(a=>a.href))).filter(url=>url.startsWith(location.origin))");
for(const lien of liens){
    const reponse=await fetch(lien);
    if(!reponse.ok)throw new Error('Lien invalide '+lien+': '+reponse.status);
}
await evaluer("document.querySelector('#recherche-accueil').value='jardins';document.querySelector('.home-search').requestSubmit()");
await evaluer("new Promise(resolve=>{const verifier=()=>location.pathname==='/catalogue'&&document.readyState==='complete'?resolve():setTimeout(verifier,100);verifier()})");
if(!await evaluer("location.search.includes('q=jardins')&&document.querySelector('.document-card')!==null"))throw new Error('Recherche du hero non fonctionnelle');
if(erreurs.length)throw new Error('Erreurs JavaScript: '+erreurs.join(', '));
console.log('Recherche du hero et '+liens.length+' liens locaux verifies ; aucune exception JavaScript.');
await commande('Page.close');
socket.close();