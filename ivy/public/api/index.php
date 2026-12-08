<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php';
require dirname(__DIR__,2).'/app/repository.php';
securityHeaders();

try {
    enforcePublicLayout();
    $p=path();$m=method();
    if(str_starts_with($p,'/api/admin/')){
        if(!activeAdmin())bad(403,'운영진만 이용할 수 있습니다.');
        if($m==='POST'){sameOrigin();csrf($_SERVER['HTTP_X_CSRF_TOKEN']??null);}
        session_write_close();
    }
    $db=db();
    if($p==='/api/posts' && $m==='GET'){
        $type=$_GET['type']??'discussion';$id=$_GET['id']??null;
        if(!in_array($type,PUBLIC_TYPES,true))bad(400,'게시판을 확인해 주세요.');
        if($id!==null&&!isUuid($id))bad(400,'게시물을 확인해 주세요.');
        $rows=sql($db,"SELECT ".LIST_FIELDS." FROM community_posts WHERE status='approved' AND type=?".($id===null?'':' AND id=?')." ORDER BY pinned DESC,created_at DESC,id DESC LIMIT 40",$id===null?[$type]:[$type,$id])->fetchAll();
        sendJson(['posts'=>array_map('publicRow',$rows)]);
    }
    if($p==='/api/submissions' && $m==='POST'){
        sameOrigin();
        $mp=str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'multipart/form-data;');
        if($mp&&(int)($_SERVER['CONTENT_LENGTH']??0)>MAX_UPLOAD+32768)bad(413,'등록 가능한 크기를 초과했습니다.');
        $v=$mp?$_POST:jsonInput();
        if(!empty($v['website']))sendJson(['ok'=>true],202);
        $type=$v['type']??null;if(!in_array($type,['interest','discussion','photo'],true)||$mp!==($type==='photo'))bad();
        if(!in_array($v['consent']??null,[true,'true','on'],true))bad(400,'개인정보 및 게시 안내를 확인해 주세요.');
        $title=$type==='interest'?'운영진 지원 의사':field($v['title']??null,100);
        $body=field($v['body']??null,2000,$type!=='photo');
        $nickname=field($v['nickname']??null,40);
        $contact=$type==='interest'?field($v['contact']??null,160,false):'';
        if($contact!==''&&!filter_var($contact,FILTER_VALIDATE_EMAIL))bad(400,'회신 이메일을 확인해 주세요.');
        rateLimit($db,'new',14,150); collectExpired($db);
        $id=uuid();$key=$mp?newPhoto($id):'';
        try{addPost($db,$id,$type,'pending',$title,$body,$nickname,$contact,false,$key);}
        catch(Throwable $ex){deleteMedia($key);throw $ex;}
        sendJson(['ok'=>true],202);
    }
    if($p==='/api/admin/queue' && $m==='GET'){
        collectExpired($db);
        $rows=sql($db,"SELECT ".LIST_FIELDS.",contact,status FROM community_posts WHERE status IN ('pending','reviewed','approved','hidden') ORDER BY (status='pending') DESC,created_at DESC,id DESC LIMIT 160")->fetchAll();
        sendJson(['items'=>array_map(static function(array $r): array {
            return publicRow($r)+['status'=>$r['status'],'contact'=>$r['type']==='interest'?$r['contact']:''];
        },$rows)]);
    }
    if($p==='/api/admin/notices' && $m==='POST'){
        $v=jsonInput();$id=uuid();
        addPost($db,$id,'notice','approved',field($v['title']??null,100),field($v['body']??null,3000),'운영진','',($v['pinned']??null)===true);
        sendJson(['ok'=>true,'id'=>$id],201);
    }
    if($p==='/api/admin/moderate' && $m==='POST'){
        $v=jsonInput(16384);
        if(!isUuid($v['id']??null)||!in_array($v['action']??null,['approve','hide','reject'],true))bad();
        sendJson(['ok'=>true,'status'=>moderatePost($db,$v['id'],$v['action'])]);
    }
    bad(404,'요청을 찾을 수 없습니다.');
} catch(ClientProblem $ex) {sendJson(['error'=>$ex->getMessage()],$ex->httpCode);}
catch(Throwable $ex){sendJson(['error'=>'잠시 후 다시 시도해 주세요.'],503);}
