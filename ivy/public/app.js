
(() => {
'use strict';
const $=(s,c=document)=>c.querySelector(s);
const $$=(s,c=document)=>[...c.querySelectorAll(s)];
const create=(tag,text,cls)=>{const n=document.createElement(tag); if(text!=null)n.textContent=String(text);if(cls)n.className=cls;return n;};
const datefmt=new Intl.DateTimeFormat('ko-KR',{year:'numeric',month:'short',day:'numeric',timeZone:'Asia/Seoul'});
const publicLabels={notice:'공지사항',discussion:'정보 공유 · 자유',photo:'활동사진'};
const allLabels={...publicLabels,interest:'임원 지원 의사',application:'임원 신청서'};
const timeoutMs=12000;
const fmt=(x)=>{if(typeof x!=='string'&&typeof x!=='number')return ''; const d=new Date(x);return Number.isFinite(+d)?datefmt.format(d):'';};
function alertIn(el,text,error=false){if(!el)return;el.dataset.error=error?'yes':'no';el.textContent=text;}
function media(value){if(typeof value!=='string'||!/^\/media\/[A-Za-z0-9_./%-]+$/.test(value)||value.includes('..'))return '';return value;}
async function req(url,options={}){
  const controller=new AbortController();const tm=setTimeout(()=>controller.abort(),timeoutMs);
  try{
    const res=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,signal:controller.signal});
    const out=await res.json().catch(()=>null);
    if(!res.ok||!out)throw new Error(typeof out?.error==='string'?out.error:'요청을 처리하지 못했습니다. 잠시 뒤 다시 시도해 주세요.');
    return out;
  }catch(e){if(e?.name==='AbortError')throw new Error('응답이 늦어지고 있습니다. 새로 확인한 뒤 다시 시도해 주세요.');throw e;}
  finally{clearTimeout(tm);}
}
function json(value){return {method:'POST',headers:{'Content-Type':'application/json', 'X-CSRF-Token':document.body.dataset.csrf||''},body:JSON.stringify(value)};}
function copy(x){return create('p',x,'copy');}
function photoEntry(x){
  const imgsrc=media(x.mediaUrl), item=create('figure',null,'photo-card'); if(imgsrc){
    const a=create('a'); a.href=imgsrc;a.target='_blank';a.rel='noopener'; a.setAttribute('aria-label',(x.title||'활동사진')+' 크게 보기');
    const im=create('img');im.loading='lazy';im.alt=x.title||'활동사진';im.src=imgsrc;a.append(im);item.append(a);
  }
  const c=create('figcaption');c.append(create('h3',x.title||'활동사진'),create('small',[x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')),copy(x.body||''));item.append(c);return item;
}
function textEntry(x){
  const item=create('details',null,'feed-row'), s=create('summary');
  s.append(create('strong',(x.pinned?'[고정] ':'')+(x.title||'제목 없음')),create('small',[x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')));
  item.append(s,copy(x.body||''));
  if(x.type==='notice'&&x.id==='e07ba2d8-6a74-41db-bf0a-202612190026'){
    if(x.eventPoster==='/files/2026-yearend-poster.webp'){
      const link=create('a',null,'notice-poster');link.href=x.eventPoster;link.target='_blank';link.rel='noopener noreferrer';
      const img=create('img');img.src=x.eventPoster;img.alt='2026 우리들의 송년의 밤 공식 안내 포스터';img.loading='lazy';img.decoding='async';link.append(img);item.append(link);
    }
    if(x.eventInquiry==='https://open.kakao.com/o/sXpm6Hti'){
      const link=create('a','카카오톡 1:1 문의','contact-kakao');link.href=x.eventInquiry;link.target='_blank';link.rel='noopener noreferrer';item.append(link);
    }
  }
  return item;
}
const application=$('#application-form');
if(application){
  const result=$('#application-status'), success=$('#application-success');
  function celebration(){
    if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;
    const layer=$('.confetti',success), shades=['#ff692b','#ff9566','#ffe2c1','#f6f4f0','#b74e21'];
    const n=38;for(let i=0;i<n;i++){
      const span=create('span'), a=(i*137.5)%360*Math.PI/180, d=125+(i*37%148);
      const x=Math.cos(a)*d,y=Math.sin(a)*d;
      const vars={'--w':(4+(i*3%7))+'px','--h':(5+(i*5%9))+'px','--c':shades[i%shades.length],'--mx':(x*.72)+'px','--my':(y*.62-29)+'px','--x':x+'px','--y':(y+72)+'px','--r':(i*27-260)+'deg','--delay':(i%6*25)+'ms','--duration':(1200+i%7*87)+'ms'};
      Object.keys(vars).forEach(key=>span.style.setProperty(key,vars[key]));layer.append(span);
    }
    setTimeout(()=>layer.replaceChildren(),2200);
  }
  application.addEventListener('submit',async(e)=>{
    e.preventDefault();const submit=$('button[type="submit"]',application),data=new FormData(application);
    if(submit.disabled)return;
    const fields=['name','studentNumber','phone','email','website'];
    const payload=Object.fromEntries(fields.map(key=>[key,String(data.get(key)||'').trim()]));
    payload.consent=data.get('consent')==='on';
    if(!payload.consent){alertIn(result,'개인정보 수집 및 이용 동의를 확인해 주세요.',true);return;}
    if(fields.slice(0,4).some(x=>!payload[x])){alertIn(result,'이름, 학번, 전화번호, 이메일을 모두 입력해 주세요.',true);return;}
    const controller=new AbortController(), tm=setTimeout(()=>controller.abort(),timeoutMs);
    submit.disabled=true;alertIn(result,'접수 중입니다.');
    try{
      const response=await fetch('/api/applications',{...json(payload),credentials:'same-origin',cache:'no-store',signal:controller.signal});
      const body=await response.json().catch(()=>null);
      if(response.status!==202||body?.ok!==true)throw new Error(typeof body?.error==='string'?body.error:'접수되지 않았습니다. 잠시 뒤 다시 시도해 주세요.');
      application.reset();application.hidden=true;success.hidden=false;
      $('#application-success-title').focus();
      celebration();
    }catch(e){alertIn(result,e.name==='AbortError'?'접수 상태를 확인하지 못했습니다. 잠시 뒤 다시 시도해 주세요.':e.message||'접수하지 못했습니다.',true);}
    finally{clearTimeout(tm);submit.disabled=false;}
  });
  return;
}
if(document.body.dataset.admin==='yes'){
  const q=$('#queue'), z=$('#queue-status'), nc=$('#notice-form');
  async function queue(){
    alertIn(z,'검토함을 불러오는 중입니다.');q.setAttribute('aria-busy','true');q.replaceChildren();
    try{
      const {items}=await req('/api/admin/queue');
      if(!Array.isArray(items))throw new Error('검토함을 읽을 수 없습니다.');
      alertIn(z,items.length?'':'검토할 게시물이 없습니다.');
      for(const x of items){
        const item=create('article',null,'queue-item'), title=create('h3',x.title||allLabels[x.type]||'제안');
        const state={pending:'검토 대기',approved:'공개',reviewed:'확인 완료',hidden:'숨김',rejected:'반려'};
        item.append(create('small',[allLabels[x.type]||'제안',state[x.status]||x.status,x.nickname,fmt(x.createdAt)].filter(Boolean).join(' · ')),title,copy(x.body||''));
        if(x.type==='interest'&&x.contact)item.append(create('p','회신 이메일: '+x.contact,'muted'));
        const src=media(x.mediaUrl);if(src){const img=create('img');img.src=src;img.alt=x.title||'검토용 사진';item.append(img);}
        if(x.type==='application'){
          const details=create('dl',null,'queue-private');
          for(const [label,key] of [['이름','name'],['학번','studentNumber'],['전화번호','phone'],['이메일','email']]){
            details.append(create('dt',label),create('dd',x[key]||''));
          }
          item.append(details);
        }
        const acts=x.type==='application'?(x.status==='pending'?[['approve','확인 완료'],['reject','신청서 삭제']]:(x.status==='reviewed'?[['reject','신청서 삭제']]:[])):
          (x.status==='pending'?[['approve',x.type==='interest'?'확인 완료':'공개 승인'],['reject','반려']]:(x.status==='approved'&&x.type!=='interest'?[['hide','공개 숨기기']]:[]));
        const result=create('p','','message');result.setAttribute('role','status');
        for(const [action,title] of acts){
          const b=create('button',title,'button '+(action==='approve'?'primary':'secondary'));b.type='button';
          b.addEventListener('click',async()=>{
            if(action!=='approve'&&!confirm(x.type==='application'?'신청서를 삭제하면 복원할 수 없습니다. 삭제하시겠어요?':title+' 하시겠어요?'))return;
            const buttons=$$('button',item);buttons.forEach(x=>x.disabled=true);
            try{await req('/api/admin/moderate',json({id:x.id,action}));await queue();}
            catch(e){alertIn(result,e.message||'처리 중 문제가 발생했습니다.',true);buttons.forEach(x=>x.disabled=false);}
          });
          item.append(b);
        }
        item.append(result);q.append(item);
      }
    }catch(e){alertIn(z,e.message||'검토함을 읽을 수 없습니다.',true);const b=create('button','다시 불러오기','button secondary');b.type='button';b.addEventListener('click',queue);q.append(b);}
    finally{q.setAttribute('aria-busy','false');}
  }
  nc?.addEventListener('submit',async(e)=>{e.preventDefault();const b=$('button[type="submit"]',nc), z=$('.message',nc), d=new FormData(nc);b.disabled=true;alertIn(z,'게시하는 중입니다.');
    try{await req('/api/admin/notices',json({title:d.get('title'),body:d.get('body'),pinned:d.get('pinned')==='true'})); nc.reset(); alertIn(z,'공지를 게시했습니다.');await queue();}
    catch(e){alertIn(z,e.message||'공지 게시에 실패했습니다.',true);}
    finally{b.disabled=false;}
  });
  queue();return;
}

const board=$('#community'), feed=$('#feed'), status=$('#board-status'), write=$('#compose');
let current=null, sequence=0, schoolChecked=false;
const schoolMirror=$('#school-mirror'), schoolList=$('#school-mirror-list');
async function schoolNews(){
  if(schoolChecked||!schoolMirror||!schoolList)return;schoolChecked=true;
  try{
    const data=await req('/school-notices?format=json');
    if(!Array.isArray(data?.notices))return;
    const observed=data.notices.filter(item=>typeof item?.sourceURL==='string'&&
      /^https:\/\/www\.gjcu\.ac\.kr\/05_uniLife\/showBoardDetail\?code=C0&num=[1-9][0-9]{0,17}$/.test(item.sourceURL)
      &&typeof item.title==='string'&&typeof item.summary==='string'&&/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(item.publishedDate)).slice(0,3);
    if(!observed.length)return;
    for(const item of observed){
      const li=create('li'), a=create('a',item.title);a.href=item.sourceURL;a.rel='noopener noreferrer';a.target='_blank';
      const when=create('time',item.publishedDate);when.dateTime=item.publishedDate;
      li.append(when,a,create('p',item.summary));schoolList.append(li);
    }
    if(current==='notice')schoolMirror.hidden=false;
  }catch(e){schoolChecked=false;}
}
async function show(type){
  if(!Object.hasOwn(publicLabels,type))return;
  current=type; const ticket=++sequence;
  if(schoolMirror){schoolMirror.hidden=type!=='notice'||!schoolList.childNodes.length;if(type==='notice')void schoolNews();}
  $$('.board-tabs [data-board-link]').forEach(x=>x.dataset.boardLink===type?x.setAttribute('aria-current','page'):x.removeAttribute('aria-current'));
  write.hidden=type==='notice';write.dataset.compose=type;write.textContent=type==='photo'?'활동사진 제안':'새 글 제안';
  feed.setAttribute('aria-busy','true');feed.replaceChildren();alertIn(status,publicLabels[type]+'을 불러오는 중입니다.');
  try{
    const {posts}=await req('/api/posts?type='+type);if(ticket!==sequence)return;
    if(!Array.isArray(posts))throw new Error('게시글을 읽을 수 없습니다.');
    const valid=posts.filter(x=>x&&x.type===type);
    alertIn(status,valid.length?valid.length+'개의 게시물':'');
    if(!valid.length){const empty={notice:'아직 등록된 공지사항이 없습니다.',discussion:'아직 공개된 글이 없습니다. 나누고 싶은 이야기가 있다면 새 글을 제안해 주세요.',photo:'아직 공개된 활동사진이 없습니다. 공유할 사진을 운영진에게 제안해 주세요.'};feed.append(create('div',empty[type],'empty'));return;}
    if(type==='photo'){const grid=create('div',null,'photo-grid');grid.append(...valid.map(photoEntry));feed.append(grid);}
    else feed.append(...valid.map(textEntry));
  }catch(e){if(ticket!==sequence)return;alertIn(status,e.message||'게시글을 불러오지 못했습니다.',true);const b=create('button','다시 불러오기','button secondary');b.type='button';b.addEventListener('click',()=>show(type));feed.append(b);}
  finally{if(ticket===sequence)feed.setAttribute('aria-busy','false');}
}
function route(scroll){
  const name=location.hash.slice(1);
  if(Object.hasOwn(publicLabels,name)){
    if(current!==name)show(name);
    if(scroll)board.scrollIntoView({block:'start'});
  } else if(current===null)show('notice');
}
$$('[data-board-link]').forEach(a=>a.addEventListener('click',(e)=>{
  if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
  const type=a.dataset.boardLink;if(!Object.hasOwn(publicLabels,type))return;
  e.preventDefault();if(location.hash!=='#'+type)history.pushState(null,'','#'+type);route(true);
}));
addEventListener('hashchange',()=>route(true));
route(Boolean(location.hash));

const modal=$('#compose-dialog'), form=$('#compose-form'), output=$('.message',form);
const imgInput=$('[name="photo"]',form), photoFields=$('#photo-fields'), postConsent=$('#post-consent'), nickname=$('[name="nickname"]',form), typeField=$('[name="type"]',form);
let opener=null;
function openForm(kind,button){
  const isPhoto=kind==='photo';if(!isPhoto&&kind!=='discussion')return;
  form.reset();alertIn(output,'');$('[type="submit"]',form).disabled=false;opener=button;
  typeField.value=kind;
  $('#compose-title').textContent=isPhoto?'활동사진 제안':'게시판에 글 제안';
  $('#compose-help').textContent='등록 내용은 운영진 승인 후 공개됩니다. 학번, 전화번호, 주소 등 개인정보는 적지 말아 주세요.';
  $('#author-text').textContent='작성자 표시 이름 (별명)';
  $('#body-label').textContent='내용';
  
  photoFields.hidden=!isPhoto;imgInput.required=isPhoto;
  $('[name="consent"]',form).required=isPhoto;
  $('input',postConsent).required=true;
  if(!modal.open)modal.showModal();
  nickname.focus();
}
document.addEventListener('click',(e)=>{
 const b=e.target.closest?.('[data-compose]');if(b)openForm(b.dataset.compose,b);
});
$('[data-close]',modal).addEventListener('click',()=>modal.close());
modal.addEventListener('close',()=>{opener?.focus();opener=null;});
async function cleanPhoto(file){
  if(!(file instanceof File)||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size===0||file.size>3*1024*1024)throw new Error('3 MB 이하의 JPG, PNG, WebP 사진을 선택해 주세요.');
  const url=URL.createObjectURL(file);let img=new Image();
  try{
    await new Promise((resolve,reject)=>{img.onload=resolve;img.onerror=()=>reject(new Error('이 사진을 읽을 수 없습니다.'));img.src=url;});
    if(!img.naturalWidth||!img.naturalHeight||img.naturalWidth*img.naturalHeight>36000000)throw new Error('사진 해상도가 너무 큽니다. 작은 사진으로 다시 올려 주세요.');
    const canvas=document.createElement('canvas'), scale=Math.min(1,1600/Math.max(img.naturalWidth,img.naturalHeight));
    canvas.width=Math.max(1,Math.round(img.naturalWidth*scale));canvas.height=Math.max(1,Math.round(img.naturalHeight*scale));
    const ctx=canvas.getContext('2d');if(!ctx)throw new Error('이 브라우저에서 사진을 준비하지 못했습니다.');
    ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(img,0,0,canvas.width,canvas.height);
    const jpg=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.88));
    if(!jpg||!jpg.size||jpg.size>3*1024*1024)throw new Error('이 사진을 준비하지 못했습니다. 작은 사진으로 다시 시도해 주세요.');
    return new File([jpg],'activity.jpg',{type:'image/jpeg'});
  }finally{URL.revokeObjectURL(url);img=null;}
}
form.addEventListener('submit',async(e)=>{
 e.preventDefault();const btn=$('[type="submit"]',form),d=new FormData(form),type=String(d.get('type'));btn.disabled=true;alertIn(output,'보내는 중입니다.');
 try{
   let option;
   if(type==='photo'){
     if(d.get('consent')!=='true'||d.get('postConsent')!=='true')throw new Error('사진과 게시물 공개 동의를 확인해 주세요.');
     const photo=await cleanPhoto(d.get('photo'));const payload=new FormData();
     for(const key of ['type','title','body','nickname','consent','website'])payload.set(key,d.get(key)||'');
     payload.set('photo',photo);option={method:'POST',body:payload};
   }else{
     const consent=d.get('postConsent')==='true';if(!consent)throw new Error('동의 항목을 확인해 주세요.');
     option=json({type,title:d.get('title'),body:d.get('body'),nickname:d.get('nickname'),consent,website:d.get('website')||''});
   }
   await req('/api/submissions',option);form.reset();alertIn(output,'등록 제안을 접수했습니다. 승인되면 공개 목록에서 볼 수 있습니다.');
 }catch(e){alertIn(output,e.message||'제안 등록에 실패했습니다. 잠시 뒤 다시 시도해 주세요.',true);}
 finally{btn.disabled=false;}
});
})();
