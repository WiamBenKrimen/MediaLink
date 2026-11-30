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
const pause=ms=>new Promise(r=>setTimeout(r,ms));
function verifier(valeur,message){if(!valeur)throw new Error(message);console.log('OK : '+message);}
async function ouvrir(compte){
 await c('Network.clearBrowserCookies');await charger('/connexion');
 await e("localStorage.removeItem('medialink.admin.sidebar.compact');document.querySelector('[name=\"_username\"]').value="+JSON.stringify(compte+'@medialink.test')+";document.querySelector('[name=\"_password\"]').value="+JSON.stringify(motDePasse)+";setTimeout(()=>document.querySelector('form.private-form').requestSubmit(),100)");
 await attendrePage('/admin');await c('Page.bringToFront');await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});await pause(250);
}
async function shot(nom,w=1440,h=900){
 await c('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:false});await pause(300);await e('document.fonts.ready');
 const tailles=await e('({document:document.documentElement.scrollWidth,viewport:innerWidth})');
 verifier(tailles.document<=tailles.viewport,'Aucun debordement '+nom);
 const s=await c('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
 await writeFile('var/captures/sidebar-'+nom+'.png',Buffer.from(s.data,'base64'));
}
async function touche(key,code=key,v=0,modifiers=0){
 await c('Input.dispatchKeyEvent',{type:'keyDown',key,code,windowsVirtualKeyCode:v,modifiers,...(key==='Enter'?{text:'\r'}:{})});
 await c('Input.dispatchKeyEvent',{type:'keyUp',key,code,windowsVirtualKeyCode:v,modifiers,...(key==='Enter'?{text:'\r'}:{})});
 await pause(220);
}
await mkdir('var/captures',{recursive:true});await c('Page.enable');await c('Runtime.enable');await c('Network.enable');
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
await ouvrir('admin');
verifier(await e("document.querySelectorAll('.ml-sidebar-nav > a,.ml-sidebar-nav > section').length")===6,'Six entrees au premier niveau administrateur');
verifier(await e("document.querySelectorAll('[data-sidebar-toggle][aria-expanded=true]').length")===0,'Tous les groupes fermes au tableau de bord');
await e("document.getElementById('ml-toggle-catalogue').click()");
verifier(await e("document.getElementById('ml-toggle-catalogue').getAttribute('aria-expanded')")==='true','Ouverture au clic');
await e("document.getElementById('ml-toggle-circulation').focus()");await touche('Enter','Enter',13);
verifier(await e("document.querySelectorAll('[data-sidebar-toggle][aria-expanded=true]').length===1&&document.getElementById('ml-toggle-circulation').getAttribute('aria-expanded')==='true'"),'Un seul groupe ouvert et activation clavier');
await charger('/gestion/reservations');
verifier(await e("document.querySelector('[data-sidebar-group=circulation] [aria-expanded=true]')!==null&&document.querySelector('.ml-nav-submenu [aria-current=page]').textContent.trim()==='Réservations'"),'Groupe et page actifs sur les pages de gestion');
await c('Page.reload');await pause(600);await attendrePage('/gestion/reservations');
verifier(await e("document.getElementById('ml-toggle-circulation').getAttribute('aria-expanded')==='true'"),'Groupe actif conserve apres actualisation');
await charger('/admin/oeuvre/new');
verifier(await e("document.getElementById('ml-toggle-catalogue').getAttribute('aria-expanded')==='true'"),'Groupe catalogue actif sur un formulaire CRUD');
await charger('/admin');
await e("document.querySelector('[data-sidebar-collapse]').click()");await pause(250);
verifier(await e("Math.round(document.querySelector('.sidebar-wrapper').getBoundingClientRect().width)===70"),'Sidebar reduite a 70 px');
await e("document.getElementById('ml-toggle-catalogue').focus()");
verifier(await e("!document.getElementById('ml-sidebar-tooltip').hidden&&document.getElementById('ml-toggle-catalogue').hasAttribute('aria-describedby')"),'Infobulle accessible au clavier');
await shot('compact');
await touche('Escape','Escape',27);
verifier(await e("document.getElementById('ml-sidebar-tooltip').hidden"),'Echap ferme l infobulle');
await e("document.getElementById('ml-toggle-catalogue').click()");await pause(250);
verifier(await e("!document.body.classList.contains('ml-sidebar-compact')&&document.getElementById('ml-toggle-catalogue').getAttribute('aria-expanded')==='true'"),'Clic sur icone developpe le groupe');
await charger('/admin');
const liens=await e("[...document.querySelectorAll('.ml-sidebar a[href]')].map(a=>({label:a.textContent.trim(),url:a.href}))");
for(const lien of liens){
 const statut=await e("fetch("+JSON.stringify(lien.url)+",{credentials:'same-origin'}).then(r=>r.status)");
 verifier(statut===200,'Lien reel '+lien.label);
}
for(const chemin of ['/admin','/gestion/reservations']){
 await charger(chemin);
 for(const [w,h]of [[1920,1080],[1440,900],[1024,768],[768,1024],[390,844]])await shot(chemin.replaceAll('/','-')+'-'+w,w,h);
}
await e("document.querySelector('[data-sidebar-open]').click()");await pause(250);
verifier(await e("document.getElementById('ml-admin-sidebar').getAttribute('role')==='dialog'&&document.getElementById('ml-admin-sidebar').getAttribute('aria-modal')==='true'"),'Offcanvas mobile modal accessible');
await shot('mobile-ouvert',390,844);
await e("document.querySelector('.ml-sidebar-footer button').focus()");await touche('Tab','Tab',9);
verifier(await e("document.activeElement===document.querySelector('.ml-sidebar-brand')"),'Focus clavier retenu dans le panneau');
await touche('Escape','Escape',27);
verifier(await e("!document.body.classList.contains('ml-sidebar-mobile-open')&&document.getElementById('ml-admin-sidebar').inert&&document.activeElement.matches('[data-sidebar-open]')"),'Echap ferme le panneau et rend le focus');
await e("document.querySelector('[data-sidebar-open]').click()");await pause(220);await e("document.querySelector('[data-sidebar-backdrop]').click()");
verifier(await e("!document.body.classList.contains('ml-sidebar-mobile-open')"),'Fermeture par le fond du panneau');
await c('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
await ouvrir('bibliothecaire');
verifier(await e("document.querySelector('[data-sidebar-group=administration]')===null&&!document.querySelector('.ml-sidebar').textContent.includes('Formules d’abonnement')"),'Menus interdits absents pour le bibliothecaire');
verifier(await e("fetch('/admin/utilisateur').then(r=>r.status)")===403,'Permission serveur utilisateurs conservee');
await shot('bibliothecaire');
await charger('/gestion/transferts');
verifier(await e("document.getElementById('ml-toggle-circulation').getAttribute('aria-expanded')==='true'"),'Navigation commune bibliothecaire');
await shot('bibliothecaire-gestion');
verifier(erreurs.length===0,'Aucune exception JavaScript : '+erreurs.join(', '));
await writeFile('var/captures/validation-sidebar.json',JSON.stringify({groupesAdmin:6,liens:liens.length,mobile:true,clavier:true,permissions:true,exceptions:erreurs},null,2));
await c('Page.close');socket.close();
console.log('Sidebar validee sur EasyAdmin et gestion, deux roles, cinq resolutions.');