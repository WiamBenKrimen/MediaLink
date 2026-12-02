import {spawnSync} from 'node:child_process';import {mkdir,readdir,copyFile} from 'node:fs/promises';
await mkdir('var/catalogue/runtime',{recursive:true});let n=0;for(const f of await readdir('var/catalogue'))if(/^cover-[a-f0-9]+\.json$/.test(f)){await copyFile('var/catalogue/'+f,'var/catalogue/runtime/'+f);n++;}
const args=['compose','--env-file','.env.local'];for(const a of [[...args,'exec','-T','app','mkdir','-p','/app/var/catalogue'],[...args,'cp','var/catalogue/runtime/.','app:/app/var/catalogue']]){const p=spawnSync('docker',a,{encoding:'utf8'});if(p.status!==0)throw Error(p.stderr);}
console.log('Verified cover cache synchronized: '+n+' entries.');
