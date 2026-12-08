import assert from 'node:assert/strict';
import {loadApp} from '../cms/load-app.js';
const app={default:()=>null};
assert.equal(await loadApp(()=>Promise.resolve(app)),app);
await assert.rejects(loadApp(()=>Promise.reject(new Error('Arquivo indisponível'))),/Arquivo indisponível/);
await assert.rejects(loadApp(()=>new Promise(()=>{}),10),/demorou mais que o esperado/);
console.log('✓ Abertura normal, falha de arquivo e tempo máximo sem carregamento infinito.');
