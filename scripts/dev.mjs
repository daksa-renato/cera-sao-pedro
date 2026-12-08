import { spawn, spawnSync } from 'node:child_process';
const database=spawnSync('python3',['scripts/local-database.py'],{stdio:'inherit'});
if(database.status!==0)process.exit(database.status||1);
const preparation=spawnSync('php',['scripts/migrate.php'],{stdio:'inherit'});
if(preparation.status!==0)process.exit(preparation.status||1);
const php = spawn('php', ['-d','upload_max_filesize=20M','-d','post_max_size=32M','-S','127.0.0.1:8087','-t','public','public/router.php'], {stdio:'inherit'});
const viteCommand = ['node_modules/vite/bin/vite.js', ...(process.argv.includes('--preview') ? ['preview'] : [])];
const vite = spawn(process.execPath, [...viteCommand,'--configLoader','native','--host','0.0.0.0','--port','5173','--strictPort'], {stdio:'inherit'});
let stopping = false;
function stop(code=0) { if(stopping) return; stopping=true; php.kill(); vite.kill(); process.exitCode=code; }
for(const child of [php,vite]) { child.on('error', () => stop(1)); child.on('exit', code => stop(code ?? 0)); }
process.on('SIGINT',()=>stop()); process.on('SIGTERM',()=>stop());
