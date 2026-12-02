import {spawn} from 'node:child_process';
import {createWriteStream} from 'node:fs';
import {mkdir,readFile,writeFile,stat} from 'node:fs/promises';
import {createHash} from 'node:crypto';
await mkdir('var/catalogue',{recursive:true});
const file='var/catalogue/backup-'+new Date().toISOString().replaceAll(':','-')+'.sql';
const output=createWriteStream(file,{mode:0o600});
const args=['compose','--env-file','.env.local','exec','-T','database','sh','-c','MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --routines --triggers --hex-blob --no-tablespaces mediatheque_db'];
const child=spawn('docker',args,{stdio:['ignore','pipe','pipe']});let errors='';child.stdout.pipe(output);child.stderr.on('data',b=>errors+=b);
await new Promise((resolve,reject)=>{child.on('error',reject);child.on('close',c=>c===0?resolve():reject(Error(errors)));});
if(!output.closed)await new Promise(r=>output.on('close',r));
const bytes=await readFile(file);if(bytes.length<1000||!bytes.toString().includes('Dump completed'))throw Error('Incomplete dump');
const sha256=createHash('sha256').update(bytes).digest('hex');
await writeFile(file+'.sha256',sha256+'\n');console.log(JSON.stringify({file,bytes:bytes.length,sha256}));

// /app/var is a named Docker volume, so host backups must be copied explicitly.
for(const a of [['compose','--env-file','.env.local','exec','-T','app','mkdir','-p','/app/var/catalogue'],['compose','--env-file','.env.local','cp',file,'app:/app/'+file],['compose','--env-file','.env.local','cp',file+'.sha256','app:/app/'+file+'.sha256']]) {
 const p=spawn('docker',a,{stdio:['ignore','ignore','pipe']});let error='';p.stderr.on('data',b=>error+=b);await new Promise((ok,ko)=>{p.on('error',ko);p.on('close',c=>c===0?ok():ko(Error(error)));});
}
