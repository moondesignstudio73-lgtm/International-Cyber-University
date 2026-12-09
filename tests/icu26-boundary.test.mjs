import test from 'node:test';
import assert from 'node:assert/strict';
import * as fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import {spawnSync} from 'node:child_process';
import {prepare,verify,request,sha256,fingerprint,GUARD_SHA,ORIGIN} from '../scripts/verify-icu26-boundary.mjs';

async function fixture(run){
  const tempBase=await fs.realpath(os.tmpdir());
  const temp=await fs.mkdtemp(path.join(tempBase,'icu26-boundary-tests-'));
  try{
    const ready=await prepare(path.join(temp,'prepared'));
    await run(ready,temp);
  }finally{
    // Only the exact unique synthetic directory created above is removable.
    assert.equal(path.dirname(temp),tempBase);assert.match(path.basename(temp),/^icu26-boundary-tests-/);
    await fs.rm(temp,{recursive:true,force:true});
  }
}
function mock(ready,mutate=undefined){
  const seen=[];const root='/home/university26/public_html';
  const info={version:1,nonce:ready.manifest.nonce,document_root:root,app_dir:root+'/app',private_dir:root+'/private',
    guard_sha256:GUARD_SHA,layout_sha256:fingerprint(root),
    app_canary_sha256:sha256(`ICU26 boundary canary ${ready.manifest.nonce}\n`),
    private_canary_sha256:sha256(`ICU26 boundary canary ${ready.manifest.nonce}\n`),
    app_php_canary_sha256:sha256(`<?php echo 'ICU26 boundary php ${ready.manifest.nonce}';\n`),
    private_php_canary_sha256:sha256(`<?php echo 'ICU26 boundary php ${ready.manifest.nonce}';\n`)};
  const fetch=async(url,headers)=>{
    seen.push(url);const parsed=new URL(url);let result;
    if(parsed.pathname==='/'+ready.files.control)result={status:200,body:Buffer.from(`ICU26 boundary control ${ready.manifest.nonce}\n`),location:null};
    else if(parsed.pathname==='/'+ready.files.probe){
      assert.equal(parsed.protocol,'https:');assert.equal(headers['X-ICU26-Boundary'],ready.manifest.nonce);
      result={status:200,body:Buffer.from(JSON.stringify(info)),location:null};
    }else{
      assert.match(parsed.pathname,/^\/(app|private)\/icu26-canary-[a-f0-9]{64}\.(txt|php)$/);
      result={status:403,body:Buffer.from('Forbidden'),location:null};
    }
    return mutate?await mutate(result,parsed,info):result;
  };
  return {fetch,seen,info};
}
async function noProof(ready){
  await assert.rejects(fs.stat(path.join(ready.directory,'proof','access-boundary.json')),{code:'ENOENT'});
  await assert.rejects(fs.stat(path.join(ready.directory,'verification.used')),{code:'ENOENT'});
}

test('prepare contains only hash/nonce probes, with unique text and PHP canaries',async()=>fixture(async ready=>{
  assert.match(ready.manifest.nonce,/^[a-f0-9]{64}$/);assert.equal(ready.manifest.origin,ORIGIN);
  for(const filename of Object.values(ready.files))assert.ok(!filename.startsWith('.'),'A global dotfile rule must not stand in for directory protection');
  assert.equal(ready.manifest.expires_at-ready.manifest.created_at,3600);
  for(const dir of ['app','private']){
    assert.equal(await fs.readFile(path.join(ready.directory,'upload',dir,'.htaccess'),'utf8'),'Options -Indexes\nRequire all denied\n');
    assert.match(await fs.readFile(path.join(ready.directory,'upload',dir,ready.files.phpCanary),'utf8'),/^<\?php echo 'ICU26 boundary php /);
  }
  await noProof(ready);
}));

test('all direct controls, filesystem attestation and eight denial checks precede proof',async()=>fixture(async ready=>{
  const transport=mock(ready);const result=await verify(ready.directory,{fetch:transport.fetch});
  assert.equal(transport.seen.length,11);
  const marker=JSON.parse(await fs.readFile(result.proof,'utf8'));
  assert.equal(marker.origin,ORIGIN);assert.equal(marker.layout_sha256,transport.info.layout_sha256);
  assert.deepEqual(marker.checks,{http_control:200,https_control:200,http_app:403,https_app:403,http_private:403,https_private:403,
    http_app_php:403,https_app_php:403,http_private_php:403,https_private_php:403});
  if(process.platform!=='win32')assert.equal((await fs.stat(result.proof)).mode&0o777,0o600);
  await assert.rejects(verify(ready.directory,{fetch:transport.fetch}),/already verified/);
}));

for(const [label,mutate] of [
  ['HTTP intermediary 200',(r,u)=>u.protocol==='http:'&&u.pathname.includes('boundary-')?{...r,body:Buffer.from('<meta http-equiv="refresh">')}:r],
  ['HTTP redirect',(r,u)=>u.protocol==='http:'?{...r,status:301,location:'https://university26.ivyro.net/'}:r],
  ['HTTPS redirect',(r,u)=>u.protocol==='https:'?{...r,status:302,location:'https://example.invalid/'}:r],
  ['probe server failure',(r,u)=>u.pathname.includes('preflight-')?{...r,status:503}:r],
  ['probe non JSON',(r,u)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from('<html>default</html>')}:r],
  ['absent filesystem canary',(r,u,i)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from(JSON.stringify({...i,app_canary_sha256:null}))}:r],
  ['absent PHP canary',(r,u,i)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from(JSON.stringify({...i,private_php_canary_sha256:null}))}:r],
  ['stale remote nonce',(r,u,i)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from(JSON.stringify({...i,nonce:'a'.repeat(64)}))}:r],
  ['guard mismatch',(r,u,i)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from(JSON.stringify({...i,guard_sha256:'a'.repeat(64)}))}:r],
  ['layout mismatch',(r,u,i)=>u.pathname.includes('preflight-')?{...r,body:Buffer.from(JSON.stringify({...i,app_dir:'/other-account/app'}))}:r],
  ['public text canary',(r,u)=>u.pathname.includes('/app/')&&u.pathname.endsWith('.txt')?{...r,status:200}:r],
  ['public PHP canary',(r,u)=>u.pathname.includes('/private/')&&u.pathname.endsWith('.php')?{...r,status:200}:r],
  ['missing canary 404',(r,u)=>u.pathname.includes('/private/')?{...r,status:404}:r],
  ['WAF or backend error',(r,u)=>u.pathname.includes('/app/')?{...r,status:500}:r],
])test(label+' refuses proof',async()=>fixture(async ready=>{
  await assert.rejects(verify(ready.directory,{fetch:mock(ready,mutate).fetch}));await noProof(ready);
}));

