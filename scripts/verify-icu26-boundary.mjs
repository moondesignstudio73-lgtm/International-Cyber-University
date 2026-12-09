#!/usr/bin/env node
// No credentials and no SFTP client: prepare harmless probes, then verify the
// files delivered through the already-approved university26 SFTP connection.
import {createHash, randomBytes} from 'node:crypto';
import * as fs from 'node:fs/promises';
import path from 'node:path';
import http from 'node:http';
import https from 'node:https';
import {fileURLToPath} from 'node:url';

export const ORIGIN='https://university26.ivyro.net';
export const GUARD='Options -Indexes\nRequire all denied\n';
export const GUARD_SHA=sha256(GUARD);
const HOST='university26.ivyro.net';
const MAX_AGE=3600;
const REPO=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
const CHECKS={http_control:200,https_control:200,http_app:403,https_app:403,http_private:403,https_private:403,
  http_app_php:403,https_app_php:403,http_private_php:403,https_private_php:403};
const same=(a,b)=>process.platform==='win32'?a.toLowerCase()===b.toLowerCase():a===b;
const inside=(a,b)=>same(a,b)||same(a.slice(0,b.length+1),b+path.sep);
function must(value,message){if(!value)throw new Error(message);}
export function sha256(bytes){return createHash('sha256').update(bytes).digest('hex');}
export function fingerprint(root){return sha256(`icu26-guarded-layout-v1\n${root}\n${root}/app\n${root}/private\n${GUARD_SHA}\n`);}
function names(nonce){return {control:`icu26-boundary-${nonce}.txt`,probe:`icu26-preflight-${nonce}.php`,canary:`icu26-canary-${nonce}.txt`,phpCanary:`icu26-canary-${nonce}.php`};}
function control(nonce){return `ICU26 boundary control ${nonce}\n`;}
function canary(nonce){return `ICU26 boundary canary ${nonce}\n`;}
function phpCanary(nonce){return `<?php echo 'ICU26 boundary php ${nonce}';\n`;}

// This temporary endpoint reads only the newly staged guards/control/canaries.
// It never reads configuration, sessions, member data or PHP environment values.
export function probePhp(manifest){
  const {nonce,expires_at}=manifest, n=names(nonce);
  return `<?php
declare(strict_types=1);
ini_set('display_errors','0');ini_set('log_errors','0');
header('Cache-Control: private, no-store');header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
$nonce='${nonce}';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'||time()>${expires_at}||
 !hash_equals($nonce,(string)($_SERVER['HTTP_X_ICU26_BOUNDARY']??''))){http_response_code(404);exit;}
try{
 if(strtolower((string)($_SERVER['HTTP_HOST']??''))!=='university26.ivyro.net'||
  (!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)&&(int)($_SERVER['SERVER_PORT']??0)!==443))throw new RuntimeException();
 $rawRoot=(string)($_SERVER['DOCUMENT_ROOT']??'');$root=realpath($rawRoot);
 if($root===false||rtrim($rawRoot,'/')!==$root||is_link($rawRoot)||$root!==__DIR__||is_link(__DIR__)||!is_dir($root))throw new RuntimeException();
 $app=$root.'/app';$private=$root.'/private';$guard="Options -Indexes\\nRequire all denied\\n";
 foreach([$app,$private] as $dir){
  if(realpath($dir)!==$dir||is_link($dir)||!is_dir($dir)||!is_readable($dir)||!is_writable($dir))throw new RuntimeException();
  if($dir===$private&&(fileperms($dir)&0077)!==0)throw new RuntimeException();
  // Check this site's complete path through DOCUMENT_ROOT, inclusive. Hosting
  // ancestors above it may intentionally be outside PHP's open_basedir scope.
  for($part=$dir;;$part=dirname($part)){
   if($part!==$root&&strpos($part,$root.'/')!==0)throw new RuntimeException();
   $mode=fileperms($part);if($mode===false||($mode&0022)!==0)throw new RuntimeException();
   if($part===$root)break;
  }
  $file=$dir.'/.htaccess';$mode=fileperms($file);
  if($mode===false||is_link($file)||!is_file($file)||!is_readable($file)||($mode&0022)!==0||file_get_contents($file)!==$guard)throw new RuntimeException();
  foreach(['${n.canary}'=>'${sha256(canary(nonce))}','${n.phpCanary}'=>'${sha256(phpCanary(nonce))}'] as $name=>$hash){
   $file=$dir.'/'.$name;$mode=fileperms($file);
   if($mode===false||is_link($file)||!is_file($file)||!is_readable($file)||($mode&0022)!==0||hash_file('sha256',$file)!==$hash)throw new RuntimeException();
  }
 }
 $file=$root.'/${n.control}';
 if(is_link($file)||!is_file($file)||file_get_contents($file)!=="ICU26 boundary control ${nonce}\\n")throw new RuntimeException();
 $guardHash=hash('sha256',$guard);
 $layout=hash('sha256',"icu26-guarded-layout-v1\\n".$root."\\n".$app."\\n".$private."\\n".$guardHash."\\n");
 echo json_encode(['version'=>1,'nonce'=>$nonce,'document_root'=>$root,'app_dir'=>$app,'private_dir'=>$private,
  'guard_sha256'=>$guardHash,'layout_sha256'=>$layout,'app_canary_sha256'=>hash_file('sha256',$app.'/${n.canary}'),
  'private_canary_sha256'=>hash_file('sha256',$private.'/${n.canary}'),
  'app_php_canary_sha256'=>hash_file('sha256',$app.'/${n.phpCanary}'),
  'private_php_canary_sha256'=>hash_file('sha256',$private.'/${n.phpCanary}')],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}catch(Throwable $error){http_response_code(503);echo '{"ready":false}';}
`;
}

