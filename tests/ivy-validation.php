<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/bootstrap.php';
require dirname(__DIR__).'/ivy/app/repository.php';
function check(bool $condition): void {if(!$condition)throw new RuntimeException('assertion failed');}
function fails(callable $f,int $expected): void {try{$f();throw new RuntimeException('expected error');}catch(ClientProblem $e){check($e->httpCode===$expected);}}
check(count(array_unique(array_map(fn()=>uuid(),range(1,40))))===40);
check(isUuid(uuid()));
check(field('  운영진  ',3)==='운영진');
fails(fn()=>field('운영진',2),400);
fails(fn()=>field(["누군가"],10),400);
check(field(null,10,false)==='');
check(field("게시글\r\n내용",10)==="게시글\n내용");
check(!activeAdmin()); // Guest does not create a session to read the public site.
$row=['id'=>uuid(),'type'=>'interest','title'=>'지원','body'=>'지원 동기','nickname'=>'별명','contact'=>'private@example.test','created_at'=>utcTime(),'pinned'=>0,'media_key'=>''];
check(!array_key_exists('contact',publicRow($row)));
check(!array_key_exists('mediaUrl',publicRow($row)));
$photo=array_merge($row,['type'=>'photo','media_key'=>$row['id'].'.jpg','status'=>'pending']);
check(publicRow($photo)['mediaUrl']==='/media/'.$row['id']);
$photo['status']='hidden';check(!array_key_exists('mediaUrl',publicRow($photo)));
echo "PHP validation passed\n";
