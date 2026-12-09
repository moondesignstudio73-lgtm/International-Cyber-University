import {test} from 'node:test';
import assert from 'node:assert/strict';
import {mkdtempSync,readFileSync,rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {execFileSync} from 'node:child_process';
import {renderPage,renderApplicationPage} from '../worker/ui.mjs';
const root=fileURLToPath(new URL('../',import.meta.url));
const policy=/<meta\b[^>]*name=["']referrer["'][^>]*>/gi;
function checkedHead(html){
  const head=html.match(/<head\b[^>]*>([\s\S]*?)<\/head>/i)?.[1];assert.ok(head,'Rendered head exists');
  const tags=head.match(policy)||[];assert.equal(tags.length,1);assert.match(tags[0],/content=["']same-origin["']/i);
  const resource=head.search(/<(?:link|script)\b/i);assert.ok(resource<0||head.indexOf(tags[0])<resource);
}
test('Admin referrer policy survives actual code-only release rendering',()=>{
  const admin=renderPage({admin:true,csrfToken:'__ICU_ADMIN_CSRF__'});checkedHead(admin);
  const normalized=value=>value.replaceAll('\r\n','\n').replace(/\n$/,'');
  assert.equal(normalized(readFileSync(join(root,'ivy/app/admin-template.html'),'utf8')),normalized(admin),'Checked-in admin template matches its actual generator');
  const prefix=join(tmpdir(),'icu26-form-render-'),dir=mkdtempSync(prefix);
  try{execFileSync(process.execPath,[join(root,'scripts/ivyro-render.mjs'),dir],{cwd:root,stdio:'pipe'});const emitted=readFileSync(join(dir,'app/admin-template.html'),'utf8');assert.equal(emitted,admin);checkedHead(emitted);}
  finally{assert.ok(resolve(dir).startsWith(resolve(prefix)));rmSync(dir,{recursive:true,force:true});}
});
test('The admin-specific referrer change does not alter public page policy',()=>{
  assert.equal((renderPage().match(policy)||[]).length,0);
  assert.equal((renderApplicationPage().match(policy)||[]).length,0);
});
