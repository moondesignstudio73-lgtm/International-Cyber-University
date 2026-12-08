<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/bootstrap.php';
require dirname(__DIR__).'/ivy/app/applications.php';
function ok(bool $condition): void {if(!$condition)throw new RuntimeException('assertion failed');}
function invalid(callable $f): void {try{$f();}catch(ClientProblem $e){ok($e->httpCode===400);return;}throw new RuntimeException('expected rejection');}
function cryptoFailure(callable $f): void {try{$f();}catch(RuntimeException $e){if(!$e instanceof ClientProblem)return;throw $e;}throw new RuntimeException('expected authentication failure');}
$raw=['name'=>'가상 학생','studentNumber'=>'0260000002','phone'=>'+82 10 3200-0000','email'=>'fake@example.test'];
$f=applicationFields($raw);
ok($f['phone']==='01032000000');ok($f['studentNumber']==='0260000002');
foreach(array_keys($raw) as $x){invalid(fn()=>applicationFields(array_diff_key($raw,[$x=>true])));}
invalid(fn()=>applicationFields(array_replace($raw,['studentNumber'=>'123456'])));
invalid(fn()=>applicationFields(array_replace($raw,['email'=>'not an email'])));
invalid(fn()=>applicationFields(array_replace($raw,['phone'=>'+1 555-342-7156'])));
ok(applicationFields(array_replace($raw,['phone'=>'02-123-4567']))['phone']==='021234567');
$key=random_bytes(32);$id=uuid();$sealed=sealApplication($id,$f,$key);
ok(!str_contains($sealed,$f['name'])&&!str_contains($sealed,$f['email'])&&!str_contains($sealed,$f['studentNumber']));
ok(openApplication($id,$sealed,$key)===$f);
ok(sealApplication($id,$f,$key)!==$sealed);
cryptoFailure(fn()=>openApplication(uuid(),$sealed,$key));
cryptoFailure(fn()=>openApplication($id,$sealed,random_bytes(32)));
$mutated=$sealed;$mutated[30]=$mutated[30]==='a'?'b':'a';
cryptoFailure(fn()=>openApplication($id,$mutated,$key));
echo "Application fields, authenticated encryption, and rejection passed\n";
