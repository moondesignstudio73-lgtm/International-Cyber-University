<?php
declare(strict_types=1);
require dirname(__DIR__).'/ivy/app/bootstrap.php';
require dirname(__DIR__).'/ivy/app/school-notices.php';
function mustSchool(bool $ok,string $message): void {if(!$ok){fwrite(STDERR,$message."\n");exit(1);}}
function encodeSchool(array $v): string {return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
$today='2026-12-20';
$valid=['id'=>'27','publishedDate'=>'2026-12-09','title'=>'가상의 학사 안내','summary'=>'수강 신청 일정과 대상은 학교 원문에서 확인하세요.'];
$other=array_replace($valid,['id'=>'120','publishedDate'=>'2026-12-14']);
$doc=fn(array $entries): string => encodeSchool(['version'=>1,'notices'=>$entries]);
$checked=decodeSchoolNotices($doc([$valid,$other]),$today);
mustSchool(is_array($checked)&&count($checked)===2,'Valid feed did not survive');
mustSchool($checked[0]['id']==='120'&&$checked[1]['id']==='27','Sort order incorrect');
mustSchool($checked[1]['sourceURL']===SCHOOL_DETAIL.'27','Official canonical link not constructed');
mustSchool(decodeSchoolNotices($doc([]),$today)===[],'Valid empty feed should stay empty');
mustSchool(decodeSchoolNotices($doc([array_replace($valid,['summary'=>'2026. 12. 15.에 신청 마감 예정입니다. 자세한 내용은 원문을 확인해 주세요.'])]),$today)!==null,'Calendar dates should be supported in summaries');
mustSchool(decodeSchoolNotices($doc([$valid,$valid]),$today)===null,'Duplicate entry not rejected');
mustSchool(decodeSchoolNotices('{"version":1,"notices":{}}',$today)===null,'Invalid collection shape accepted');
mustSchool(decodeSchoolNotices(str_repeat(' ',SCHOOL_MAX_BYTES+1),$today)===null,'Oversize feed accepted');
mustSchool(decodeSchoolNotices($doc(array_fill(0,SCHOOL_MAX_ITEMS+1,$valid)),$today)===null,'Too many items accepted');
foreach ([
    ['id'=>123],['id'=>'https://other.example/34'],['id'=>'0023'],
    ['publishedDate'=>'2026-12-08'],['publishedDate'=>'2026-12-32'],['publishedDate'=>'2026-12-21'],
    ['summary'=>'문의: demo@sample.test'],['summary'=>'연락 010-1000-2000'],
    ['summary'=>'원문 파일 sample.pdf'],['title'=>'<b>sample</b>'],['title'=>'&lt;b&gt;'],
    ['title'=>str_repeat('가',101)]
] as $bad) mustSchool(decodeSchoolNotices($doc([array_replace($valid,$bad)]),$today)===null,'Invalid row accepted');
$html=schoolNoticeHtml($checked);
mustSchool(str_contains($html,'code=C0&amp;num=27')&&str_contains($html,'요약'),'Rendered link missing or incorrectly escaped');
$seed=file_get_contents(dirname(__DIR__).'/feeds/gjcu-notices.json');
mustSchool(is_string($seed)&&decodeSchoolNotices($seed,$today)===[],'Seed contains notices');
mustSchool(!schoolNoticeFeedEnabled(),'Feature must fail closed without configuration in local test');
echo "School feed shape, date scope, size, deduplication, private-form exclusions and HTML tested.\n";