async function newOutput(requested){
  const target=path.resolve(requested), parent=path.dirname(target), canonical=await fs.realpath(parent);
  must(same(parent,canonical),'Use a canonical existing local parent directory.');
  must(!inside(target,REPO),'Probe output must be outside the source repository.');
  must(/^[A-Za-z0-9][A-Za-z0-9_.-]*$/.test(path.basename(target)),'Use a simple new output directory name.');
  try{await fs.lstat(target);throw new Error('Output already exists; never overwrite a previous verification.');}
  catch(error){if(error.code!=='ENOENT')throw error;}
  await fs.mkdir(target,{mode:0o700});return target;
}
async function exclusive(file,bytes,mode=0o600){await fs.writeFile(file,bytes,{flag:'wx',mode});}
export async function prepare(output,{now=Math.floor(Date.now()/1000)}={}){
  const target=await newOutput(output);
  const manifest={version:1,origin:ORIGIN,nonce:randomBytes(32).toString('hex'),created_at:now,expires_at:now+MAX_AGE};
  const n=names(manifest.nonce),upload=path.join(target,'upload');
  await fs.mkdir(upload,{mode:0o700});
  await fs.mkdir(path.join(upload,'app'),{mode:0o755});await fs.mkdir(path.join(upload,'private'),{mode:0o700});
  for(const directory of ['app','private']){
    await exclusive(path.join(upload,directory,'.htaccess'),GUARD,0o644);
    await exclusive(path.join(upload,directory,n.canary),canary(manifest.nonce),0o644);
    await exclusive(path.join(upload,directory,n.phpCanary),phpCanary(manifest.nonce),0o644);
  }
  await exclusive(path.join(upload,n.control),control(manifest.nonce),0o644);
  await exclusive(path.join(upload,n.probe),probePhp(manifest),0o644);
  await exclusive(path.join(target,'manifest.json'),JSON.stringify(manifest,null,2)+'\n');
  return {directory:target,manifest,files:n};
}

