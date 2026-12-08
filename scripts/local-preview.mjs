// Prepara a versão atual antes de abrir o servidor de navegação local.
import {spawn,spawnSync} from 'node:child_process';
import {mkdtempSync,readdirSync,mkdirSync,readFileSync,writeFileSync,renameSync,rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
const projectRoot=dirname(dirname(fileURLToPath(import.meta.url)));
process.chdir(projectRoot);
const staging=mkdtempSync(join(tmpdir(),'sao-pedro-preview-'));
function run(args){const result=spawnSync(process.execPath,args,{stdio:'inherit'});if(result.error)throw result.error;if(result.status!==0)throw new Error('Não foi possível preparar a versão atual do site.');}
try{
 run(['scripts/build-local.mjs',staging]);
 function copy(directory,relative=''){
  for(const file of readdirSync(directory,{withFileTypes:true})){
   const next=join(relative,file.name),source=join(directory,file.name),target=join(projectRoot,'dist',next);
   if(file.isDirectory()){mkdirSync(target,{recursive:true});copy(source,next);}
   else if(next!=='index.html'){mkdirSync(dirname(target),{recursive:true});writeFileSync(target,readFileSync(source));}
  }
 }
 copy(staging);
 // Os arquivos anteriores ficam disponíveis para abas abertas. O índice muda por último.
 writeFileSync('dist/index.next.html',readFileSync(join(staging,'index.html')));
 renameSync('dist/index.next.html','dist/index.html');
}catch(error){console.error(error.message);process.exitCode=1;}
finally{rmSync(staging,{recursive:true,force:true});}
if(!process.exitCode){
 const server=spawn(process.execPath,['scripts/dev.mjs','--preview'],{stdio:'inherit'});
 for(const signal of ['SIGINT','SIGTERM'])process.on(signal,()=>server.kill(signal));
 server.on('error',error=>{console.error(error.message);process.exitCode=1;});
 server.on('exit',code=>{process.exitCode=code??0;});
}