test('network/TLS failure never produces proof',async()=>fixture(async ready=>{
  await assert.rejects(verify(ready.directory,{fetch:async()=>{throw new Error('Synthetic certificate/network failure');}}),/Synthetic/);
  await noProof(ready);
}));
test('expired manifest cannot run even one network request',async()=>fixture(async ready=>{
  await assert.rejects(verify(ready.directory,{now:ready.manifest.expires_at,fetch:async()=>{assert.fail('Unexpected network request');}}),/stale/);
  await noProof(ready);
}));
test('locally modified guard cannot run verification',async()=>fixture(async ready=>{
  await fs.writeFile(path.join(ready.directory,'upload','app','.htaccess'),'Require all granted\n');
  await assert.rejects(verify(ready.directory,{fetch:async()=>{assert.fail('Unexpected network request');}}),/changed/);
  await noProof(ready);
}));
test('existing output is preserved and cannot be overwritten',async()=>fixture(async ready=>{
  const before=await fs.readFile(path.join(ready.directory,'manifest.json'));
  await assert.rejects(prepare(ready.directory),/already exists/);
  assert.deepEqual(await fs.readFile(path.join(ready.directory,'manifest.json')),before);
}));
test('requests cannot target another hostname or arbitrary transport',()=>{
  for(const url of ['https://example.invalid/','http://university26.ivyro.net:8080/','file:///tmp/a','https://university26@evil.invalid/'])
    assert.throws(()=>request(url),/Only the fixed/);
});

test('actual PHP preflight accepts open_basedir at DOCUMENT_ROOT and rejects unsafe in-site paths',
  {skip:process.platform==='win32'?'POSIX permission and open_basedir regression requires Linux PHP':false},async t=>{
  const php=process.env.PHP_BINARY||'php';
  const available=spawnSync(php,['-n','-v'],{encoding:'utf8',timeout:5000});
  if(available.error?.code==='ENOENT')return t.skip('PHP CLI is unavailable');
  assert.equal(available.status,0,available.stderr);
  await fixture(async ready=>{
    const root=await fs.realpath(path.join(ready.directory,'upload'));
    const app=path.join(root,'app'),privateDir=path.join(root,'private');
    const runner=`$_SERVER=['REQUEST_METHOD'=>'GET','HTTP_HOST'=>'university26.ivyro.net','HTTPS'=>'on','SERVER_PORT'=>443,'HTTP_X_ICU26_BOUNDARY'=>$argv[1],'DOCUMENT_ROOT'=>$argv[2]];register_shutdown_function(function(){$status=http_response_code();fwrite(STDERR,(string)($status===false?200:$status));});require $argv[3];`;
    const execute=(documentRoot=root)=>{
      const result=spawnSync(php,['-n','-d','open_basedir='+root,'-r',runner,'--',ready.manifest.nonce,documentRoot,path.join(root,ready.files.probe)],{cwd:root,encoding:'utf8',timeout:5000});
      assert.equal(result.status,0,result.stderr);
      return {status:Number(result.stderr),body:JSON.parse(result.stdout)};
    };
    const valid=execute();
    assert.equal(valid.status,200,'The exact DOCUMENT_ROOT scope must not require parent metadata');
    assert.equal(valid.body.document_root,root);
    assert.equal(valid.body.layout_sha256,fingerprint(root));
    assert.equal(valid.body.guard_sha256,GUARD_SHA);
    assert.equal(execute(root+'/').status,200,'A trailing root separator is canonical-equivalent');
    assert.equal(execute(root+'/app/..').status,503,'A noncanonical raw DOCUMENT_ROOT must fail');
    const reject=()=>{const result=execute();assert.equal(result.status,503);assert.deepEqual(result.body,{ready:false});};
    for(const [target,unsafe,safe] of [[root,0o777,0o700],[app,0o777,0o755],[privateDir,0o750,0o700],[path.join(app,'.htaccess'),0o666,0o644]]){
      await fs.chmod(target,unsafe);
      try{reject();}finally{await fs.chmod(target,safe);}
    }
    const realApp=path.join(root,'app-original');
    await fs.rename(app,realApp);await fs.symlink(realApp,app,'dir');
    try{reject();}finally{await fs.unlink(app);await fs.rename(realApp,app);}
    const wrongRoot=execute(app);assert.equal(wrongRoot.status,503);assert.deepEqual(wrongRoot.body,{ready:false});
    assert.equal(execute().status,200,'Restoring safe in-site metadata must restore readiness');
  });
});
