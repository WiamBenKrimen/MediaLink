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
for (const largeur of [1920,1440,1024,768,390]) {
    await commande('Emulation.setDeviceMetricsOverride', {width:largeur, height:1000, deviceScaleFactor:1, mobile:false});
    await commande('Page.navigate', {url:'http://127.0.0.1:8088/catalogue'});
    await evaluer("new Promise(resolve => { const attendre = () => { if (document.readyState === 'complete') { document.fonts.ready.then(() => requestAnimationFrame(() => requestAnimationFrame(resolve))); } else { setTimeout(attendre, 100); } }; attendre(); })");
    const mesures = await evaluer("({viewport:innerWidth, largeur:document.documentElement.scrollWidth, cartes:document.querySelectorAll('.document-card').length})");
    if (mesures.largeur > mesures.viewport) throw new Error('Debordement horizontal a '+largeur+' px: '+JSON.stringify(mesures));
    if (largeur < 992) {
        await evaluer("document.querySelector('.filter-trigger').click()");
        await evaluer("new Promise(resolve => setTimeout(resolve,400))");
        const ouvert = await evaluer("document.querySelector('#filtres').classList.contains('show')");
        if (!ouvert) throw new Error('Filtres inaccessibles a '+largeur+' px');
        await evaluer("bootstrap.Offcanvas.getInstance(document.querySelector('#filtres')).hide()");
        await evaluer("new Promise(resolve => setTimeout(resolve,400))");
    }
    if (largeur < 800) {
        await evaluer("document.querySelector('.menu-toggle').click()");
        if (!await evaluer("document.querySelector('.menu-toggle').getAttribute('aria-expanded')==='true'")) throw new Error('Menu mobile inaccessible');
        await evaluer("document.querySelector('.menu-toggle').click()");
    }
    const capture = await commande('Page.captureScreenshot', {format:'png', captureBeyondViewport:false});
    await writeFile('var/captures/catalogue-'+largeur+'.png', Buffer.from(capture.data,'base64'));
    console.log('Catalogue '+largeur+' px : sans debordement, '+mesures.cartes+' documents, interactions verifiees.');
}
if (erreurs.length) throw new Error('Erreurs JavaScript : '+erreurs.join(', '));
await commande('Page.close');
socket.close();