// Evita a cópia nativa de arquivos do macOS, que pode prender a preparação local.
import {build} from 'vite';
import {spawnSync} from 'node:child_process';
import {dirname,resolve,join} from 'node:path';
import {fileURLToPath} from 'node:url';
import {readdirSync,mkdirSync,readFileSync,writeFileSync} from 'node:fs';
const root=dirname(dirname(fileURLToPath(import.meta.url)));
const output=resolve(process.argv[2]||join(root,'dist'));
if(output===root||output===join(root,'public'))throw new Error('Escolha uma pasta de saída de compilação.');
const validation=spawnSync(process.execPath,['scripts/build-validation.mjs'],{cwd:root,stdio:'inherit'});
if(validation.status!==0)process.exit(validation.status||1);
await build({root,configFile:join(root,'vite.config.js'),configLoader:'native',build:{outDir:output,emptyOutDir:true,copyPublicDir:false}});
function copy(source,target){
 mkdirSync(target,{recursive:true});
 for(const item of readdirSync(source,{withFileTypes:true})){
  const from=join(source,item.name),to=join(target,item.name);
  if(item.isDirectory())copy(from,to);
  else writeFileSync(to,readFileSync(from));
 }
}
copy(join(root,'public'),output);
