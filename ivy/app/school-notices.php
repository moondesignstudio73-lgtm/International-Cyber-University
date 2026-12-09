<?php
declare(strict_types=1);
require_once __DIR__.'/site-chrome.php';

// The ingestion schedule supplies only a reviewed short index. The website
// never fetches or rehosts raw university pages or attachments.
const SCHOOL_FEED_URL='https://raw.githubusercontent.com/moondesignstudio73-lgtm/International-Cyber-University/main/feeds/gjcu-notices.json';
const SCHOOL_DETAIL='https://www.gjcu.ac.kr/05_uniLife/showBoardDetail?code=C0&num=';
const SCHOOL_LIST='https://www.gjcu.ac.kr/05_uniLife/index?pageNum=1&subNum=1';
const SCHOOL_FIRST_DATE='2026-12-09';
const SCHOOL_MAX_BYTES=65536;
const SCHOOL_MAX_ITEMS=24;
function schoolNoticeFeedEnabled(): bool {
    try{return (config()['school_notice_feed_enabled']??false)===true;}
    catch(Throwable $e){return false;}
}
function schoolNoticeText(mixed $value,int $max): ?string {
    if(!is_string($value)||strlen($value)>4*$max||
       preg_match('~[\x00-\x08\x0b\x0c\x0e-\x1f\x7f<>]|&(?:\#x?[a-f0-9]+|[a-z]{2,20});~i',$value))return null;
    $v=preg_replace('/[\p{Z}\s]+/u',' ',trim($value));
    if(!is_string($v)||$v==='')return null;
    $len=preg_match_all('/./us',$v);
    if($len===false||$len>$max)return null;
    // Material resembling emails, links, phone/registration/student IDs or
    // attachments must stay on the source site, not in this public index.
    $privacyScan=preg_replace_callback('~(?<![0-9])((?:19|20)[0-9]{2})\s*[-./]\s*([0-9]{1,2})\s*[-./]\s*([0-9]{1,2})(?![0-9])~',
        static fn(array $m): string=>checkdate((int)$m[2],(int)$m[3],(int)$m[1])?' ':$m[0],$v);
    if(!is_string($privacyScan)||preg_match('~https?\s*[:/]|www\.|[\w.%+-]+@[\w.-]+\.\w{2,}|(?:\d[\s().+-]*){7,}|(?:첨부(?:파일)?|다운로드)\s*[:·]|(?:^|\s)\S+\.(?:pdf|hwp|hwpx|docx?|pptx?|xlsx?|zip|jpe?g|png|gif|webp)(?:\s|$)~iu',$privacyScan))return null;
    return $v;
}
function schoolNoticeDate(mixed $date,string $today): bool {
    if(!is_string($date)||!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D',$date,$m))return false;
    return $date>=SCHOOL_FIRST_DATE&&$date<=$today&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
}
function decodeSchoolNotices(string $json,?string $today=null): ?array {
    if(strlen($json)>SCHOOL_MAX_BYTES)return null;
    try{$in=json_decode($json,false,8,JSON_THROW_ON_ERROR);}
    catch(JsonException $e){return null;}
    if(!$in instanceof stdClass||($in->version??null)!==1||!is_array($in->notices??null)||count($in->notices)>SCHOOL_MAX_ITEMS)return null;
    $today=$today??(new DateTimeImmutable('now',new DateTimeZone('Asia/Seoul')))->format('Y-m-d');
    $seen=[];$out=[];
    foreach($in->notices as $n){
        if(!$n instanceof stdClass) return null;
        $id=$n->id??null;$date=$n->publishedDate??null;
        if(!is_string($id)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$id)||isset($seen[$id])||!schoolNoticeDate($date,$today))
            return null;
        $title=schoolNoticeText($n->title??null,100);$summary=schoolNoticeText($n->summary??null,230);
        if($title===null||$summary===null)return null;
        $seen[$id]=true;
        $out[]=['id'=>$id,'publishedDate'=>$date,'title'=>$title,'summary'=>$summary,'sourceURL'=>SCHOOL_DETAIL.$id];
    }
    usort($out,static fn(array $a,array $b): int => strcmp($b['publishedDate'],$a['publishedDate']) ?: strlen($b['id'])<=>strlen($a['id']) ?: strcmp($b['id'],$a['id']));
    return $out;
}
function fetchSchoolNoticeUpstream(): ?array {
    if(!function_exists('curl_init'))return null;
    $ch=curl_init(SCHOOL_FEED_URL);
    if($ch===false)return null;
    $raw='';
    try{
        $opts=[
            CURLOPT_CONNECTTIMEOUT_MS=>1700,
            CURLOPT_TIMEOUT_MS=>4000,
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_MAXREDIRS=>0,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_USERAGENT=>'ICU26-site-notice-index/1.0',
            CURLOPT_HTTPHEADER=>['Accept: application/json, text/plain','Accept-Encoding: identity'],
            CURLOPT_WRITEFUNCTION=>static function($session,string $chunk)use(&$raw): int{
                if(strlen($raw)+strlen($chunk)>SCHOOL_MAX_BYTES)return 0;
                $raw.=$chunk;return strlen($chunk);
            }
        ];
        // Preserve the same HTTPS-only boundary on older cURL versions used by shared hosting.
        if(defined('CURLOPT_PROTOCOLS_STR'))$opts[constant('CURLOPT_PROTOCOLS_STR')]='https';
        elseif(defined('CURLOPT_PROTOCOLS')&&defined('CURLPROTO_HTTPS'))$opts[CURLOPT_PROTOCOLS]=CURLPROTO_HTTPS;
        if(!curl_setopt_array($ch,$opts)||curl_exec($ch)===false||curl_getinfo($ch,CURLINFO_HTTP_CODE)!==200)return null;
        if(curl_getinfo($ch,CURLINFO_EFFECTIVE_URL)!==SCHOOL_FEED_URL)return null;
        return decodeSchoolNotices($raw);
    }catch(Throwable $e){return null;}
    finally{curl_close($ch);}
}
function fetchSchoolNotices(bool $refresh=true): ?array {
    $path=config()['school_notice_cache_dir']??null;
    $dir=is_string($path)?realpath($path):false;
    if($dir===false||(insidePublic($dir)&&(!icu26PathSame($path,$dir)||is_link($path)||!icu26GuardedPrivate($dir,'cache')))||!is_dir($dir)||!is_writable($dir))return null;
    $file=$dir.DIRECTORY_SEPARATOR.'verified-v1.json';
    $lock=$dir.DIRECTORY_SEPARATOR.'refresh-v1.lock';
    if(is_link($file)||is_link($lock))return null;
    $read=static function()use($file):?array{
        if(!is_file($file)||is_link($file))return null;
        $raw=@file_get_contents($file,false,null,0,SCHOOL_MAX_BYTES+1);
        return is_string($raw)?decodeSchoolNotices($raw):null;
    };
    $known=$read();$time=time();
    if(!$refresh||$time-(int)@filemtime($lock)<300)return $known;
    $fh=@fopen($lock,'c+');
    if($fh===false)return $known;
    try{
        if(!flock($fh,LOCK_EX|LOCK_NB))return $known;
        clearstatcache(true,$lock);
        $stored=stream_get_contents($fh,32);
        if(is_string($stored)&&ctype_digit($stored)&&$time-(int)$stored<300)return $known;
        rewind($fh);if(!ftruncate($fh,0)||fwrite($fh,(string)$time)===false||!fflush($fh))return $known;
        $next=fetchSchoolNoticeUpstream();
        if($next===null||($next===[]&&$known!==null&&$known!==[]))return $known;
        $filtered=array_map(static fn($x)=>array_intersect_key($x,array_flip(['id','publishedDate','title','summary'])),$next);
        $raw=json_encode(['version'=>1,'notices'=>$filtered],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'feed-');
        if($tmp!==false){
            try{if(file_put_contents($tmp,$raw,LOCK_EX)!==strlen($raw)||!@chmod($tmp,0600)||!rename($tmp,$file))return $known;}
            finally{if(is_file($tmp))@unlink($tmp);}
        }else return $known;
        return $next;
    }catch(Throwable $ex){return $known;}
    finally{fclose($fh);}
}
function schoolNoticeHtml(array $notices,?string $message=null): string {
    $body='';
    foreach($notices as $item){
        $body.='<li class="feed-row"><article><time datetime="'.e($item['publishedDate']).'">'.e(str_replace('-','.',$item['publishedDate'])).'</time>'.
            '<h2>'.e($item['title']).'</h2><p>'.e($item['summary']).'</p><a class="button secondary" href="'.e($item['sourceURL']).'" target="_blank" rel="noopener noreferrer">학교 원문 보기 ↗</a></article></li>';
    }
    return '<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>학교 공식 공지 링크 | 26학번 커뮤니티</title><link rel="stylesheet" href="/style.css?v=20261210b">'.siteChromeHead().'</head><body data-site-chrome="yes">'.
        '<main class="wrap" id="main"><header class="section"><a href="/">← 커뮤니티 홈</a><h1>학교 공식 공지 링크</h1><p>국제사이버대학교 공지의 제목과 짧은 요약을 제공합니다. 정확한 일정·자격과 첨부파일은 학교 홈페이지의 원문을 확인해 주세요.</p>'.
        '<p><a class="button secondary" href="'.e(SCHOOL_LIST).'" target="_blank" rel="noopener noreferrer">학교 공지 목록 ↗</a></p></header>'.
        ($message!==null?'<p class="empty" role="status">'.e($message).'</p>':'<ul class="board" aria-label="학교 공지 링크">'.$body.'</ul>').'</main>'.siteChromeMarkup().'</body></html>';
}
