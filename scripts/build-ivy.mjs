import {effectsStyles,effectsScript,siteChromePhp} from '../worker/site-chrome.mjs';
import {mkdir,writeFile,copyFile} from 'node:fs/promises';
import {renderPage,renderApplicationPage,styles,clientScript} from '../worker/ui.mjs';
import {membersStyles} from '../worker/members-ui.mjs';
const root=new URL('../ivy/',import.meta.url);
const file=(p)=>new URL(p,root);
await mkdir(file('public/apply'),{recursive:true});
await mkdir(file('app'),{recursive:true});
await writeFile(file('public/index.html'),renderPage());
await writeFile(file('public/apply/index.html'),renderApplicationPage());
await writeFile(file('public/style.css'),styles);
await writeFile(file('public/site-effects.css'),effectsStyles);
await writeFile(file('public/site-effects.js'),effectsScript);
await writeFile(file('app/site-chrome.php'),siteChromePhp);
await writeFile(file('public/members.css'),membersStyles);
const csrfPattern="'Content-Type':'application/json'";
if(!clientScript.includes(csrfPattern)) throw new Error('Frontend API integration changed');
const js=clientScript.replace(csrfPattern,csrfPattern+", 'X-CSRF-Token':document.body.dataset.csrf||''");
await writeFile(file('public/app.js'),js);
const admin=renderPage({admin:true,csrfToken:'__ICU_ADMIN_CSRF__'});
if(!admin.includes('__ICU_ADMIN_CSRF__'))throw new Error('Admin token slot is missing');
await writeFile(file('app/admin-template.html'),admin);
await copyFile(new URL('../assets/poster.webp',import.meta.url),file('public/poster.webp'));

await copyFile(new URL('../assets/gjcu-logo.png',import.meta.url),file('public/gjcu-logo.png'));

await copyFile(new URL('../assets/site-cursor.svg',import.meta.url),file('public/site-cursor.svg'));
