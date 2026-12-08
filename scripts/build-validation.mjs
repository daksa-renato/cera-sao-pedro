import {writeFileSync} from 'node:fs';
import {modules} from '../admin/lib/schema.js';
const fields=Object.fromEntries(Object.entries(modules).map(([key,module])=>[key,module.tabs.flatMap(tab=>tab.fields)]));
writeFileSync('public/api/fields.json',JSON.stringify(fields,null,2)+'\n');
