<?php
declare(strict_types=1);

// Extract only the pure display merge and real role markup. Never execute the
// route controller, private configuration, database, or hosting requests.
$source=(string)file_get_contents(dirname(__DIR__).'/ivy/public/officers/index.php');
function rosterAssert(bool $value,string $message): void {
    if(!$value)throw new RuntimeException($message);
}
function e(string $value): string {return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$tokens=token_get_all($source);$function='';
foreach($tokens as $index=>$token){
    if(!is_array($token)||$token[0]!==T_FUNCTION)continue;
    $next=$index+1;
    while(isset($tokens[$next])&&is_array($tokens[$next])&&$tokens[$next][0]===T_WHITESPACE)$next++;
    if(!isset($tokens[$next])||!is_array($tokens[$next])||$tokens[$next][1]!=='officerDisplayRoster')continue;
    $depth=0;$opened=false;
    for($cursor=$index;$cursor<count($tokens);$cursor++){
        $part=$tokens[$cursor];$function.=is_array($part)?$part[1]:$part;
        if($part==='{'){$opened=true;$depth++;}
        elseif($part==='}'&&--$depth===0&&$opened)break;
    }
    break;
}
rosterAssert($function!=='','Public display function is missing');
eval($function);
rosterAssert(preg_match('~\$roles = \[.*?\];~s',$source,$roleSource)===1,'Role labels are missing');
eval($roleSource[0]);
$start=strpos($source,'$renderRole=static function');$end=strpos($source,'?><!doctype html>',$start?:0);
rosterAssert($start!==false&&$end!==false&&$end>$start,'Actual role rendering is missing');
$renderer=substr($source,$start,$end-$start);
$expected=[
    'representative'=>['주영찬'],'deputy'=>['문미영'],'secretary'=>['안세은'],
    'auditor'=>['강정숙','선혜경'],'planning'=>['한세은'],'welfare'=>['안민자'],'officer'=>['이진숙'],
];
$existing=$expected;$existing['auditor'][]='이진숙';$existing['officer']=[];
$withOther=$expected;$withOther['planning'][]='가상기존임원';
$fixtures=[
    'empty configuration uses the approved eight-person roster'=>[[],$expected],
    'previous roles move to approved roles without duplicates'=>[
        ['representative'=>['문미영'],'auditor'=>['안세은'],'officer'=>['주영찬','강정숙','선혜경','한세은','안민자','이진숙','이진숙']],$expected,
    ],
    'existing Lee Jin-suk role is retained exactly once'=>[
        ['auditor'=>['이진숙','이진숙'],'officer'=>['이진숙','주영찬']],$existing,
    ],
    'another existing display name keeps its role without duplication'=>[
        ['planning'=>['가상기존임원','가상기존임원'],'officer'=>['가상기존임원']],$withOther,
    ],
];
foreach($fixtures as $label=>[$configured,$wanted]){
    $names=officerDisplayRoster($configured);
    rosterAssert($names===$wanted,$label.': role assignment differs');
    $all=array_merge(...array_values($names));
    $wantedCount=count(array_merge(...array_values($wanted)));
    rosterAssert(count($all)===$wantedCount&&count(array_unique($all))===$wantedCount,$label.': duplicate or missing person');
    eval($renderer);$html='';
    foreach(array_keys($roles) as $role){
        ob_start();$renderRole($role);$part=(string)ob_get_clean();$html.=$part;
        foreach($wanted[$role] as $person)rosterAssert(substr_count($part,'<li>'.e($person).'</li>')===1,$label.': rendered role differs');
    }
    foreach($all as $person)rosterAssert(substr_count($html,'<li>'.e($person).'</li>')===1,$label.': rendered person is not unique');
    echo 'PASS: '.$label."\n";
}
rosterAssert(str_contains($source,'<h2 id="officer-chart-title">1학년 임원 구성도</h2>'),'First-year scope is missing');
rosterAssert(str_contains($source,'사회복지학과 26학번 학우 커뮤니티의 1학년 운영진입니다.'),'First-year description is missing');
echo "Officer display validation passed: 4 local fixtures; no private configuration, DB or network access.\n";
