import {effectsStyles,effectsScript,siteChromePhp} from '../worker/site-chrome.mjs';
import {posterFlipStyles,posterFlipScript} from '../worker/poster-flip.mjs';
// Build code only into the release script's isolated workspace.
import {mkdir,writeFile} from 'node:fs/promises';
import {join,resolve} from 'node:path';
import {renderPage,renderApplicationPage,styles,clientScript} from '../worker/ui.mjs';
import {membersStyles} from '../worker/members-ui.mjs';
if(!process.argv[2]) throw Error('Temporary bundle directory required');
const out=resolve(process.argv[2]);
await mkdir(join(out,'public/apply'),{recursive:true});
await mkdir(join(out,'app'),{recursive:true});
const token='__ICU_ADMIN_CSRF__';
const admin=renderPage({admin:true,csrfToken:token});
const header="'Content-Type':'application/json'";
if(admin.split(token).length!==2||!clientScript.includes(header))throw Error('Frontend contract changed');
const files={
  'public/index.html':renderPage(), 'public/apply/index.html':renderApplicationPage(),
  'app/site-chrome.php':siteChromePhp,
  'public/site-effects.css':effectsStyles,'public/site-effects.js':effectsScript,
  'public/poster-flip.css':posterFlipStyles,'public/poster-flip.js':posterFlipScript,
  'public/style.css':styles,'public/members.css':membersStyles,
  'public/app.js':clientScript.replace(header,header+", 'X-CSRF-Token':document.body.dataset.csrf||''"),
  'app/admin-template.html':admin
};
for(const [p,value] of Object.entries(files))await writeFile(join(out,p),value);