export async function readManifest(directory,now){
  const actual=await fs.realpath(directory);
  must(same(actual,path.resolve(directory))&&!inside(actual,REPO),'Use the original canonical probe output outside the repository.');
  const manifestFile=path.join(actual,'manifest.json'),stat=await fs.lstat(manifestFile);
  must(stat.isFile()&&!stat.isSymbolicLink()&&stat.size<=2048,'Invalid probe manifest.');
  const manifest=JSON.parse(await fs.readFile(manifestFile,'utf8'));
  must(manifest.version===1&&manifest.origin===ORIGIN&&/^[a-f0-9]{64}$/.test(manifest.nonce),'Invalid probe identity.');
  must(Number.isInteger(manifest.created_at)&&Number.isInteger(manifest.expires_at)&&manifest.expires_at-manifest.created_at===MAX_AGE&&
       manifest.created_at<=now&&manifest.expires_at>now,'Probe is stale or its timestamp is invalid; prepare a new bundle.');
  try{await fs.lstat(path.join(actual,'verification.used'));throw new Error('This probe was already verified; prepare a fresh bundle.');}
  catch(error){if(error.code!=='ENOENT')throw error;}
  const n=names(manifest.nonce), expected=[
    ['app/.htaccess',GUARD],['private/.htaccess',GUARD],
    [`app/${n.canary}`,canary(manifest.nonce)],[`private/${n.canary}`,canary(manifest.nonce)],
    [`app/${n.phpCanary}`,phpCanary(manifest.nonce)],[`private/${n.phpCanary}`,phpCanary(manifest.nonce)],
    [n.control,control(manifest.nonce)],[n.probe,probePhp(manifest)],
  ];
  for(const [relative,bytes] of expected){
    const file=path.join(actual,'upload',relative),s=await fs.lstat(file);
    must(s.isFile()&&!s.isSymbolicLink()&&same(await fs.realpath(file),path.resolve(file))&&await fs.readFile(file,'utf8')===bytes,'Probe bundle changed; prepare a fresh bundle.');
  }
  return {directory:actual,manifest,files:n};
}

export function request(url,headers={}){
  const target=new URL(url);
  must(target.hostname===HOST&&target.username===''&&target.password===''&&target.port===''&&['http:','https:'].includes(target.protocol),'Only the fixed university26 origin is permitted.');
  return new Promise((resolve,reject)=>{
    const client=target.protocol==='https:'?https:http;
    const req=client.get(target,{headers:{'User-Agent':'ICU26-boundary-verification/1','Accept-Encoding':'identity',...headers},timeout:8000},response=>{
      const chunks=[];let size=0;
      response.on('data',chunk=>{size+=chunk.length;if(size>16384){response.destroy(new Error('Unexpectedly large verification response.'));return;}chunks.push(chunk);});
      response.on('error',reject);
      response.on('end',()=>resolve({status:response.statusCode,body:Buffer.concat(chunks),location:response.headers.location??null}));
    });
    const deadline=setTimeout(()=>req.destroy(new Error('Verification request deadline exceeded.')),8000);
    req.once('close',()=>clearTimeout(deadline));
    req.on('timeout',()=>req.destroy(new Error('Verification request timed out.')));req.on('error',reject);
  });
}
function exactResponse(response,status,bytes,label){
  must(response&&response.status===status&&!response.location,`${label} did not return the required direct status.`);
  if(bytes!==undefined)must(Buffer.from(response.body).equals(Buffer.from(bytes)),`${label} content did not match this run. A parking/intermediary page is not verification.`);
}
function validRoot(root){return typeof root==='string'&&/^\/(?:[A-Za-z0-9_.-]+\/)*[A-Za-z0-9_.-]+$/.test(root)&&!root.split('/').some(x=>x==='.'||x==='..');}
export async function verify(directory,{now=Math.floor(Date.now()/1000),fetch=request}={}){
  const prepared=await readManifest(directory,now),{manifest,files:n}=prepared;
  for(const scheme of ['http','https']){
    const response=await fetch(`${scheme}://${HOST}/${n.control}`);
    exactResponse(response,200,control(manifest.nonce),`${scheme.toUpperCase()} control`);
  }
  const response=await fetch(`${ORIGIN}/${n.probe}`,{'X-ICU26-Boundary':manifest.nonce});
  exactResponse(response,200,undefined,'HTTPS filesystem probe');
  let info;try{info=JSON.parse(Buffer.from(response.body).toString('utf8'));}catch{throw new Error('Filesystem probe did not return JSON.');}
  must(info.version===1&&info.nonce===manifest.nonce&&validRoot(info.document_root),'Filesystem probe identity/path mismatch.');
  const root=info.document_root;
  must(info.app_dir===root+'/app'&&info.private_dir===root+'/private'&&info.guard_sha256===GUARD_SHA&&info.layout_sha256===fingerprint(root),
       'Filesystem layout or guard fingerprint mismatch.');
  must(info.app_canary_sha256===sha256(canary(manifest.nonce))&&info.private_canary_sha256===sha256(canary(manifest.nonce)),
       'Filesystem probe did not attest both current canary files.');
  must(info.app_php_canary_sha256===sha256(phpCanary(manifest.nonce))&&info.private_php_canary_sha256===sha256(phpCanary(manifest.nonce)),
       'Filesystem probe did not attest both current PHP canary files.');
  for(const kind of ['app','private'])for(const scheme of ['http','https'])for(const file of [n.canary,n.phpCanary]){
    const response=await fetch(`${scheme}://${HOST}/${kind}/${file}`);
    exactResponse(response,403,undefined,`${scheme.toUpperCase()} ${kind} ${file.endsWith('.php')?'PHP':'text'} canary`);
  }
  // Re-read the exact local manifest and artifacts after all requests. A stale
  // concurrent verifier cannot replace an existing proof or reuse this run.
  await readManifest(prepared.directory,Math.floor(Date.now()/1000));
  const marker={version:1,origin:ORIGIN,layout_sha256:fingerprint(root),guard_sha256:GUARD_SHA,verified_at:now,checks:CHECKS};
  await exclusive(path.join(prepared.directory,'verification.used'),JSON.stringify({verified_at:now})+'\n');
  await fs.mkdir(path.join(prepared.directory,'proof'),{mode:0o700});
  await exclusive(path.join(prepared.directory,'proof','access-boundary.json'),JSON.stringify(marker,null,2)+'\n');
  await exclusive(path.join(prepared.directory,'proof','target-layout.json'),JSON.stringify({document_root:root,app_dir:info.app_dir,private_dir:info.private_dir},null,2)+'\n');
  return {proof:path.join(prepared.directory,'proof','access-boundary.json'),layout:{document_root:root,app_dir:info.app_dir,private_dir:info.private_dir},marker};
}

async function main(){
  const [mode,directory,...extra]=process.argv.slice(2);
  must(['prepare','verify'].includes(mode)&&directory&&extra.length===0,'Usage: node scripts/verify-icu26-boundary.mjs prepare|verify <new-or-prepared-directory>');
  if(mode==='prepare'){
    const result=await prepare(directory);
    console.log(`Nonsecret probes prepared: ${result.directory}\nUpload only upload/ contents through the existing approved university26 SFTP connection. Inspect remote files before overwriting anything. Set private/ to 0700 and app/ to 0755 or tighter; guard files must not be group/world writable. No database/configuration/installation secret is included.\nThen run verify on the same directory within one hour. No proof exists yet.`);
  }else{
    const result=await verify(directory);
    console.log(`All direct HTTP/HTTPS controls and denial checks passed. Local proof: ${result.proof}\nUpload ONLY access-boundary.json to the confirmed remote private/ directory through the approved SFTP connection and chmod 0600. target-layout.json is local operator metadata, not an upload. Verify runtime acceptance before entering any secret. Remove only this run's public control/probe and four canary files after verification.`);
  }
}
if(process.argv[1]&&same(path.resolve(process.argv[1]),fileURLToPath(import.meta.url))){
  main().catch(error=>{console.error(`Boundary verification stopped: ${error.message}`);process.exitCode=1;});
}
