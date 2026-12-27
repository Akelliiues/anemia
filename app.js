const icons={check:'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',book:'<path d="M12 6v15M3 4c4-1 7 0 9 2 2-2 5-3 9-2v15c-4-1-7 0-9 2-2-2-5-3-9-2z"/>',sound:'<path d="M3 9v6h4l5 4V5L7 9H3m13 0a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/>',hospital:'<path d="M4 21V4h16v17M2 21h20M9 21v-5h6v5m-3-14v6M9 10h6"/>',refresh:'<path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-5l3 6M4 12l3 6a7 7 0 0 0 12-5"/>',alert:'<path d="M12 3 2 21h20L12 3Zm0 6v5m0 3v1"/>',phone:'<path d="M7 3H4a1 1 0 0 0-1 1c0 9 8 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a14 14 0 0 1-7-7l2-2z"/>',arrow:'<path d="M19 12H5m6 6-6-6 6-6"/>'};
Object.assign(icons,{
 lock:'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>',
 star:'<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9Z"/>',
 person:'<circle cx="12" cy="7" r="3"/><path d="M5 21v-3a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v3"/>',
 share:'<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m9 10 6-4m-6 8 6 4"/>',
 qr:'<path d="M3 3h6v6H3zM15 3h6v6h-6zM3 15h6v6H3zM13 13h4v4h4v4h-4m-4 0v-4m8-4v2"/>',
 student:'<path d="m2 9 10-5 10 5-10 5zM6 11v5c4 3 8 3 12 0v-5m4-2v7"/>',
 menu:'<path d="M4 6h16M4 12h16M4 18h16"/>',
 search:'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>',
 close:'<path d="m6 6 12 12M18 6 6 18"/>',
 pause:'<path d="M9 5v14m6-14v14"/>',
 play:'<path d="m8 4 13 8-13 8z"/>',
 help:'<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 3 3v1m0 3h.01"/>',
 calendar:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h2m4 0h2"/>',
 pulse:'<path d="M2 12h4l3-6 4 12 3-6h6"/><path d="M5 5a9 9 0 0 1 14 0M5 19a9 9 0 0 0 14 0"/>',
 history:'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2m6 2V2M9 10h6m-6 5h6"/>',
 food:'<path d="M4 3v7a3 3 0 0 0 6 0V3M7 3v18m13-18c-4 1-5 5-5 9h5m0-9v18"/>',
 cup:'<path d="M4 9h13v4a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6V9Zm13 1h2a2 2 0 0 1 0 4h-2M3 21h16M8 3v3m5-3v3"/>',
 download:'<path d="M12 3v12m-4-4 4 4 4-4M4 16v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/>',
 chart:'<path d="M4 20h16M7 16v-4m5 4V8m5 8V4" stroke-width="2.4"/>',
 next:'<path d="m10 6 6 6-6 6"/>',
 info:'<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
 map:'<path d="M12 22s7-7 7-13a7 7 0 1 0-14 0c0 6 7 13 7 13Z"/><circle cx="12" cy="9" r="2.5"/>'
});
const illustrations={
 calendar:`<rect x="12" y="15" width="48" height="46" rx="11" fill="#b95083"/><rect x="10" y="12" width="48" height="45" rx="11" fill="#fff5fb"/><path d="M10 23a11 11 0 0 1 11-11h26a11 11 0 0 1 11 11v5H10z" fill="#e979a9"/><path d="M22 9v9m24-9v9" stroke="#823665" stroke-width="4" stroke-linecap="round"/><path d="M34 32s-7 8-7 12a7 7 0 0 0 14 0c0-4-7-12-7-12z" fill="#ce578a"/>`,
 pulse:`<path d="M36 60C24 51 9 41 9 26c0-18 19-22 27-9 8-13 27-9 27 9 0 15-15 25-27 34" fill="#a955a8"/><path d="M36 55C25 47 12 38 12 25c0-14 16-19 24-6 8-13 24-8 24 6 0 13-13 22-24 30" fill="#d87fc6"/><path d="M16 32h11l5-8 6 16 5-8h13" fill="none" stroke="#fff5fe" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>`,
 history:`<rect x="17" y="12" width="42" height="50" rx="9" fill="#5483a8"/><rect x="13" y="9" width="42" height="50" rx="9" fill="#f6fbff"/><path d="M25 8h18v10H25z" fill="#83afd4"/><rect x="19" y="25" width="30" height="14" rx="5" fill="#dceefa"/><path d="M34 28v8m-4-4h8M23 46h21m-21 6h15" stroke="#477ca8" stroke-width="2.5" stroke-linecap="round"/>`,
 food:`<circle cx="36" cy="37" r="27" fill="#91ada6"/><circle cx="36" cy="34" r="27" fill="#f8fff9"/><circle cx="36" cy="34" r="20" fill="#d8eee5"/><path d="M26 47c-9-14-2-23 13-24 1 12-3 22-13 24Z" fill="#498d75"/><path d="M36 46c1-13 8-18 17-16-2 11-8 17-17 16Z" fill="#77ae7d"/><circle cx="43" cy="23" r="7" fill="#eeb479"/>`,
 cup:`<ellipse cx="36" cy="55" rx="27" ry="8" fill="#d0ab9d"/><ellipse cx="36" cy="52" rx="27" ry="7" fill="#fff5ed"/><path d="M49 29h7a8 8 0 1 1 0 16h-7" fill="none" stroke="#a76756" stroke-width="5"/><path d="M15 27h37v12a14 14 0 0 1-14 14h-9a14 14 0 0 1-14-14z" fill="#dc917c"/><ellipse cx="33.5" cy="27" rx="18.5" ry="5.5" fill="#f2b49f"/><ellipse cx="33.5" cy="27" rx="14" ry="3.5" fill="#93564b"/><path d="M28 16c-4-4 4-5 0-10m11 10c-4-4 4-5 0-10" fill="none" stroke="#b8776b" stroke-width="2" stroke-linecap="round"/>`
};
const illustration=name=>`<svg viewBox="0 0 72 72" aria-hidden="true">${illustrations[name]}</svg>`;
const icon=name=>name==='drop'?`<img class="portal-heart-mark" src="portal-heart-clear.png" width="40" height="40" alt="">`:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name]}</svg>`;
const button=(label,go,symbol,primary=false)=>`<button class="action ${primary?'primary':''}" data-go="${go}">${icon(symbol)}${label}</button>`;
const box=name=>`<span class="iconbox">${icon(name)}</span>`;
const main=document.querySelector('#main');
const previewParams=new URLSearchParams(location.search);
const previewSlot=window.parent!==window?previewParams.get('preview_voice'):null;
const formPreview=window.parent!==window && previewParams.has('screeningPreview');
const screeningConfig=formPreview?window.parent.screeningPreview:window.screeningConfig;
const screeningVersion=screeningConfig?.version??1;
const stockQuestions=questions.slice();
if(screeningConfig?.questions)questions.splice(0,questions.length,...screeningConfig.questions.filter(q=>q.enabled));
questions.forEach((q,i)=>{
 q.id??='q'+i;
 q.exclusive??=q.id==='q3'?[4,5]:[];
 q.stock=stockQuestions.findIndex((item,index)=>q.id==='q'+index && item.prompt===q.prompt && JSON.stringify(item.options)===JSON.stringify(q.options));
});
function questionVisible(q){
 if(!q.when)return true;
 const i=questions.findIndex(other=>other.id===q.when.id);
 if(i<0||!questionVisible(questions[i]))return false;
 return [answers[i]].flat().includes(q.when.answer);
}
const levels={unknown:['คุณดูคำแนะนำต่อได้เลย','บางเรื่องยังไม่แน่ใจ จึงยังสรุประดับความเสี่ยงไม่ได้ หากนึกออก ค่อยเติมเฉพาะส่วนนั้นได้','book'],low:['คำตอบของคุณบ่งชี้ว่าความเสี่ยงโลหิตจางน้อย','มื้อต่อไปลองเพิ่มผัก และเลือกอาหารที่มีธาตุเหล็ก เช่น เนื้อไม่ติดมันหรือถั่ว หากมีอาการหรือยังเป็นกังวล ปรึกษาหน่วยบริการได้เลย','check'],medium:['ลองทบทวนคำตอบอีกนิดนะคะ','มีบางคำตอบที่ควรดูเพิ่ม ลองตอบอีกมุมได้ หรือเลือกปรึกษาหน่วยบริการเรื่องตรวจเลือดได้เลย','book'],high:['ตรวจเลือดเพื่อให้รู้ชัดขึ้นนะคะ','จากคำตอบของคุณ เราแนะนำให้ตรวจเลือดเพิ่มเติม คุณเลือกสถานที่ตรวจหรือขอให้เจ้าหน้าที่ติดต่อกลับได้ตามที่สะดวก','hospital']};
let answers=[],originalAnswers=[],bodyMeasurements=null,reviewingMissing=false,step=0,level='low',request=null,requestKind=null,requestReceipt=null,stage=0,lessonProgress=0;
let reviewed=false, reviewIndex=null;
let activityRound=null, activityQueue=Promise.resolve();
function logActivity(event,outcome=null){
 if(formPreview||!activityRound)return;
 if(event==='directory')activityRound={...activityRound,searched:true};
 const body=JSON.stringify({...activityRound,event,outcome});
 activityQueue=activityQueue.then(()=>fetch('activity.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'omit',keepalive:true,body})).catch(()=>{});
}
function startActivity(){
 activityRound=null;
 if(!globalThis.crypto?.getRandomValues||!['http:','https:'].includes(location.protocol))return;
 const bytes=crypto.getRandomValues(new Uint8Array(16));
 activityRound={formVersion:screeningVersion,id:Array.from(bytes,byte=>byte.toString(16).padStart(2,'0')).join(''),province:null};
 logActivity('start');
}
const stageNames=['รอรับเรื่อง','รับเรื่องแล้ว','ยืนยันการตรวจแล้ว'];
const note='ผลนี้สรุปความเสี่ยงจากคำตอบของคุณ การยืนยันภาวะโลหิตจางต้องอาศัยการตรวจจากหน่วยบริการ';
const back=()=>`<button class="back" data-go="back" aria-label="ย้อนกลับ" title="ย้อนกลับ">${icon('arrow')}</button>`;
const backRow=()=>back().replace('class="back"','class="back floating-back"');
function pageHeading(symbol,title,summary='',category=''){
 return `<header class="knowledge-hero page-heading">${box(symbol)}<div>${category?`<span class="eyebrow">${category}</span>`:''}<h1 class="title">${title}</h1>${summary?`<p>${summary}</p>`:''}</div></header>`;
}
const panel=(content,wide=false)=>`<section class="panel ${wide?'wide':''}">${content}</section>`;
let barChartObserver=null;
function observeBarCharts(){
 barChartObserver?.disconnect();
 if(!window.IntersectionObserver||!window.matchMedia||
    window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 const charts=main.querySelectorAll('.public-columns,.admin-month-chart,.admin-region-chart');
 if(!charts.length)return;
 barChartObserver=new window.IntersectionObserver((entries,observer)=>{
  for(const entry of entries){
   if(!entry.isIntersecting)continue;
   const bounds=entry.boundingClientRect;
   const viewport=entry.rootBounds;
   const visible=entry.intersectionRect;
   const available=viewport
    ?Math.min(bounds.width,viewport.width)*Math.min(bounds.height,viewport.height)
    :bounds.width*bounds.height;
   if(!available||visible.width*visible.height/available<.9)continue;
   entry.target.classList.replace('chart-waiting','chart-visible');
   observer.unobserve(entry.target);
  }
 },{threshold:Array.from({length:101},(_,index)=>index/100)});
 for(const chart of charts){
  chart.classList.add('chart-waiting');
  barChartObserver.observe(chart);
 }
}
const navigationStack=[];
let activeView=null;
function set(html,viewKey,preserveScroll=false){
 const scroll=preserveScroll?window.scrollY:0;
 const template=document.createElement('template');
 template.innerHTML=html;
 const key=viewKey??template.content.querySelector('h1')?.textContent??'main';
 if(activeView&&activeView.key!==key){
  const dialog=main.querySelector('dialog[open]');
  dialog?.close();
  if(navigationStack.length===64)navigationStack.shift();
  navigationStack.push({...activeView,nodes:[...main.childNodes],dialogId:dialog?.id,scroll:window.scrollY});
 }
 activeView={key,step,reviewingMissing,answers,originalAnswers,bodyMeasurements,reviewed,reviewIndex,level,directoryType,directoryListing,activityRound};
 main.querySelectorAll('[data-voice-coach] audio').forEach(audio=>audio.pause());
 main.replaceChildren(template.content);
 loadVoiceCoach();
 main.focus({preventScroll:true});
 if(window.scrollY!==scroll)window.scrollTo({top:scroll,behavior:'instant'});
 observeBarCharts();
}
function goBack(){
 const previous=navigationStack.pop();
 if(!previous)return;
 main.querySelector('dialog[open]')?.close();
 facilitySearch++;
 if(previous.answers!==answers){
  ({answers,originalAnswers,bodyMeasurements}=previous);
 }
 ({step,reviewingMissing,reviewed,reviewIndex,level,directoryType,directoryListing,activityRound}=previous);
 activeView=previous;
 main.querySelectorAll('[data-voice-coach] audio').forEach(audio=>audio.pause());
 main.replaceChildren(...previous.nodes);
 loadVoiceCoach();
 main.focus({preventScroll:true});
 window.scrollTo(0,previous.scroll);
 observeBarCharts();
 if(previous.dialogId)document.getElementById(previous.dialogId)?.showModal();
 const activity=main.querySelector('#public-activity');
 if(activity)loadPublicActivity(activity);
}
const voiceFallback={
 home:'ดูคำแนะนำหลังตอบแบบประเมิน แล้วเลือกขั้นตอนที่เหมาะกับคุณ',
 unknown:'ขอบคุณที่ตอบเท่าที่จำได้ค่ะ แบบประเมินนี้ยังสรุประดับความเสี่ยงไม่ได้ คุณอ่านคำแนะนำต่อได้เลย หากนึกข้อมูลออก ค่อยกลับมาเติม หรือเลือกดูช่องทางปรึกษาหน่วยบริการได้ค่ะ',
 low:'จากคำตอบของคุณ ผลเบื้องต้นบ่งชี้ว่าความเสี่ยงโลหิตจางน้อยค่ะ มื้อต่อไปลองเพิ่มผัก และเลือกอาหารที่มีธาตุเหล็ก เช่น เนื้อไม่ติดมันหรือถั่ว หากมีอาการหรือยังเป็นกังวล ปรึกษาหน่วยบริการได้เลยค่ะ',
 medium:'มีบางคำตอบที่ควรดูเพิ่มค่ะ คุณลองตอบอีกมุม หรือเลือกปรึกษาหน่วยบริการเรื่องตรวจเลือดได้เลย',
 high:'เราแนะนำให้ตรวจเลือดเพิ่มเติมเพื่อให้รู้ชัดขึ้นค่ะ คุณเลือกสถานที่ตรวจหรือขอให้เจ้าหน้าที่ติดต่อกลับได้ตามที่สะดวก'
};
let voiceCoachRequest;
const audioUI=(key,homeCard=false,article=false)=>`<section class="${homeCard?'card':'status'} voice-coach" data-voice-coach="${key}" ${article?'data-voice-article hidden':''}>
 <div><div class="voice-coach-heading"><button type="button" class="voice-speaker iconbox" aria-label="ฟังเสียงคำแนะนำ" disabled>${icon('sound')}</button><strong>${homeCard?'ตัวอย่างคำแนะนำ':'Voice Coach : ฟังสิ คุณหมอจะเล่าให้ฟัง'}</strong></div>
 <p data-voice-copy>${voiceFallback[key]??''}</p><audio controls preload="none" hidden aria-label="ฟังคำแนะนำ"></audio>
 <small data-voice-error role="status"></small></div></section>`;
function loadVoiceCoach(){
 const cards=[...main.querySelectorAll('[data-voice-coach]')];
 if(!cards.length)return;
 voiceCoachRequest??=fetch(previewSlot?'dashboard.php?view=voice-coach&slot='+encodeURIComponent(previewSlot)+'&preview_voice='+(previewParams.get('edition')==='draft'?'draft':'published'):'voice-coach.php').then(response=>response.ok?response.json():null)
  .then(data=>data?.slots??null).catch(()=>null);
 voiceCoachRequest.then(slots=>{
  for(const card of cards){
   const key=card.dataset.voiceCoach;
   const entry=slots?.[key];
   const hasAudio=Number(entry?.has_audio)===1;
   const copy=card.querySelector('[data-voice-copy]');
   if(card.hasAttribute('data-voice-article')){
    const original=knowledge.find(article=>article[0]===key)?.[5].join(' ');
    const showCopy=Boolean(entry?.display_text && entry.display_text!==original);
    copy.hidden=!showCopy;
    card.hidden=!hasAudio&&!showCopy;
   }
   if(card.hasAttribute('data-voice-article')){
    const article=card.closest('[data-knowledge-article]');
    const positions=['start','middle','end'];
    const mediaAt=(position,fallback)=>article?.querySelector('[data-knowledge-media="'+(positions.includes(position)?position:fallback)+'"]');
    mediaAt(entry?.audio_position,'end')?.append(card);
    if(entry?.video_url){
     const slot=mediaAt(entry.video_position,'middle');
     if(slot&&!slot.querySelector('video')){
      const video=document.createElement('video');
      video.className='knowledge-article-video';
      video.controls=true;
      video.playsInline=true;
      video.preload='none';
      video.setAttribute('aria-label','วิดีโอประกอบบทความ');
      const url=new URL(entry.video_url,location.href);
      if(url.origin===location.origin||url.protocol==='https:'){
       video.src=url.href;
       slot.prepend(video);
      }
     }
    }
   }
   if(entry?.display_text)copy.textContent=entry.display_text;
   const audio=card.querySelector('audio');
   if(!hasAudio || audio.hasAttribute('src'))continue;
   const speaker=card.querySelector('.voice-speaker');
   const updateSpeaker=()=>{
    speaker.dataset.playing=String(!audio.paused);
    speaker.setAttribute('aria-label',audio.paused?'ฟังเสียงคำแนะนำ':'พักเสียงคำแนะนำ');
   };
   speaker.addEventListener('click',()=>{
    if(audio.paused)audio.play().catch(()=>{});
    else audio.pause();
   });
   for(const event of ['play','pause','ended'])audio.addEventListener(event,updateSpeaker);
   audio.addEventListener('error',()=>{
    speaker.disabled=true;
    audio.hidden=true;
    card.querySelector('[data-voice-error]').textContent='เปิดไฟล์เสียงไม่ได้ อ่านคำแนะนำด้านบนได้ค่ะ';
   },{once:true});
   audio.src=entry.audio_url??('voice-coach.php?audio='+encodeURIComponent(key));
   audio.hidden=false;
   speaker.disabled=false;
  }
 });
}
function publicFeatures(){
 const entries=[
  ['check','รู้ว่าควรทำอะไรต่อ หลังเห็นผลคัดกรอง','ตอบคำถามเรื่องอาการและพฤติกรรมใกล้ตัว แล้วดูคำแนะนำเบื้องต้นที่สอดคล้องกับผลของคุณ','เริ่มประเมิน','index.html?view=start'],
  ['hospital','ค้นหาหน่วยบริการใกล้คุณ','ดูเส้นทางไปโรงพยาบาลหรือ รพ.สต. และดูว่าที่ไหนเปิดรับคำขอออนไลน์','ค้นหาหน่วยบริการ','index.html?view=facility-directory'],
  ['calendar','เปลี่ยนคำแนะนำให้เป็นสิ่งที่ทำได้ทุกสัปดาห์','กิจกรรม 12 สัปดาห์แบ่งการเรียนรู้เป็นช่วงสั้น ๆ ให้ลองทำและกลับมาดูความคืบหน้าในบัญชีของคุณได้','ดูกิจกรรม 12 สัปดาห์','participant-programme.php'],
  ['history','ติดตามคำขอได้ด้วยตัวเอง','ใช้เลขคำขอหรือ QR จากใบรับคำขอเพื่อดูสถานะล่าสุด','ติดตามคำขอ','index.html?view=track'],
  ['sound','Voice Coach','ฟังคำแนะนำประกอบผลคัดกรองและบทความที่มีเสียงเผยแพร่']
 ];
 set(panel(`<div class="feature-pitch">${pageHeading('check','รู้ความเสี่ยง แล้ววางแผนดูแลตัวเองต่อ','Anemia Portal เชื่อมการคัดกรองภาวะโลหิตจาง การเรียนรู้ และการเข้าถึงหน่วยบริการไว้ในที่เดียว')}</div>
 <div class="feature-grid feature-orbit">
  <svg class="feature-orbit-links" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
   <path d="M0 25L50 50L100 25M0 75L50 50" vector-effect="non-scaling-stroke"/>
   <path class="feature-orbit-link-fourth" d="M100 75L50 50" vector-effect="non-scaling-stroke"/>
  </svg>
  <div class="feature-hub">${icon('drop')}<strong>Anemia Portal</strong><span>คัดกรอง · เรียนรู้ · ติดตาม</span></div>
  ${entries.map(([symbol,title,description,label,url])=>`
   <article class="feature-card${url?'':' feature-card-voice'}">
    <span class="feature-card-icon">${icon(symbol)}</span><h2>${title}</h2>
    <p>${description}</p>${url?`<a href="${url}">${label} ${icon('next')}</a>`:`<details class="feature-voice-preview"><summary>เปิดตัวอย่างคำแนะนำ</summary>${audioUI('home')}</details>`}
   </article>`).join('')}</div>`,true));
}
function project(){
 set(panel(`${backRow()}${pageHeading('history','เกี่ยวกับโครงการ','ประเมินภาวะโลหิตจางด้วยตนเอง เรียนรู้ และติดตามการเข้ารับบริการ')}
 <div class="grid project-grid"><section class="card">${box('check')}<h2>แบบประเมินและคำแนะนำ</h2><p>แบบประเมิน V${screeningVersion} สำหรับหญิงอายุ 15–49 ปี มีคำถามคัดกรองสูงสุด ${questions.length} ข้อ และคำถามพื้นที่</p>${button('ลองประเมิน','start','check')}</section>
 <section class="card">${box('book')}<h2>พิชิตโลหิตจาง 12 สัปดาห์</h2><p>แนวทางเรียนรู้ ติดตาม และวัดผลก่อน–หลัง จากเอกสาร Connected Anemia Pipeline</p>${button('เปิดคลังความรู้','learn','book')}</section>
 <section class="card">${box('chart')}<h2>การติดตามและรายงาน</h2><p>ร่างตัวชี้วัดครอบคลุมผลประเมิน การเข้าโปรแกรม การส่งต่อ การตรวจ และความรู้ก่อน–หลัง</p>${button('ดูข้อมูลภาพรวม','open-data','chart')}</section></div>
 <p class="notice">ข้อมูลและเกณฑ์ในหน้าสาธิตใช้แสดงรูปแบบการทำงานของโครงการ</p>`,true));
}
function homeActionCard(label,summary,route,symbol){
 return `<button type="button" class="card home-action-card" data-go="${route}">
 <span class="home-card-title">${box(symbol)}<strong>${label}</strong>${icon('next')}</span>
 <span class="home-action-copy">${summary}</span></button>`;
}
function home(){set(`<section class="hero"><div><span class="eyebrow">สำหรับผู้หญิงอายุ 15–49 ปี</span><h1><i class="home-title-icon">${icon('pulse')}</i>มาดูแลสุขภาพ<span>ของเรากัน</span></h1><p>ลองตอบเรื่องใกล้ตัว เช่น รอบเดือน อาการช่วงนี้ และอาหารที่กิน แล้วดูคำแนะนำเบื้องต้นเกี่ยวกับภาวะโลหิตจาง</p><div class="actions">${button('เริ่มตอบได้เลย','start','check',true)}${button('เรียนรู้เรื่องโลหิตจาง','learn','book')}${button('ชวนเพื่อน','team-challenge','share')}</div></div><div class="hero-art" aria-hidden="true"><span class="halo">${icon('drop')}</span><span class="hero-ring ring-inner"></span><span class="hero-ring ring-outer"></span><img class="hero-portrait" src="hero-women.webp" alt="" decoding="async" width="520" height="337"><span class="hero-pattern"></span></div></section><div class="grid">${homeActionCard('ประเมินได้ทันที','ตอบเท่าที่จำได้ ข้อไหนไม่แน่ใจมีตัวเลือกให้','start','check')}${audioUI('home',true)}<section class="card"><h3 class="home-card-title">${box('hospital')}<span>ติดตามคำขอตรวจ</span></h3><p>ดูว่าหน่วยบริการรับเรื่องแล้วหรือยัง</p>${button('ดูสถานะของฉัน','track','hospital')}</section></div>`);}
const optionHints={
 3:['รู้สึกเวียนหัว','รู้สึกล้าหรือไม่มีแรง','รู้สึกเหนื่อยง่ายกว่าที่เคย','รู้สึกว่าหัวใจเต้นแรงหรือเร็ว','เลือกข้อนี้ได้ข้อเดียว','เลือกข้อนี้หากนึกไม่ออก'],
 4:['นับเฉพาะครั้งที่ชุ่มเต็มแผ่น','นับเฉพาะครั้งที่ชุ่มเต็มแผ่น'],
 6:['นับมื้อในวันทั่วไปของคุณ','นับมื้อในวันทั่วไปของคุณ','นับมื้อในวันทั่วไปของคุณ']
};
const optionSymbols={
 0:['15','25','35','…'],
 3:['pulse','pulse','pulse','pulse','—','?'],
 4:['calendar','calendar','?','—'],
 5:['≤7','>7','>7','?'],
 6:['1','2','3+','?'],
 8:['<3','3+','?'],
 9:['<3','3+','?']
};
function optionCard(option,index,selected,symbol,hint,attribute){
 const artwork=illustrations[symbol]?illustration(symbol):icons[symbol]?icon(symbol):symbol;
 return `<button class="choice option-card" aria-pressed="${selected}" ${attribute}="${index}">
 <span class="option-art" aria-hidden="true">${artwork}</span>
 <span class="option-copy"><strong>${option}</strong>${hint?`<small>${hint}</small>`:''}</span>
 <span class="option-state" aria-hidden="true">${icon(selected?'check':'next')}</span></button>`;
}
function question(preserveScroll=false){
 if(!preserveScroll)logActivity('item_'+(step+1));
 const {topic,symbol,cue,prompt,options,multi,measurements}=questions[step];
 const displayStep=questions.slice(0,step+1).filter(questionVisible).length+(step>=3?1:0);
 const displayTotal=questions.filter(questionVisible).length+1;
 const selected=multi?(answers[step]??[]):[answers[step]];
 const progressLabel=step===0?'เริ่มกันเลย':step===questions.length-1?'เรื่องสุดท้ายแล้ว':step>=7?'ใกล้ดูผลแล้ว':'ค่อย ๆ ตอบทีละเรื่อง';
 set(panel(`${backRow()}<div class="question-top"><span class="progress-caption">${progressLabel}</span></div>
 <div class="question-progress" role="progressbar" aria-label="ความคืบหน้าการประเมิน" aria-valuemin="0" aria-valuemax="${displayTotal}" aria-valuenow="${displayStep}"><span style="width:${displayStep/displayTotal*100}%"></span></div>
 <div class="question-scene scene-${symbol}"><div class="topic-copy"><span class="question-topic">${icon(symbol)} ${topic}</span><h1 class="title">${prompt}</h1><p>${cue}</p></div><span class="topic-art">${illustration(symbol)}</span></div>
 ${measurements?measurementFields():`<div class="question-options">${options.map((option,i)=>optionCard(option,i,selected.includes(i),optionSymbols[questions[step].stock]?.[i]??(i===options.length-1?'?':symbol),optionHints[questions[step].stock]?.[i],'data-answer')).join('')}</div>`}
 ${multi?`<button class="action primary" data-go="next-multi" ${selected.length?'':'disabled'}>ไปต่อ ${icon('next')}</button>`:''}
 ${questions[step].required===false?button('ข้ามข้อนี้','skip-optional','next'):''}
 <aside class="answer-note">${icon('book')} <span>${multi?'เลือกได้หลายคำตอบ':'ตอบตามที่จำได้ ถ้าไม่แน่ใจใช้ตัวเลือกที่มีได้'}</span></aside>`),`question:${step}:${reviewingMissing}`,preserveScroll);
}
function assessmentArea(){
 const provinces=[...nationalProvinces].sort((a,b)=>a[1].localeCompare(b[1],'th'));
 set(panel(`${backRow()}<div class="question-top"><span class="progress-caption">ข้อ 4 จาก ${questions.length+1}</span></div>
 <div class="question-progress" role="progressbar" aria-label="ความคืบหน้าการประเมิน" aria-valuemax="${questions.length+1}" aria-valuenow="4"><span style="width:${4/(questions.length+1)*100}%"></span></div>
 ${pageHeading('map','ปกติคุณอาศัยอยู่จังหวัดไหน?','ใช้สรุปผลตามพื้นที่ ข้อมูลข้อนี้ไม่มีผลต่อคะแนนคัดกรอง')}
 <form id="assessment-area" class="measurements">
  <label>จังหวัด<select name="province" required><option value="">เลือกจังหวัด</option>${provinces.map(([code,name])=>`<option value="${code}" ${activityRound?.province===String(code)?'selected':''}>${name}</option>`).join('')}</select></label>
  <fieldset class="signal-scenarios"><legend>ตรงกับจังหวัดตามทะเบียนบ้านไหม?</legend>
   ${[['same','ตรงกัน'],['different','คนละจังหวัด']].map(([value,label])=>`<label class="signal-option"><input type="radio" name="match" value="${value}" required ${activityRound?.match===value?'checked':''}><span>${label}</span></label>`).join('')}
  </fieldset>
  <button type="submit" class="action primary">ไปต่อ ${icon('next')}</button>
 </form>`),'assessment-area');
}
document.addEventListener('submit',event=>{
 if(event.target.id!=='assessment-area')return;
 event.preventDefault();
 const data=new FormData(event.target);
 const province=data.get('province'),match=data.get('match');
 if(!nationalProvinces.some(([code])=>String(code)===province)||!['same','different'].includes(match))return;
 if(activityRound){
  activityRound={...activityRound,province,match};
  logActivity('area',match);
 }
 continueAssessment(3);
});
function measurementFields(){
 return `<form id="measurements" class="measurements" novalidate>
 <div class="measurement-grid">
 <label>น้ำหนัก (กิโลกรัม)<input name="weight" type="number" inputmode="decimal" step="any" placeholder="เช่น 52" value="${bodyMeasurements?.weight??''}"></label>
 <label>ส่วนสูง (เซนติเมตร)<input name="height" type="number" inputmode="decimal" step="any" placeholder="เช่น 160" value="${bodyMeasurements?.height??''}"></label>
 </div>
 <p class="notice" id="measurement-message" role="status"></p>
 <div class="actions"><button class="action primary" type="submit">ไปต่อ ${icon('next')}</button>
 <button class="action" type="button" data-go="skip-measurements">${icon('help')}จำไม่ได้หรือไม่ทราบ</button></div>
 </form>`;
}
document.addEventListener('submit',event=>{
 if(event.target.id!=='measurements')return;
 event.preventDefault();
 const {weight,height}=event.target.elements;
 const weightValue=Number(weight.value),heightValue=Number(height.value);
 if(!(weightValue>0&&weightValue<=500&&heightValue>=50&&heightValue<=250)){
  document.querySelector('#measurement-message').textContent='ลองตรวจตัวเลขอีกครั้ง น้ำหนักใช้กิโลกรัมและส่วนสูงใช้เซนติเมตร';
  (weightValue>0&&weightValue<=500?height:weight).focus();
  return;
 }
 bodyMeasurements={weight:weightValue,height:heightValue};
 answerQuestion(weightValue/(heightValue/100)**2<18.5?0:1);
});
const nextSteps={
 low:{title:'อ่านวิธีดูแลตัวเอง',description:'เปิดเรื่องที่สนใจและดูคำแนะนำที่นำไปใช้ได้',route:'learn',symbol:'book'},
 medium:{title:'เริ่มจากบทเรียนสั้น ๆ',description:'อ่านหรือฟังบทแรกก่อน แล้วค่อยเลือกว่าจะทำอะไรต่อ',route:'learn',symbol:'book'},
 high:{title:'เลือกสถานที่ตรวจ',description:'ดูหน่วยบริการและวิธีเข้ารับการตรวจ',route:'facilities',symbol:'hospital'},
 unknown:{title:'อ่านคำแนะนำได้เลย',description:'ดูขั้นตอนที่เลือกทำได้ แม้ยังจำข้อมูลได้ไม่ครบ',route:'learn',symbol:'book'}
};
const assessmentBands=[
 {risk:'low',label:'ต่ำ',minimum:0},
 {risk:'medium',label:'ปานกลาง',minimum:screeningConfig?.medium??10},
 {risk:'high',label:'สูง',minimum:screeningConfig?.high??14}
];
function assessmentResult(){
 if(missingAnswerIndex()!==-1)return {total:null,risk:'unknown'};
 let total=0;
 questions.forEach((question,index)=>{
  if(!questionVisible(question)||answers[index]==null)return;
  const selected=question.multi?answers[index]:[answers[index]];
  for(const item of selected)total+=question.points[item];
 });
 const band=assessmentBands.findLast(item=>total>=item.minimum);
 return {total,risk:band.risk};
}
function assessmentScoreCard(result=originalAnswers.length?assessmentResult():null){
 if(!result)return '';
 const {total,risk}=result;
 const current=assessmentBands.find(item=>item.risk===risk);
 const criteria=assessmentBands.map(({risk:band,label,minimum},index)=>{
  const next=assessmentBands[index+1];
  const range=next?minimum+'–'+(next.minimum-1):minimum+' ขึ้นไป';
  return `<span class="${band===risk?'is-current':''}">${label} ${range}</span>`;
 }).join('');
 return `<section class="assessment-score-card" aria-label="คะแนนคัดกรองเบื้องต้น">
  <div class="assessment-score-head"><strong>คะแนนรวม ${total===null?'ยังคำนวณไม่ได้':total+' คะแนน'}</strong>
   <span>ความเสี่ยง${current?current.label:'ยังสรุปไม่ได้'}</span></div>
  <div class="assessment-score-criteria"><b>เกณฑ์คะแนน V${screeningVersion}</b>${criteria}</div>
 </section>`;
}
function result(showWarning=false){
 const scoreCard=assessmentScoreCard();
 const flagged=['medium','high'].includes(level);
 const needsReview=flagged&&!reviewed;
 const [title,defaultMessage,symbol]=levels[level];
 const message=screeningConfig?.messages?.[level]||defaultMessage;
 const next=level==='medium'&&needsReview?{title:'ลองตอบอีกมุม',description:'ทบทวนคำตอบที่มีผลต่อการคัดกรอง',route:'review-risk',symbol:'refresh'}:nextSteps[level];
 const hasMissing=missingAnswerIndex()!==-1;
 const reviewAction=hasMissing?button('เติมเฉพาะเรื่องที่ไม่แน่ใจ','review-missing','refresh'):button('ทบทวนคำตอบ','review-risk','refresh');
 set(panel(`<div class="result-view">${backRow()}
 <section class="result-summary status ${level}"><div class="result-copy"><span class="small">${level==='unknown'?'ขอบคุณที่ตอบเท่าที่จำได้':'ผลคัดกรองเบื้องต้น · ฉบับทดลอง'}</span><h1 class="title">${title}</h1><p>${message}</p></div><div class="result-art" aria-hidden="true"><span class="result-orbit orbit-wide"></span><span class="result-orbit orbit-inner"></span><span class="result-emblem">${illustration(level==='high'?'history':level==='low'?'pulse':'calendar')}</span><span class="result-satellite">${icon(symbol)}</span><span class="result-glint">✦</span></div></section>
 ${scoreCard}
 <section class="card result-next"><h2>ทำอะไรต่อได้บ้าง?</h2>
 <button class="primary next-card" data-go="${next.route}">${box(next.symbol)}<span><strong>${next.title}</strong><small>${next.description}</small></span>${icon('next')}</button>
 <div class="result-links">${['low','medium'].includes(level)?`<a class="action" href="participant-programme.php">${icon('book')}เข้ากิจกรรมเรียนรู้ 12 สัปดาห์</a>`:''}${level==='high'?'':button('ดูสถานที่ตรวจ','facilities','hospital')}${button('ขอให้เจ้าหน้าที่ติดต่อกลับ','callback-directory','phone')}</div></section>
 ${audioUI(level)}
 <div class="actions"><a class="action" href="participant-account.php">${icon('person')}เก็บแต้มและความคืบหน้าในบัญชี</a></div>
 <section class="card result-review"><div class="result-section-title">${box('refresh')}<h2>ทบทวนหรือเริ่มใหม่</h2></div><p>แก้เฉพาะเรื่องที่จำได้ หรือเริ่มตอบตั้งแต่เรื่องแรก</p>
 <div class="actions">${needsReview&&level==='high'?button('ลองตอบอีกมุม','review-risk','refresh'):reviewAction}${button('ประเมินใหม่ทั้งชุด','restart','refresh')}</div></section>
 <p class="notice">${note}</p>
 ${showWarning&&flagged?`<dialog class="signal-dialog" id="risk-warning" aria-labelledby="risk-warning-title">
  ${box(symbol)}<h2 id="risk-warning-title">${title}</h2>
  ${scoreCard}
  <p>${message}</p>
  <div class="actions">${button(next.title,next.route,next.symbol,true)}${level==='high'?button('ให้เจ้าหน้าที่ติดต่อกลับ','callback-directory','phone'):''}${needsReview&&level==='high'?button('ทบทวนคำตอบ','review-risk','refresh'):''}
  <form method="dialog"><button class="action">${icon('close')}ปิด</button></form></div>
 </dialog>`:''}</div>`));
 if(showWarning&&flagged)document.querySelector('#risk-warning').showModal();
}
const reviewCues={0:'นึกถึงอายุในวันเกิดล่าสุด',1:'นึกถึงตัวเลขจากครั้งล่าสุดที่ชั่งและวัด',2:'นึกถึงสิ่งที่เจ้าหน้าที่เคยบอกหลังตรวจสุขภาพ',3:'นึกถึงวันที่เรียน ทำงาน หรือเดินทางในเดือนที่ผ่านมา',4:'นึกถึงวันที่ออกมากที่สุดในรอบล่าสุด นับเฉพาะครั้งที่เปลี่ยนเพราะชุ่มเต็มแผ่น',5:'ลองนับจากวันแรกที่มีเลือดถึงวันสุดท้ายของรอบล่าสุด',6:'ลองไล่นึกถึงมื้อตั้งแต่ตื่นจนเข้านอนในวันทั่วไป',7:'ลองไล่นึกถึงเมนูที่กินใน 7 วันที่ผ่านมา',8:'ลองนึกถึงวันที่กินฝรั่ง ส้ม หรือผลไม้วิตามินซีสูงใน 7 วันที่ผ่านมา',9:'ลองนึกถึงมื้อที่ดื่มชาหรือกาแฟใกล้มื้ออาหารใน 7 วันที่ผ่านมา'};
function riskReview(){
 logActivity('review_open');
 const scoreFor=(q,i)=>!questionVisible(q)?0:q.multi?(answers[i]??[]).reduce((total,a)=>total+(q.points[a]??0),0):q.points[answers[i]]??0;
 const priority=['q3','q4','q5','q2','q1','q7','q8','q9','q6','q0'];
 reviewIndex=questions.map((q,i)=>i).sort((a,b)=>(priority.indexOf(questions[a].id)+1||100)-(priority.indexOf(questions[b].id)+1||100)).sort((a,b)=>scoreFor(questions[b],b)-scoreFor(questions[a],a))[0];
 if(!scoreFor(questions[reviewIndex],reviewIndex))reviewIndex=-1;
 if(reviewIndex<0)reviewIndex=questions.findIndex(q=>q.id==='q4'&&questionVisible(q));
 if(reviewIndex<0)reviewIndex=0;
 const q=questions[reviewIndex];
 if(q.id==='q0'){step=reviewIndex;reviewingMissing=true;reviewed=true;question();return;}
 const choices=q.measurements?'':q.options.map((label,i)=>q.multi?`<label class="card"><input type="checkbox" name="review-symptom" value="${i}"> ${label}</label>`:`<button class="choice" data-risk-answer="${i}">${icon('next')}${label}</button>`).join('');
 set(panel(`${backRow()}${pageHeading(q.symbol,'ลองนึกอีกครั้ง',reviewCues[q.stock]??q.cue)}<p>${q.stock===4?'ในวันนั้น ถ้านับเฉพาะแผ่นที่ชุ่มเต็ม คุณเปลี่ยนเกิน 5 ครั้งไหม?':q.stock===3?'ในช่วง 1 เดือนที่ผ่านมา เคยรู้สึกแบบไหนระหว่างทำกิจวัตรบ้าง?':q.prompt}</p>${q.measurements?'<label>น้ำหนัก (กก.) <input type="number" id="review-weight" min="1" max="500"></label><label>ส่วนสูง (ซม.) <input type="number" id="review-height" min="50" max="250"></label>':choices}<p id="review-message" role="status"></p><div class="actions">${q.multi||q.measurements?button('ดูผลหลังทบทวน','review-confirm','check',true):''}${button('ยังไม่แน่ใจ · กลับไปดูผล','review-unsure','arrow')}</div>`));
}
function finishRiskReview(answer){
 if(answer!==undefined){
  answers[reviewIndex]=answer;
  questions.forEach((q,i)=>{if(!questionVisible(q))delete answers[i];});
 }
 reviewed=true;
 classify();
 logActivity(answer===undefined?'review_skip':'review_done',answer===undefined?null:level);
}
const assessmentGroups={public:'ประชาชนทั่วไป',student:'นักเรียน / นักศึกษา'};
function chooseAssessmentGroup(){
 set(panel(`${backRow()}${pageHeading('check','มาเริ่มกันเลย','ตอนนี้คุณกำลังเรียนอยู่ไหม?')}
 <div class="assessment-group-grid">
  <button type="button" class="card assessment-group-card" data-go="assessment-public">
   <img src="assessment-public.webp" width="400" height="400" alt="">
   <span><strong>ประชาชนทั่วไป</strong><small>ฉันไม่ได้กำลังเรียนอยู่</small></span>${icon('next')}
  </button>
  <button type="button" class="card assessment-group-card" data-go="assessment-student">
   <img src="assessment-student.webp" width="400" height="400" alt="">
   <span><strong>นักเรียน / นักศึกษา</strong><small>ฉันกำลังเรียนอยู่</small></span>${icon('next')}
  </button>
 </div>`));
}
const signalScenarios={
 now:{label:'แนะนำให้ไปตรวจทันที',action:'ดูคำแนะนำ',route:'signal-urgent',icon:'alert'},
 check:{label:'แนะนำให้หาเวลาไปตรวจ',action:'ดูทางเลือกการตรวจ',route:'signal-check',icon:'hospital'},
 none:{label:'ยังไม่มีคำแนะนำให้ไปตรวจ',action:'เริ่มตอบแบบประเมิน',route:'assessment',icon:'next'},
};
function signalDemo(group){
 activityRound=null;
 set(panel(`${backRow()}${pageHeading('history','ก่อนเริ่ม มาลองดูตัวอย่างกัน','คำตอบในหน้านี้ใช้ทดลองการแนะนำขั้นตอนถัดไป',assessmentGroups[group])}

 <fieldset class="signal-scenarios">
  <legend>ในเรื่องสมมตินี้ เจ้าหน้าที่แนะนำให้ไปตรวจเมื่อไหร่?</legend>
  ${Object.entries(signalScenarios).map(([value,scenario])=>`<label class="signal-option"><input type="radio" name="signal-scenario" value="${value}"><span>${scenario.label}</span></label>`).join('')}
 </fieldset>
 <div class="actions signal-next-action" id="signal-next-action" aria-live="polite"></div>
`));
}
function showSignalNext(value){
 const target=document.querySelector('#signal-next-action');
 if(!target)return;
 const scenario=Object.hasOwn(signalScenarios,value)?signalScenarios[value]:null;
 target.innerHTML=scenario?button(scenario.action,scenario.route,scenario.icon,true):'';
}
function signalAlert(urgent){
 if(!activityRound)startActivity();
 logActivity('signal');
 const title=urgent?'ควรรับบริการทันที':'มีเรื่องที่ควรให้เจ้าหน้าที่ช่วยดูเพิ่มเติม';
 set(panel(`${backRow()}${pageHeading('alert',title,'สถานการณ์สมมติ')}<dialog class="signal-dialog" id="signal-warning" aria-labelledby="warning-title">${box('alert')}<h2 id="warning-title">${title}</h2><p>${urgent?'ไปดูทางเลือกสำหรับเข้ารับบริการทันทีได้เลย':'เลือกดูสถานที่ตรวจ หรือทดลองให้เจ้าหน้าที่ติดต่อกลับ'}</p><div class="actions">${button(urgent?'ดูช่องทางรับบริการทันที':'ค้นหาที่ตรวจ','signal-facilities','hospital',true)}${urgent?'':(button('ให้เจ้าหน้าที่ติดต่อกลับ','signal-callback','phone')+button('ทำแบบประเมินต่อ','assessment','next'))}<form method="dialog"><button class="action">${icon('close')}ปิดข้อความ</button></form></div></dialog><div class="actions">${button('เปิดคำเตือนอีกครั้ง',urgent?'signal-urgent':'signal-check','alert')}${button('ทำแบบประเมินต่อ','assessment','next',true)}</div>`));
 document.querySelector('#signal-warning').showModal();
}
function restart(){
 set(panel(`${backRow()}<h1 class="title">เริ่มประเมินใหม่ทั้งชุด?</h1><p>คุณจะกลับไปตอบตั้งแต่เรื่องแรก ผลและคำขอจำลองของรอบนี้จะถูกล้างจากหน้าจอเดโม่</p>
 <div class="actions">${button('เริ่มประเมินใหม่','start','refresh',true)}${button('กลับไปดูผลเดิม','result','arrow')}</div>`));
}
let knowledgeCategory='',knowledgeQuery='';
const knowledgeIllustrations={
 basics:[0,0],signals:[1,0],cycle:[2,0],urgent:[3,0],
 result:[0,1],lab:[1,1],visit:[2,1],food:[3,1],
 drinks:[0,2],supplements:[1,2],pregnancy:[2,2],thalassemia:[3,2]
};
function knowledgeArt(id){
 const [column,row]=knowledgeIllustrations[id];
 return `<span class="knowledge-art" aria-hidden="true" style="--art-x:${column/3*100}%;--art-y:${row/2*100}%"></span>`;
}
function visibleKnowledge(){
 const query=knowledgeQuery.trim().toLowerCase();
 return knowledge.filter(([,category,,title,summary,body])=>
  (!knowledgeCategory||category===knowledgeCategory)&&[title,summary,...body].join(' ').toLowerCase().includes(query));
}
function knowledgeCards(){
 const entries=visibleKnowledge();
 return entries.length?entries.map(([id,category,,title,summary])=>`<button class="card knowledge-card" data-article="${id}">${knowledgeArt(id)}<span><small>${category}</small><strong>${title}</strong><span>${summary}</span></span>${icon('next')}</button>`).join(''):'<p>ยังไม่เจอเรื่องที่ค้นหา ลองใช้คำสั้น ๆ เช่น “รอบเดือน” หรือ “ตรวจเลือด”</p>';
}
function learn(){
 const categories=['',...new Set(knowledge.map(article=>article[1]))];
 set(panel(`${backRow()}${pageHeading('book','คลังความรู้เรื่องโลหิตจาง','ค้นเรื่องที่อยากรู้ ตั้งแต่สังเกตอาการไปจนถึงเตรียมตัวตรวจเลือด')}
 <div class="knowledge-tools">
  <div class="knowledge-search-box" role="search" aria-label="ค้นหาในคลังความรู้">
   <label for="knowledge-search">ค้นหาบทความ</label>
   <div class="knowledge-search-field">${icon('search')}<input id="knowledge-search" type="search" placeholder="เช่น รอบเดือน หรือ ธาตุเหล็ก"></div>
  </div>
 <div class="knowledge-filters" aria-label="หมวดความรู้">${categories.map((category,i)=>`<button class="action" data-category="${i}" aria-pressed="${knowledgeCategory===category}">${icon(i?'book':'chart')}${category||'ทุกเรื่อง'}</button>`).join('')}</div></div>
 <div id="knowledge-list" class="knowledge-grid">${knowledgeCards()}</div>
 <section class="card knowledge-program"><h2>พิชิตโลหิตจาง 12 สัปดาห์</h2><p>ลองบทเรียนตัวอย่าง · ความคืบหน้า ${lessonProgress} จาก 12 บท</p><div class="actions">${button(lessonProgress?'ทบทวนบทแรก':'ลองบทแรก','lesson','book',true)}${button('ทีมของฉัน · ชวนเพื่อน','team-challenge','share')}</div></section>`,true));
 document.querySelector('#knowledge-search').value=knowledgeQuery;
}
function openArticle(id){
 const article=knowledge.find(entry=>entry[0]===id);
 if(!article)return;
 const [,category,symbol,title,summary,body,sources]=article;
 const visible=visibleKnowledge();
 const playlist=visible.some(entry=>entry[0]===id)?visible:knowledge;
 const next=playlist[playlist.findIndex(entry=>entry[0]===id)+1];
 const nextControl=next?`<button type="button" class="back floating-back floating-next" data-article="${next[0]}" aria-label="บทถัดไป ${next[3]}" title="บทถัดไป">${icon('next')}</button>`:'';
 set(panel(`${backRow()}${nextControl}<article><header class="knowledge-hero knowledge-article-hero"><div>${box(symbol)}<span class="eyebrow">${category}</span><h1 class="title">${title}</h1><p>${summary}</p></div>${knowledgeArt(id)}</header>
 <div class="knowledge-body" data-knowledge-article><div data-knowledge-media="start"></div><p>${body[0]}</p><div data-knowledge-media="middle"></div><section class="knowledge-action-note"><h2>${id==='urgent'?'ถ้าตั้งครรภ์หรืออาจตั้งครรภ์':'ลองทำดู'}</h2><p>${body[1]}</p></section><div data-knowledge-media="end">${audioUI(id,false,true)}</div></div>
 <section class="knowledge-sources"><h2>แหล่งข้อมูล</h2><ul>${sources.map(key=>{const [label,url]=knowledgeSources[key];return `<li><a href="${url}" target="_blank" rel="noopener noreferrer">${label}</a></li>`;}).join('')}</ul></section>
 <div class="actions">${button('กลับคลังความรู้','learn','book')}${button(originalAnswers.length?'กลับไปดูผลของฉัน':'เริ่มประเมินตนเอง',originalAnswers.length?'result':'start','check',true)}</div></article>`));
}
document.addEventListener('input',event=>{
 if(event.target.id==='request-lookup-code')event.target.setCustomValidity('');
 if(event.target.id==='request-phone')event.target.value=requestPhoneDisplay(event.target.value);
 if(event.target.id!=='knowledge-search')return;
 knowledgeQuery=event.target.value;
 document.querySelector('#knowledge-list').innerHTML=knowledgeCards();
});
function lesson(){set(panel(`${backRow()}${pageHeading('book','จากผลประเมิน ไปตรวจต่ออย่างไร','บทแรก · บทอ่านและกิจกรรมทบทวน')}<section class="card"><p>เมื่อหน้าผลแนะนำให้ตรวจเพิ่มเติม คุณเปิดรายชื่อหน่วยบริการเพื่อดูสถานที่และช่องทางติดต่อได้ หากส่งคำขอนัดผ่านเว็บ ให้ตรวจสถานะจนหน่วยบริการยืนยันวันและรอบนัด</p></section><h2 class="title">ถ้าต้องการเปิดรายชื่อหน่วยบริการ ควรเลือกปุ่มไหน?</h2><button class="choice" data-go="correct">${icon('hospital')}ดูสถานที่ตรวจ</button><button class="choice" data-go="tryagain">${icon('refresh')}ทบทวนคำตอบ</button><p id="feedback" role="status"></p>${button('ดูทีมและแต้มของฉัน','team-challenge','share')}`));}
const teamInvite=new URLSearchParams(location.search).get('invite')??'';
function teamAccountLink(connected){
 const url=new URL('participant-account.php',location.href);
 if(/^[a-f0-9]{32}$/.test(teamInvite))url.searchParams.set('invite',teamInvite);
 return `<a class="action account-entry-action ${connected?'':'primary'}" href="${escapeDirectoryText(url.href)}">${icon('person')}${connected?'บัญชีของฉัน':'เข้าสู่ระบบหรือสมัครบัญชี'}</a>`;
}
async function teamChallengeApi(input){
 const response=await fetch('team-challenge.php',input?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(input),cache:'no-store'}:{cache:'no-store'});
 const data=await response.json();
 if(!response.ok)throw new Error(data.error??'โหลดกิจกรรมไม่ได้ กรุณาลองอีกครั้ง');
 return data;
}
function teamTip(id,label,description){
 return `<span class="team-tip"><button type="button" data-go="team-tip" aria-label="${label}" aria-describedby="team-tip-${id}" aria-expanded="false">ⓘ</button><span class="team-tip-content" id="team-tip-${id}" role="tooltip">${description}</span></span>`;
}
function teamNetworkCard(network={direct:0,branches:[]},demo=false){
 const remainder=network.direct-network.branches.length;
 const branches=network.branches.map((count,index)=>({name:'เพื่อนสายที่ '+(index+1),detail:'ชวนต่อ '+count+' คน',count}));
 if(remainder>0)branches.push({name:'อีก '+remainder+' สาย',detail:'ชวนโดยตรง',count:0});
 if(!branches.length)branches.push({name:'ชวนเพื่อนคนแรก',detail:'แชร์ลิงก์เพื่อเริ่มทีม',count:0,pending:true});
 const height=Math.max(130,branches.length*48+20);
 const center=height/2;
 const branchGraphic=branches.map(({name,detail,count,pending},index)=>{
  const y=center+(index-(branches.length-1)/2)*48;
  const x=index%2===0?166:181;
  const path=`M44 ${center} C95 ${center}, 108 ${y}, ${x} ${y}`;
  const visible=Math.min(4,count);
  const relays=Array.from({length:visible},(_,i)=>{
   const endY=y+(i-(visible-1)/2)*10;
   const endX=228+(i%2)*18;
   return `<path class="team-neural-relay" d="M${x} ${y} Q${x+24} ${y},${endX} ${endY}"/><circle class="team-neural-end" cx="${endX}" cy="${endY}" r="2.5"/>`;
  }).join('');
  return `<g class="team-neural-branch${pending?' is-pending':''}" style="--signal-delay:${index*100}ms">
   <path class="team-neural-link" d="${path}"/>${pending?'':`<path class="team-neural-signal" d="${path}" pathLength="100"/>`}
   ${relays}<circle class="team-neural-node" cx="${x}" cy="${y}" r="5.5"/>
   <text x="264" y="${y-2}">${name}</text><text class="team-neural-caption" x="264" y="${y+14}">${detail}</text>
  </g>`;
 }).join('');
 return `<section class="card team-network-card"><div class="admin-chart-title">${box('share')}<div><h2>${demo?'เครือข่ายลูกทีมจำลอง':'เครือข่ายของฉัน'}</h2><p>${demo?'ข้อมูลจำลอง · ':''}ชวนโดยตรง ${network.direct} คน ${teamTip(demo?'demo-network':'network','วิธีนับเครือข่าย','แต่ละสายแสดงเพื่อนที่ชวนโดยตรง และจำนวนคนที่เพื่อนคนนั้นชวนต่อ')}</p></div></div>
  <div class="team-neural-map"><svg viewBox="0 0 370 ${height}" aria-hidden="true">
   ${branchGraphic}<circle class="team-neural-halo" cx="44" cy="${center}" r="17"/><circle class="team-neural-root" cx="44" cy="${center}" r="9"/>
   <text x="44" y="${center+33}" text-anchor="middle">คุณ</text>
  </svg></div>
  <ul class="trend-readable">${branches.map(branch=>`<li>${branch.name} · ${branch.detail}</li>`).join('')}</ul></section>`;
}
function showTeamNetworkPreview(){
 set(panel(`${backRow()}${pageHeading('share','ตัวอย่างผังทีม','ข้อมูลจำลอง · เพื่อน 5 สาย')} ${teamNetworkCard({direct:5,branches:[4,2,3,1,0]})}`),'team-network-preview');
}
async function showTeamChallenge(join=false){
 set(panel(`${backRow()}${pageHeading('share','ทีมของฉัน','ชวนเพื่อนมาเรียนรู้ด้วยกัน')}<div id="team-challenge-content" aria-live="polite">กำลังเปิดกิจกรรม</div>`),'team-challenge');
 const content=document.querySelector('#team-challenge-content');
 try{
  const team=await teamChallengeApi(join?{action:'join',invite:teamInvite}:undefined);
  if(!content.isConnected)return;
  if(!team.enabled){content.innerHTML=`<p>กิจกรรมชวนเพื่อนยังไม่เปิด</p>${teamAccountLink(team.connected)}`;return;}
  if(!team.joined){
   content.innerHTML=`<p>${teamInvite?'มีเพื่อนชวนคุณเข้าทีม':'เริ่มทีมของคุณแล้วแชร์ลิงก์ให้เพื่อน'}</p><div class="actions">${team.connected?button(teamInvite?'เข้าทีมเพื่อน':'สร้างทีมของฉัน','team-join','check',true):''}${teamAccountLink(team.connected)}${button('ดูผังตัวอย่าง','team-preview','share')}</div>${team.demoNetwork?teamNetworkCard(team.demoNetwork,true):teamInvite?'':teamNetworkCard()}`;
   return;
  }
  const goal=team.completed<5?5:10;
  const {perFriend,limit,lesson,remaining}=team.rules??{perFriend:5,limit:3,lesson:10,remaining:Math.max(0,3-team.bonus/5)};
  const bonusTip=`ได้ ${perFriend} แต้มเมื่อเพื่อนที่คุณชวนโดยตรงจบบทแรก สูงสุด ${limit} ครั้ง ${remaining?`· รับเพิ่มได้อีก ${remaining*perFriend} แต้ม`:'· รับโบนัสครบแล้ว'}`;
  content.innerHTML=`<div class="grid team-challenge-stats"><div class="card"><strong>${team.points} แต้ม</strong> ${teamTip('points','ที่มาของแต้มสะสม',`จบบทแรกได้ ${lesson} แต้ม เชื่อมบัญชีภายนอกครั้งแรกได้ 5 แต้ม และมีโบนัสจากการชวนเพื่อน`)}<p>โบนัสจากชวนเพื่อน ${team.bonus} แต้ม ${teamTip('bonus','กติกาโบนัสชวนเพื่อน',bonusTip)}</p></div><div class="card"><strong>เรียนจบแล้ว ${team.completed} คน</strong><progress value="${Math.min(team.completed,goal)}" max="${goal}" aria-label="ความคืบหน้าทีม"></progress><p>เป้าหมาย ${goal} คน ${teamTip('goal','เกณฑ์เป้าหมายของทีม','ยอดเรียนจบนับรวมทั้งทีม ครบ 5 คนปลดล็อกเหรียญส่งต่อความรู้ และครบ 10 คนถึงเป้าหมายถัดไป')}</p></div></div>
   ${teamNetworkCard(team.network)}
   ${team.demoNetwork?teamNetworkCard(team.demoNetwork,true):''}
   <div class="actions">${button('ดูผังตัวอย่าง','team-preview','share')}</div>
   <p>${team.completed>=10?'🏅 เหรียญส่งต่อความรู้ · ทีมเรียนครบเป้าหมาย 10 คนแล้ว':team.completed>=5?'🏅 ปลดล็อกเหรียญส่งต่อความรู้แล้ว':'ครบ 5 คนรับเหรียญส่งต่อความรู้'}</p>
   <label>ลิงก์ชวนเพื่อน<input id="team-share-link" type="url" readonly></label>
   <div class="actions">${button('ส่งต่อให้เพื่อน','team-share','share',true)}${button('แสดง QR ชวนเพื่อน','team-qr','qr')}${button(team.finished?'ทบทวนบทแรก':'เริ่มบทแรก','lesson','book')}${teamAccountLink(team.connected)}</div><p id="team-share-status" role="status"></p>
   <dialog class="signal-dialog team-invite-qr" id="team-invite-qr" aria-labelledby="team-invite-qr-title">
    <span class="team-invite-qr-mark" aria-hidden="true">${icon('share')}</span>
    <h2 id="team-invite-qr-title">QR ชวนเพื่อน</h2><p>ให้เพื่อนใช้กล้องมือถือสแกนเพื่อเข้าร่วมทีม</p>
    <div class="team-invite-qr-frame"><canvas role="img" aria-label="คิวอาร์โค้ดสำหรับเปิดลิงก์ชวนเพื่อน"></canvas></div>
    <form method="dialog"><button class="action">${icon('close')}ปิด</button></form>
   </dialog>`;
  const url=new URL('index.html',location.href);
  url.searchParams.set('invite',team.invite);
  content.querySelector('#team-share-link').value=url.href;
 }catch(error){
  if(!content.isConnected)return;
  const message=document.createElement('p');
  message.textContent=error.message;
  content.replaceChildren(message);
  if(teamInvite){
   const start=document.createElement('a');
   start.className='action';
   start.href='index.html?team=1';
   start.textContent='ไปที่ทีมของฉัน';
   content.append(start);
  }
 }
}
async function shareTeamChallenge(){
 const input=main.querySelector('#team-share-link');
 const status=main.querySelector('#team-share-status');
 try{
  if(navigator.share)await navigator.share({title:'ชวนเรียนรู้ไปด้วยกัน',url:input.value});
  else {await navigator.clipboard.writeText(input.value);status.textContent='คัดลอกลิงก์แล้ว';}
 }catch(error){
  if(error.name==='AbortError')return;
  input.select();
  status.textContent='เลือกลิงก์ไว้ให้แล้ว กดคัดลอกเพื่อส่งให้เพื่อน';
 }
}
function drawTeamInviteQr(canvas,link){
 const qr=qrcode(0,'M');
 qr.addData(link);
 qr.make();
 const count=qr.getModuleCount(), cell=8, margin=4;
 canvas.width=canvas.height=(count+margin*2)*cell;
 const context=canvas.getContext('2d');
 context.fillStyle='#ffffff';
 context.fillRect(0,0,canvas.width,canvas.height);
 for(let row=0;row<count;row++){
  for(let column=0;column<count;column++){
   if(!qr.isDark(row,column))continue;
   const finder=(row<7&&(column<7||column>=count-7))||(row>=count-7&&column<7);
   context.fillStyle=finder?'#60378d':'#291c43';
   context.fillRect((column+margin)*cell,(row+margin)*cell,cell,cell);
  }
 }
}
function showTeamInviteQr(){
 const dialog=main.querySelector('#team-invite-qr');
 const canvas=dialog.querySelector('canvas');
 try{
  if(!canvas.dataset.drawn){
   drawTeamInviteQr(canvas,main.querySelector('#team-share-link').value);
   canvas.dataset.drawn='true';
  }
  dialog.showModal();
 }catch{
  main.querySelector('#team-share-status').textContent='สร้าง QR ไม่สำเร็จ ใช้ปุ่มส่งต่อให้เพื่อนเพื่อแชร์ลิงก์ได้';
 }
}
async function completeTeamLesson(){
 const feedback=main.querySelector('#feedback');
 lessonProgress=1;
 feedback.textContent='ถูกต้อง ปุ่มนี้พาไปดูหน่วยบริการและวิธีเข้ารับการตรวจ';
 try{
  const team=await teamChallengeApi({action:'complete',answer:'facilities'});
  if(feedback.isConnected)feedback.textContent+=team.joined&&team.finished?' · บันทึกแต้มบทแรกแล้ว':' · เข้าทีมก่อนทำบทนี้เพื่อสะสมแต้ม';
 }catch {
  if(feedback.isConnected)feedback.textContent+=' · หากกำลังสะสมแต้ม ให้กดตอบอีกครั้งเพื่อบันทึก';
 }
}
const facilityDirectory=[
 {id:'DEMO-H01',name:adminFacilities[0],province:'อุบลราชธานี',district:'วารินชำราบ',lat:15.1839,lon:104.8548,onsite:false},
 {id:'DEMO-H02',name:adminFacilities[1],province:'อุบลราชธานี',district:'วารินชำราบ',lat:15.2061,lon:104.8617,onsite:true}
];
let requestFacilityId=null, facilitySearch=0;
const directoryTypes=['โรงพยาบาล','รพ.สต.'];
let directoryType=0,directoryListing=null;
let bookingAvailability=null,bookingFetchedAt=0,bookingLoading=null;
function refreshBookingAvailability(force=false){
 if(bookingLoading)return bookingLoading;
 if(!force&&bookingAvailability&&Date.now()-bookingFetchedAt<30000)return Promise.resolve();
 bookingLoading=fetch('booking-availability.php',force?{cache:'reload'}:{})
  .then(response=>{if(!response.ok)throw Error();return response.json();})
  .then(data=>{bookingAvailability=data.facilities;bookingFetchedAt=Date.now();})
  .catch(()=>{bookingAvailability=null;})
  .finally(()=>{bookingLoading=null;});
 return bookingLoading;
}
function bookingFlags(site){
 return testAppointmentOtp?{appointment:true,callback:true}:bookingAvailability?.[site.index]??{};
}
function bookingLabel(site){
 const state=bookingFlags(site);
 if(state.appointment)return 'จองออนไลน์ได้';
 if(state.trial)return 'ทดลองจองได้';
 if(state.callback)return 'ให้เจ้าหน้าที่ติดต่อกลับได้';
 if(state.paused)return 'พักรับคำขอออนไลน์';
 return bookingAvailability?'ติดต่อหน่วยบริการโดยตรง':'ยังตรวจสถานะการรับคำขอไม่ได้';
}
function distanceKm(lat,lon,site){
 const rad=Math.PI/180;
 const hav=Math.sin((site.lat-lat)*rad/2)**2+Math.cos(lat*rad)*Math.cos(site.lat*rad)*Math.sin((site.lon-lon)*rad/2)**2;
 return 6371*2*Math.asin(Math.sqrt(Math.min(1,hav)));
}
const escapeDirectoryText=value=>String(value).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const directoryKey=value=>value.normalize('NFC').toLowerCase().replace(/[\s.]/g,'');
const searchableDirectory=hospitalDirectory.map(([name,address,lat,lon,type],index)=>({
 index,name,address,lat,lon,type,search:directoryKey(name+' '+address)
}));
function facilities(callbackIntent=false){
 facilitySearch++;
 directoryType=0;directoryListing=null;
 set(panel(`${backRow()}${pageHeading('hospital','ค้นหาโรงพยาบาลและ รพ.สต.',callbackIntent?'เลือกหน่วยบริการที่ต้องการให้ติดต่อกลับ':'ค้นจากชื่อ พื้นที่ หรือตำแหน่งปัจจุบัน แล้วเลือกดูตามประเภทหน่วยบริการ')}
 <section class="card facility-search"><form id="hospital-search"><label for="hospital-query">ชื่อหน่วยบริการ จังหวัด อำเภอ หรือรหัสไปรษณีย์</label>
 <div class="facility-query"><input id="hospital-query" type="search" placeholder="เช่น อุบลราชธานี" required><button class="action primary" type="submit">${icon('next')}ค้นหา</button></div></form>
 <div class="actions facility-search-actions">
 ${button('ค้นจากตำแหน่งปัจจุบัน','facility-location','hospital')}
 ${testAppointmentOtp?'':'<label class="facility-booking-toggle"><input type="checkbox" id="facility-booking-only"> จองออนไลน์ได้</label>'}
 </div></section>
 <div id="facility-tabs" class="facility-tabs" role="group" aria-label="ประเภทหน่วยบริการ">${directoryTabs()}</div>
 <p id="facility-feedback" class="notice" role="status">พิมพ์ชื่อหรือพื้นที่ หรือกดค้นจากตำแหน่งปัจจุบัน</p>
 <div id="facility-list" class="facility-list"></div>
 <details class="notice"><summary>แหล่งข้อมูล</summary><p>ชื่อและพิกัดจาก <a href="https://data.go.th/th/dataset/health-citizeninfo" target="_blank" rel="noopener noreferrer">DGA CITIZENinfo (ชุดข้อมูล มีนาคม 2563 · CC BY 4.0)</a> ควรตรวจสอบเวลาเปิดและบริการตรวจเลือดกับหน่วยบริการก่อนเดินทาง</p></details>`));
 document.querySelector('#facility-booking-only')?.addEventListener('change',()=>renderDirectory());
 if(!testAppointmentOtp) refreshBookingAvailability().then(()=>renderDirectory());
}
function directoryResults(query,coords){
 const terms=query.trim().split(/\s+/).filter(Boolean).map(directoryKey).filter(Boolean);
 return searchableDirectory.filter(site=>terms.every(term=>site.search.includes(term)))
  .map(site=>({site,km:coords?distanceKm(coords.latitude,coords.longitude,site):null}))
  .sort((first,second)=>first.site.type-second.site.type||
   (coords?first.km-second.km:0)||first.site.name.localeCompare(second.site.name,'th'));
}
function facilityDirections(site){
 return 'https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(site.lat+','+site.lon);
}
function directoryCard({site,km}){
 return `<button type="button" class="card facility-card facility-card-button" data-select-facility="${site.index}" aria-haspopup="dialog">
 ${box('hospital')}<span class="facility-card-copy"><strong>${escapeDirectoryText(site.name)}</strong>
 <span>${escapeDirectoryText(site.address)}${km==null?'':` · ${Math.round(km*10)/10} กม. (เส้นตรง)`}</span>
 <span class="facility-booking-badge" data-ready="${Boolean(bookingFlags(site).appointment||bookingFlags(site).callback||bookingFlags(site).trial)}">${bookingLabel(site)}</span></span>${icon('next')}</button>`;
}
function selectedFacility(site){
 const flags=bookingFlags(site);
 if(flags.hidden){renderDirectory();return;}
 const available=flags.appointment||flags.callback||flags.trial;
 main.querySelector('#facility-options')?.remove();
 main.insertAdjacentHTML('beforeend',`<dialog class="signal-dialog facility-options" id="facility-options" aria-labelledby="facility-options-title">
  <header class="facility-options-heading">
   <form method="dialog" class="facility-options-close"><button type="submit" aria-label="ปิดรายละเอียดหน่วยบริการ" autofocus>${icon('close')}</button></form>
   ${box('hospital')}
   <h2 id="facility-options-title">${escapeDirectoryText(site.name)}</h2>
   <p>${escapeDirectoryText(site.address)}</p>
  </header>
  <div class="facility-options-body">
  <p class="facility-options-state" data-available="${Boolean(available)}">${icon(available?'check':'info')}${bookingLabel(site)}</p>
  <div class="actions facility-options-actions">
   ${flags.appointment?`<button type="button" class="action primary" data-facility-request="appointment" data-facility-index="${site.index}">${icon('calendar')}ขอนัดเข้าตรวจ</button>`:''}
   ${flags.trial?`<button type="button" class="action primary" data-facility-request="appointment" data-facility-trial="1" data-facility-index="${site.index}">${icon('calendar')}ทดลองขอนัด</button>`:''}
   ${flags.callback?`<button type="button" class="action" data-facility-request="callback" data-facility-index="${site.index}">${icon('phone')}ฝากเบอร์ให้ติดต่อกลับ</button>`:''}
   <a class="action${available?'':' primary'}" href="${facilityDirections(site)}" target="_blank" rel="noopener noreferrer">${icon('map')}เปิดเส้นทาง</a>
  </div>
  ${available?`<p class="notice">${testAppointmentOtp||flags.trial?'คำขอทดลองจะเข้าคิวทดสอบและไม่มีการส่ง SMS':'ส่งคำขอหลังยืนยันเบอร์โทร เจ้าหน้าที่จะประสานก่อนยืนยันวันนัด'}</p>`:''}
  </div>
 </dialog>`);
 main.querySelector('#facility-options').showModal();
}
const requestCalendarFormat=new Intl.DateTimeFormat('th-TH-u-ca-buddhist',{dateStyle:'long',timeZone:'UTC'});
const requestMonthFormat=new Intl.DateTimeFormat('th-TH-u-ca-buddhist',{month:'long',year:'numeric',timeZone:'UTC'});
const requestToday=new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Bangkok'});
function requestPhoneDigits(value){
 return value.replace(/[๐-๙]/g,digit=>String(digit.charCodeAt(0)-3664)).replace(/[^0-9]/g,'').slice(0,10);
}
function requestPhoneDisplay(value){
 const digits=requestPhoneDigits(value);
 return [digits.slice(0,3),digits.slice(3,6),digits.slice(6)].filter(Boolean).join('-');
}
function renderRequestCalendar(calendar,offset=0){
 const today=requestToday.format(new Date());
 const [year,month,day]=today.split('-').map(Number);
 const first=new Date(Date.UTC(year,month-1+offset,1));
 const last=new Date(Date.UTC(year,month+5,day)).toISOString().slice(0,10);
 const days=new Date(Date.UTC(first.getUTCFullYear(),first.getUTCMonth()+1,0)).getUTCDate();
 const selected=calendar.querySelector('#request-date').value;
 calendar.dataset.offset=String(offset);
 calendar.querySelector('.request-calendar-content').innerHTML=`
  <div class="request-calendar-nav">
   <button type="button" data-calendar-shift="-1" aria-label="เดือนก่อนหน้า" ${offset===0?'disabled':''}>${icon('arrow')}</button>
   <strong aria-live="polite">${requestMonthFormat.format(first)}</strong>
   <button type="button" data-calendar-shift="1" aria-label="เดือนถัดไป" ${offset>=6?'disabled':''}>${icon('next')}</button>
  </div>
  <div class="request-calendar-grid">
   ${['อา.','จ.','อ.','พ.','พฤ.','ศ.','ส.'].map(name=>`<span>${name}</span>`).join('')}
   ${'<span aria-hidden="true"></span>'.repeat(first.getUTCDay())}
   ${Array.from({length:days},(_,index)=>{
    const date=new Date(Date.UTC(first.getUTCFullYear(),first.getUTCMonth(),index+1));
    const iso=date.toISOString().slice(0,10);
    return `<button type="button" data-calendar-day="${iso}" aria-label="${requestCalendarFormat.format(date)}" aria-pressed="${selected===iso}" ${iso<today||iso>last?'disabled':''}>${index+1}</button>`;
   }).join('')}
  </div>
  ${selected?'<button type="button" class="action" data-calendar-day="">ล้างวันที่ที่เลือก</button>':''}`;
}
function pickRequestDate(calendar,date){
 calendar.querySelector('#request-date').value=date;
 calendar.querySelector('#request-date-label').textContent=date?requestCalendarFormat.format(new Date(date+'T00:00:00Z')):'เลือกวันที่';
 renderRequestCalendar(calendar,Number(calendar.dataset.offset));
 calendar.open=false;
 calendar.querySelector('summary').focus({preventScroll:true});
}
const testAppointmentOtp=new URLSearchParams(location.search).get('test-otp')==='1';
function facilityRequestForm(site,kind,bookingTrial=false){
 const appointment=kind==='appointment';
 const siteName=escapeDirectoryText(site.name);
 const screening=originalAnswers.length?assessmentResult():null;
 const formMarkup=`
 <form class="card facility-request-form" id="facility-request-form" ${screening?`data-screening-score="${screening.total??''}"`:''} data-facility-index="${site.index}" data-kind="${kind}" data-booking-trial="${bookingTrial?'1':'0'}" autocomplete="off">
  <p class="notice">${bookingTrial?'ใช้ข้อมูลติดต่อจำลอง คำขอเข้าคิวทดสอบและไม่มีการส่ง SMS':testAppointmentOtp?'โหมดทดสอบ ชื่อและเบอร์ที่กรอกจะบันทึกในคิวทดสอบ โดยไม่มีการส่ง SMS':'โครงการใช้ชื่อและเบอร์โทรเพื่อประสานเรื่องการตรวจ และใช้เบอร์โทรเพื่อส่งรหัสยืนยันทาง SMS'} ${activityRound?.searched&&!bookingTrial&&!testAppointmentOtp?'ระบบเชื่อมคำขอกับรอบประเมินเพื่อสรุปสถิติการใช้บริการ':''} ${screening?'เจ้าหน้าที่หน่วยบริการที่รับคำขอจะเห็นผลคัดกรองเบื้องต้นที่แสดงด้านบน':''}</p>
  <fieldset class="facility-request-details"><legend>${icon('person')}ข้อมูลติดต่อ</legend>
  ${bookingTrial?'':`<div class="facility-name-fields">
   <label><span>คำนำหน้า</span><select id="request-prefix" required><option value="">เลือกคำนำหน้า</option><option>น.ส.</option><option>นาง</option></select></label>
   <label><span>ชื่อ</span><input id="request-first-name" type="text" autocomplete="given-name" required maxlength="35" pattern=".*\\S.*"></label>
   <label><span>นามสกุล</span><input id="request-last-name" type="text" autocomplete="family-name" required maxlength="35" pattern=".*\\S.*"></label>
  </div>
  <label><span>${icon('phone')} เบอร์โทรสำหรับติดต่อ</span><input id="request-phone" type="tel" inputmode="numeric" autocomplete="tel-national" pattern="0[0-9]{2}\\-[0-9]{3}\\-[0-9]{4}" required placeholder="08X-XXX-XXXX"></label>`}
  ${appointment?`<details class="request-calendar"><summary>${icon('calendar')}<span>วันที่สะดวก <small>(ไม่บังคับ)</small></span><strong id="request-date-label">เลือกวันที่</strong></summary>
   <input id="request-date" type="hidden"><div class="request-calendar-content"></div></details>`:''}
  <fieldset><legend>${icon('check')}ความประสงค์</legend><label class="facility-request-consent"><input id="request-consent" type="checkbox" required> ${bookingTrial?'ยืนยันว่าต้องการส่งคำขอทดสอบ':appointment?'ต้องการขอเข้ารับการตรวจประเมิน และให้ติดต่อเพื่อยืนยันวันนัด':'ต้องการให้เจ้าหน้าที่ติดต่อกลับเพื่อประสานเรื่องการตรวจ'}</label></fieldset>
  <button class="action primary" type="submit">${icon('phone')}${testAppointmentOtp||bookingTrial?'ขอรหัส OTP ทดสอบ':'ส่งรหัส OTP ทาง SMS'}</button>
  <p id="request-start-status" role="status"></p>
  </fieldset>
  <fieldset class="facility-request-otp" hidden disabled><legend>ยืนยันเบอร์โทร</legend>
   <p class="notice" id="request-otp-hint"></p>
   <label>รหัส OTP <input id="request-otp-code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{4,10}" maxlength="10" required aria-describedby="request-otp-hint request-otp-status"></label>
   <p id="request-otp-status" role="status"></p>
   <div class="actions"><button class="action primary" type="submit">${icon('check')}ยืนยันและส่งคำขอ</button>
   <button class="action" type="button" data-go="edit-request-phone">${icon('arrow')}${bookingTrial?'กลับไปแก้วันที่หรือขอรหัสใหม่':'แก้ข้อมูลหรือขอรหัสใหม่'}</button></div>
  </fieldset>
 </form>`;
 main.insertAdjacentHTML('beforeend',`<dialog class="signal-dialog facility-request-dialog" id="facility-request-dialog" aria-labelledby="facility-request-title">
  <header class="facility-request-heading">
   ${box(appointment?'calendar':'phone')}
   <div><h2 id="facility-request-title">${bookingTrial?'ทดลองขอนัดตรวจ':appointment?'ขอนัดเข้าตรวจ':'ฝากเบอร์ให้ติดต่อกลับ'}</h2>
   <p data-request-facility-name>${siteName}</p></div>
   <form method="dialog"><button type="submit" class="action" aria-label="ปิดแบบฟอร์ม" autofocus>${icon('close')}</button></form>
  </header>
  ${assessmentScoreCard(screening)}
  ${formMarkup}
 </dialog>`);
 const dialog=main.querySelector('#facility-request-dialog');
 const form=dialog.querySelector('#facility-request-form');
 if(appointment)renderRequestCalendar(form.querySelector('.request-calendar'));
 dialog.addEventListener('close',()=>dialog.remove(),{once:true});
 dialog.addEventListener('cancel',event=>{
  if(form.dataset.busy==='1')event.preventDefault();
 });
 dialog.querySelector('form[method="dialog"]').addEventListener('submit',event=>{
  if(form.dataset.busy==='1')event.preventDefault();
 });
 dialog.showModal();

}
function setRequestVerification(form,verifying,last4='',demoCode=''){
 const details=form.querySelector('.facility-request-details');
 const verification=form.querySelector('.facility-request-otp');
 details.disabled=details.hidden=verifying;
 verification.disabled=verification.hidden=!verifying;
 const code=form.querySelector('#request-otp-code');
 code.value='';
 form.querySelector('#request-otp-status').textContent='';
 if(verifying){
  form.querySelector('#request-otp-hint').textContent=demoCode
   ?'รหัสทดสอบ '+demoCode+(form.dataset.bookingTrial==='1'?' · ใช้ข้อมูลจำลองและไม่มีการส่ง SMS':' · เบอร์ลงท้าย '+last4+' · ชื่อและเบอร์ที่กรอกจะบันทึกในคิวทดสอบ โดยไม่มีการส่ง SMS')
   :'กรอกรหัสจาก SMS ที่ส่งไปยังเบอร์ลงท้าย '+last4;
  code.focus();
 }else (form.querySelector('#request-phone')??form.querySelector('#request-consent')).focus();
}
function directoryTabs(){
 return directoryTypes.map((label,type)=>{
  return `<button class="action facility-tab" data-directory-type="${type}" aria-pressed="${directoryType===type}">${icon(type===0?'hospital':'check')}${label}</button>`;
 }).join('');
}
function showDirectory(rows,mode){
 directoryType=0;
 directoryListing={rows,mode};
 renderDirectory();
}
function renderDirectory(limit=12){
 Object.assign(activeView,{directoryType,directoryListing});
 const tabs=document.querySelector('#facility-tabs');
 const list=document.querySelector('#facility-list');
 const feedback=document.querySelector('#facility-feedback');
 if(!list||!feedback||!tabs)return;
 tabs.querySelectorAll('[data-directory-type]').forEach(tab=>{
  tab.setAttribute('aria-pressed',String(Number(tab.dataset.directoryType)===directoryType));
 });
 if(!directoryListing)return;
 if(bookingLoading&&!bookingAvailability){list.replaceChildren();feedback.textContent='กำลังโหลดหน่วยบริการ…';return;}
 const {rows,mode}=directoryListing;
 const bookingOnly=document.querySelector('#facility-booking-only')?.checked;
 let matching=rows.filter(row=>row.site.type===directoryType&&!bookingFlags(row.site).hidden&&(!bookingOnly||bookingFlags(row.site).appointment));
 if(mode==='nearby'&&!bookingOnly)matching=matching.slice(0,8);
 const name=directoryTypes[directoryType];
 feedback.textContent=bookingOnly&&!bookingAvailability?'ยังตรวจสถานะการรับคำขอไม่ได้':mode==='nearby'
  ?name+(bookingOnly?'ที่จองออนไลน์ได้':'ใกล้คุณ')+' · เรียงตามระยะเส้นตรง'
  :`พบ${name} ${matching.length.toLocaleString('th-TH')} แห่ง`;
 list.innerHTML=matching.length?matching.slice(0,limit).map(directoryCard).join(''):`<p>ไม่พบ${name}ตามคำค้น ลองสลับแท็บหรือใช้คำค้นที่สั้นลง</p>`;
 if(matching.length>limit){
  const more=document.createElement('button');
  more.type='button';more.className='action';more.textContent='แสดงเพิ่ม';
  more.addEventListener('click',()=>renderDirectory(limit+12));
  list.append(more);
 }
}
function locateFacilities(){
 const search=++facilitySearch;
 const feedback=document.querySelector('#facility-feedback');
 if(!feedback)return;
 if(!navigator.geolocation){feedback.textContent='อุปกรณ์นี้ใช้ตำแหน่งไม่ได้ ลองพิมพ์ชื่อจังหวัดหรืออำเภอ';return;}
 feedback.textContent='กำลังขอตำแหน่งจากอุปกรณ์…';
 navigator.geolocation.getCurrentPosition(({coords})=>{
  if(search!==facilitySearch||!document.querySelector('#facility-list'))return;
  const rows=directoryResults('',coords);
  showDirectory(rows,'nearby');
 },()=>{
  if(search===facilitySearch&&document.querySelector('#facility-feedback'))document.querySelector('#facility-feedback').textContent='ยังไม่พบตำแหน่ง ลองพิมพ์ชื่อจังหวัดหรืออำเภอเพื่อค้นหาได้เลย';
 },{timeout:8000,maximumAge:0});
}
async function submitFacilityRequest(form){
 if(!form.reportValidity()||form.dataset.busy==='1')return;
 const verifying=!form.querySelector('.facility-request-otp').disabled;
 const bookingTrial=form.dataset.bookingTrial==='1';
 const status=form.querySelector(verifying?'#request-otp-status':'#request-start-status');
 const payload=verifying?{action:'confirm',token:form.dataset.token,code:form.querySelector('#request-otp-code').value}:{
  action:'start',facility:Number(form.dataset.facilityIndex),kind:form.dataset.kind,
  assessmentRound:activityRound?.searched?activityRound.id:null,
  ...(form.dataset.screeningScore!==undefined?{screening:{version:screeningVersion,score:form.dataset.screeningScore===''?null:Number(form.dataset.screeningScore)}}:{}),
  ...(!bookingTrial?{prefix:form.querySelector('#request-prefix').value,firstName:form.querySelector('#request-first-name').value,
  lastName:form.querySelector('#request-last-name').value,phone:requestPhoneDigits(form.querySelector('#request-phone').value)}:{}),
  date:form.querySelector('#request-date')?.value??'',consent:form.querySelector('#request-consent').checked
 };
 const submit=form.querySelector((verifying?'.facility-request-otp':'.facility-request-details')+' button[type=submit]');
 form.dataset.busy='1';submit.disabled=true;
 status.textContent=verifying?'กำลังยืนยันรหัส…':bookingTrial?'กำลังเตรียมรหัสทดสอบ…':'กำลังส่ง SMS…';
 try{
  const publicDemoEndpoint='contact-request-demo.php?public=1';
  const demoEndpoint=bookingTrial?'contact-request-demo.php?booking=1':testAppointmentOtp?'contact-request-demo.php':publicDemoEndpoint;
  let endpoint=bookingTrial||testAppointmentOtp||form.dataset.otpMode==='demo'?demoEndpoint:'contact-request.php';
  const send=(url,body)=>fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  let response=await send(endpoint,payload);
  let data=await response.json();
  if(!verifying&&endpoint==='contact-request.php'&&data.demoAvailable===true){
   endpoint=publicDemoEndpoint;
   response=await send(endpoint,payload);
   data=await response.json();
  }
  if(!response.ok){
   status.textContent=data.error||'ดำเนินการไม่ได้ กรุณาลองอีกครั้ง';
   if(response.status===409 && endpoint==='contact-request.php') await offerBookingAlternatives(form);
   return;
  }
  if(!verifying){
   form.dataset.token=data.token;
   form.dataset.otpMode=endpoint===demoEndpoint?'demo':'live';
   status.textContent='';
   const demoCode=form.dataset.otpMode==='demo'?data.demoCode:undefined;
   setRequestVerification(form,true,data.last4,demoCode);
   if(demoCode)form.querySelector('#request-otp-code').value=demoCode;
   return;
  }
  request=searchableDirectory[Number(form.dataset.facilityIndex)].name;
  requestKind=form.dataset.kind;requestReceipt=data.receipt;requestFacilityId=null;stage=0;
  if(requestKind==='callback'&&form.dataset.otpMode!=='demo')logActivity('callback_sent');
  const calendar=form.querySelector('.request-calendar');
  form.reset();delete form.dataset.token;delete form.dataset.otpMode;
  if(calendar)pickRequestDate(calendar,'');
  setRequestVerification(form,false);
  if(form.isConnected)track();
 }catch{status.textContent='เชื่อมต่อไม่ได้ กรุณาลองอีกครั้ง';}
 finally{delete form.dataset.busy;submit.disabled=false;}
}
async function offerBookingAlternatives(form){
 await refreshBookingAvailability(true);
 if(!form.isConnected)return;
 form.querySelector('.facility-booking-alternatives')?.remove();
 const current=searchableDirectory[Number(form.dataset.facilityIndex)];
 const options=directoryResults('',{latitude:current.lat,longitude:current.lon})
  .filter(({site})=>site.index!==current.index&&bookingFlags(site)[form.dataset.kind])
  .sort((a,b)=>a.km-b.km).slice(0,12);
 const panel=document.createElement('div');
 panel.className='facility-booking-alternatives';
 if(!options.length){
  panel.textContent='ยังไม่พบหน่วยบริการอื่นที่รับคำขอประเภทนี้';
 }else{
  panel.innerHTML=`<label>เลือกหน่วยบริการอื่น<select><option value="">เลือกหน่วยที่รับคำขอ</option>${options.map(({site,km})=>
   `<option value="${site.index}">${escapeDirectoryText(site.name)} · ${Math.round(km*10)/10} กม. จากหน่วยเดิม</option>`).join('')}</select></label>`;
  panel.querySelector('select').addEventListener('change',event=>{
   if(!event.target.value)return;
   const site=searchableDirectory[Number(event.target.value)];
   form.dataset.facilityIndex=site.index;
   const heading=form.closest('dialog, .panel')?.querySelector('[data-request-facility-name], .page-heading p');
   if(heading)heading.textContent=site.name;
   delete form.dataset.token;
   delete form.dataset.otpMode;
   setRequestVerification(form,false);
   form.querySelector('#request-start-status').textContent='เลือก '+site.name+' แล้ว กรุณาขอรหัส SMS ใหม่เพื่อส่งคำขอ';
   panel.remove();
  });
 }
 form.prepend(panel);
}
document.addEventListener('submit',event=>{
 if(event.target.id==='facility-request-form'){
  event.preventDefault();submitFacilityRequest(event.target);return;
 }
 if(event.target.id==='request-lookup-form'){
  event.preventDefault();
  const input=event.target.querySelector('#request-lookup-code');
  const receipt=input.value.trim().toUpperCase();
  if(!receiptPattern.test(receipt)){
   input.setCustomValidity('กรุณากรอกเลขคำขอจากใบรับคำขอ');
   input.reportValidity();
   return;
  }
  if(location.hash==='#request='+receipt)track(receipt,false);
  else location.hash='request='+receipt;
  return;
 }
 if(event.target.id!=='hospital-search')return;
 event.preventDefault();
 const query=document.querySelector('#hospital-query').value.trim();
 if(!directoryKey(query))return;
 facilitySearch++;
 const rows=directoryResults(query);
 showDirectory(rows,'search');
});
function track(reference=requestReceipt,showReceipt=true){
 const receipt=typeof reference==='string'&&receiptPattern.test(reference)?reference:null;
 const facility=showReceipt&&receipt&&receipt===requestReceipt?request:null;
 const sample=receipt?.startsWith('DE-');
 set(panel(`${backRow()}${pageHeading('hospital',facility?'ส่งคำขอเรียบร้อยแล้ว':'ติดตามคำขอของฉัน',facility?'เก็บใบรับคำขอไว้ใช้ติดต่อหรือติดตามสถานะ':'ใช้เลขคำขอเพื่อตรวจสอบสถานะ')}
 ${receipt?`<section class="card request-receipt-details">
  ${facility?`<strong>${escapeDirectoryText(facility)}</strong>`:''}
  <span>เลขคำขอ <strong class="request-receipt-number">${receipt}</strong></span>
  <p id="request-lookup-state" role="status">กำลังตรวจสถานะ</p>
  <div class="actions">${button('ตรวจสถานะล่าสุด','refresh-request-status','refresh')}</div>
  <p class="notice">${sample?'เป็นใบรับคำขอตัวอย่างสำหรับทดลองใช้งาน':'เก็บเลขนี้ไว้เมื่อติดต่อเจ้าหน้าที่'} · วันนัดต้องรอเจ้าหน้าที่ยืนยัน</p>
 </section>`:''}
 ${facility?`<figure class="request-receipt-figure"><canvas id="request-receipt-image" width="720" height="840" hidden role="img" aria-label="ใบรับคำขอพร้อม QR สำหรับติดตามสถานะ"></canvas><figcaption id="request-receipt-caption" role="status">กำลังสร้างภาพใบรับคำขอ</figcaption></figure>
 <div class="actions request-receipt-actions"><button type="button" class="action primary" data-go="save-request-receipt" disabled>${icon('download')}บันทึกภาพลงเครื่อง</button><a class="action" href="${escapeDirectoryText(receiptStatusUrl(receipt))}">${icon('next')}เปิดหน้าติดตาม</a></div>`:`
 <form class="card facility-request-form" id="request-lookup-form"><label>เลขคำขอ<input type="text" id="request-lookup-code" autocomplete="off" maxlength="19" required placeholder="เช่น AN-…"></label><button class="action primary" type="submit">${icon('search')}ตรวจสถานะ</button></form>`}
 <section class="card request-lookup-image" aria-label="ตรวจสถานะจากภาพ QR">
  <label class="request-scan-drop">
   ${box('search')}<span><strong>เลือกรูปใบรับคำขอ</strong><small>ใช้ภาพที่บันทึกไว้หรือภาพหน้าจอที่มี QR</small></span>
   <input type="file" id="request-lookup-image-file" accept="image/*">
  </label>
  <p id="request-lookup-image-status" role="status"></p>
 </section>
 ${receipt?`<dialog id="request-status-dialog" class="signal-dialog request-status-dialog" data-reference="${receipt}" aria-labelledby="request-status-title">
  <header class="request-status-hero">
   ${box('history')}<div><h2 id="request-status-title">สถานะคำขอ</h2>
   <p>เลขคำขอ <strong>${receipt}</strong>${sample?' · คำขอตัวอย่าง':''}</p></div>
  </header>
  <div class="request-status-body">
   <div class="request-status-result" data-state="loading">
    <span class="request-status-icon" aria-hidden="true" data-request-state-icon>${icon('history')}</span>
    <div><strong data-current-request-state role="status">กำลังตรวจสถานะ</strong><p data-request-guidance hidden></p></div>
   </div>
   <p data-request-checked class="request-status-checked" hidden></p>
  </div>
  <div class="actions request-status-actions"><form method="dialog"><button class="action" autofocus>${icon('close')}ปิด</button></form>${button('ตรวจอีกครั้ง','refresh-request-status','refresh',true)}</div>
 </dialog>`:''}`));
 if(receipt)loadRequestState(document.querySelector('#request-status-dialog'),!facility);
 if(facility){
  const canvas=document.querySelector('#request-receipt-image');
  const caption=document.querySelector('#request-receipt-caption');
  const save=document.querySelector('[data-go=save-request-receipt]');
  drawRequestReceipt(canvas,{receipt,facility,kind:requestKind,sample}).then(()=>{
   if(!canvas.isConnected)return;
   canvas.hidden=false;save.disabled=false;caption.textContent='สแกน QR หรือใช้เลขคำขอในการติดต่อ';
  }).catch(()=>{caption.textContent='สร้างภาพไม่ได้ คุณยังใช้เลขคำขอเพื่อติดตามสถานะได้';});
 }
}
let receiptScannerLoading;
function loadReceiptScanner(){
 if(typeof jsQR==='function')return Promise.resolve();
 if(!receiptScannerLoading)receiptScannerLoading=new Promise((resolve,reject)=>{
  const script=document.createElement('script');
  script.src='jsQR.js?v=1.4.0';
  script.onload=resolve;
  script.onerror=()=>{
   script.remove();receiptScannerLoading=null;
   reject(Error('เปิดเครื่องมืออ่าน QR ไม่ได้ กรุณาลองอีกครั้งหรือกรอกเลขคำขอ'));
  };
  document.head.append(script);
 });
 return receiptScannerLoading;
}
async function checkRequestImage(input){
 const file=input.files[0];
 if(!file)return;
 const status=input.closest('.request-lookup-image').querySelector('[role=status]');
 input.disabled=true;
 status.textContent='กำลังอ่าน QR จากภาพ';
 try{
  await loadReceiptScanner();
  const canvas=document.createElement('canvas');
  const context=canvas.getContext('2d',{willReadFrequently:true});
  const raw=await readRequestImage(file,(image,w,h)=>decodeRequestFrame(canvas,context,image,w,h));
  if(!input.isConnected)return;
  const directory=new URL('./',location.href).pathname;
  const receipt=scannedRequestReference(raw,location.origin,directory);
  if(!receipt){status.textContent='QR นี้ไม่ใช่ใบรับคำขอของระบบ';return;}
  if(location.hash==='#request='+receipt)track(receipt,false);
  else location.hash='request='+receipt;
 }catch(error){status.textContent=error.message;}
 finally{input.value='';input.disabled=false;}
}
async function loadRequestState(dialog,open=false){
 if(!dialog)return;
 if(open&&!dialog.open)dialog.showModal();
 if(dialog.dataset.loading==='1')return;
 const inline=main.querySelector('#request-lookup-state');
 const result=dialog.querySelector('[data-current-request-state]');
 const checked=dialog.querySelector('[data-request-checked]');
 const stateIcon=dialog.querySelector('[data-request-state-icon]');
 const guidance=dialog.querySelector('[data-request-guidance]');
 const statusDetails={
  pending:['history',dialog.dataset.reference.startsWith('DE-')?'ใช้ตรวจสอบขั้นตอนการติดตามในโหมดทดสอบ':'เจ้าหน้าที่จะติดต่อผ่านเบอร์ที่คุณให้ไว้'],
  contacted:['phone','หากมีวันนัด ให้ยึดรายละเอียดที่เจ้าหน้าที่แจ้ง'],
  accepted:['history','เจ้าหน้าที่รับเรื่องแล้ว กรุณารอการติดต่อ'],
  retry_contact:['phone','เจ้าหน้าที่จะลองติดต่ออีกครั้งตามเบอร์ที่ให้ไว้'],
  scheduled:['calendar','ดูวัน เวลา และสถานที่ตามที่เจ้าหน้าที่แจ้ง'],
  attended:['hospital','สอบถามขั้นตอนถัดไปกับหน่วยบริการที่คุณเข้ารับบริการ'],
  test_completed:['check','สอบถามผลตรวจและคำแนะนำจากหน่วยบริการ'],
  follow_up:['phone','ติดตามตามช่องทางที่หน่วยบริการแจ้ง'],
  closed:['check','เก็บเลขคำขอไว้หากต้องสอบถามเพิ่มเติม'],
  error:['alert',''],
  loading:['history','']
 };
 const controls=[...main.querySelectorAll('[data-go=refresh-request-status]')];
 const display=(message,state='')=>{
  result.textContent=message;
  result.closest('.request-status-result').dataset.state=state;
  const [symbol,description]=statusDetails[state]??statusDetails.loading;
  stateIcon.innerHTML=icon(symbol);
  guidance.textContent=description;
  guidance.hidden=!description;
  if(inline)inline.textContent=message;
 };
 dialog.dataset.loading='1';
 controls.forEach(control=>control.disabled=true);
 checked.hidden=true;
 display('กำลังตรวจสถานะล่าสุด','loading');
 try{
  const response=await fetch('request-status.php',{method:'POST',cache:'no-store',credentials:'omit',headers:{'Content-Type':'application/json'},body:JSON.stringify({receipt:dialog.dataset.reference})});
  if(response.status===404){display('ไม่พบเลขคำขอนี้ กรุณาตรวจสอบอีกครั้ง','error');return;}
  if(!response.ok)throw Error();
  const {state,label,checkedAt,appointmentAt,appointmentLabel}=await response.json();
  display(typeof label==='string'?label:Object.hasOwn(receiptStates,state)?receiptStates[state]:'ยังไม่ทราบสถานะ',state);
  if(appointmentLabel){
   guidance.textContent='วันนัด '+appointmentLabel;
   guidance.hidden=false;
  }else if(appointmentAt&&!Number.isNaN(Date.parse(appointmentAt))){
   guidance.textContent='วันนัด '+new Intl.DateTimeFormat('th-TH',{dateStyle:'long',timeStyle:'short',timeZone:'Asia/Bangkok'}).format(new Date(appointmentAt))+' น.';
   guidance.hidden=false;
  }
  if(checkedAt&&!Number.isNaN(Date.parse(checkedAt))){
   checked.textContent='ตรวจเมื่อ '+new Intl.DateTimeFormat('th-TH',{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Bangkok'}).format(new Date(checkedAt));
   checked.hidden=false;
  }
 }catch{display('ยังตรวจสถานะไม่ได้ กรุณากดตรวจอีกครั้ง','error');}
 finally{delete dialog.dataset.loading;controls.forEach(control=>control.disabled=false);}
}
function saveRequestReceipt(){
 const canvas=document.querySelector('#request-receipt-image:not([hidden])');
 if(!canvas)return;
 canvas.toBlob(blob=>{
  if(!blob)return;
  const url=URL.createObjectURL(blob);
  const link=document.createElement('a');
  link.href=url;link.download='Anemia-Portal-'+requestReceipt+'.png';link.click();
  setTimeout(()=>URL.revokeObjectURL(url),1000);
 },'image/png');
}
function openRequestFromHash(){
 const receipt=new URLSearchParams(location.hash.slice(1)).get('request');
 if(receipt&&receiptPattern.test(receipt))track(receipt,false);
}
function missingAnswerIndex(){
 return questions.findIndex((question,index)=>{
  const answer=answers[index];
  if(!questionVisible(question)||(question.required===false&&answer==null))return false;
  return question.multi?!answer?.length||answer.some(item=>question.points[item]==null):question.points[answer]==null;
 });
}
function reviewMissing(){
 const index=missingAnswerIndex();
 if(index===-1){result();return;}
 reviewingMissing=true;
 step=index;
 question();
}
function classify(){
 level=assessmentResult().risk;
 result(true);
}
function nextQuestion(){
 if(answers[step]!=null)logActivity('item_'+(step+1),'answered');
 if(reviewingMissing){reviewingMissing=false;classify();return;}
 if(step===2){assessmentArea();return;}
 continueAssessment(step+1);
}
function continueAssessment(index){
 while(index<questions.length&&!questionVisible(questions[index])){delete answers[index];index++;}
 if(index<questions.length){step=index;question();return;}
 originalAnswers=structuredClone(answers);
 classify();
 logActivity('first',level);
}
function answerQuestion(index){
 if(questions[step].id==='q0'&&index===3){
  set(panel(`${backRow()}<h1 class="title">แบบประเมินนี้สำหรับอายุ 15–49 ปี</h1><p>คุณยังเปิดอ่านข้อมูลเกี่ยวกับภาวะโลหิตจางได้</p>${button('เรียนรู้เรื่องโลหิตจาง','learn','book',true)}`));
  return;
 }
 if(!questions[step].multi){answers[step]=index;nextQuestion();return;}
 const previous=answers[step]??[];
 if(previous.includes(index))answers[step]=previous.filter(item=>item!==index);
 else answers[step]=questions[step].exclusive.includes(index)?[index]:[...previous.filter(item=>!questions[step].exclusive.includes(item)),index];
 question(true);
 main.querySelector(`[data-answer="${index}"]`)?.focus({preventScroll:true});
}
const publicData=demoAggregates.map(({region,period,low,medium,high,unknown})=>({
 region,area:regionLabel(region),period,low,medium,high,unknown
}));
let publicArea='',publicPeriod='';
const publicRows=()=>publicData.filter(row=>(!publicArea||row.area===publicArea)&&(!publicPeriod||row.period===publicPeriod));
const percent=(count,total)=>total?(count/total*100).toLocaleString('th-TH',{maximumFractionDigits:1})+'%':'—';
function publicFilter(id,label,key,current){
 const values=[...new Set(publicData.map(row=>row[key]))];
 return `<label for="${id}"><span class="data-filter-label">${icon(key==='period'?'calendar':'hospital')}${label}</span><select id="${id}"><option value="">ทั้งหมด</option>${values.map(value=>`<option ${value===current?'selected':''}>${value}</option>`).join('')}</select></label>`;
}
const publicRiskGroups=[
 {key:'low',label:'เสี่ยงต่ำ',color:riskChartColors.low},
 {key:'medium',label:'เสี่ยงปานกลาง',color:riskChartColors.medium},
 {key:'high',label:'เสี่ยงสูง',color:riskChartColors.high}
];
function publicCharts(sums,valid){
 let offset=0;
 const groups=publicRiskGroups.map(group=>{
  const count=sums[group.key],width=valid?count/valid*100:0;
  const item={...group,count,width,offset,labelValue:`${count.toLocaleString('th-TH')} ครั้ง · ${percent(count,valid)}`};
  offset+=width;
  return item;
 });
 const maximum=Math.max(1,...groups.map(group=>group.count));
 return `<div class="public-charts">
 <section class="card data-chart">
 <div class="admin-chart-title">${box('chart')}<div><h2>จำนวนผลประเมิน</h2><p>เปรียบเทียบจำนวนครั้งในแต่ละระดับ</p></div></div>
 <div class="public-columns">${groups.map(({label,count,color},index)=>`<div class="public-column">
 <div class="public-column-area"><strong>${count.toLocaleString('th-TH')}</strong><span class="public-column-bar" style="--value:${count/maximum*100}%;--tone:${color};--delay:${index*90}ms"></span></div><small>${label}</small></div>`).join('')}</div></section>
 <section class="card data-chart">
 <div class="admin-chart-title">${box('pulse')}<div><h2>สัดส่วนระดับความเสี่ยง</h2><p>ชี้หรือแตะสีบนกราฟเพื่อดูรายละเอียด</p></div></div>
 <div class="public-donut-layout"><div class="donut-callout-stage"><div class="public-donut">
 <svg viewBox="0 0 120 120" role="group" aria-label="กราฟสัดส่วนระดับความเสี่ยง"><circle cx="60" cy="60" r="${donutRadius}" class="public-donut-base"/>
 ${groups.filter(group=>group.width>0).map(({key,label,color,width,offset,labelValue})=>`<path d="${donutArc({offset,width})}" stroke="${color}" tabindex="0" role="button" aria-pressed="false" aria-label="${label} ${labelValue}" data-public-segment="${key}" data-public-label="${label}" data-public-value="${labelValue}"/>`).join('')}</svg>
 <div class="public-donut-center"><strong>${valid.toLocaleString('th-TH')}</strong><span>ครั้งที่สรุประดับได้</span></div></div>
 ${donutCallouts(groups,valid,({key,label,labelValue})=>`data-public-segment="${key}" data-public-label="${label}" data-public-value="${labelValue}"`,count=>count.toLocaleString('th-TH'))}</div>
 <div class="public-donut-detail" id="public-donut-detail" role="status">เลือกสีบนกราฟหรือชื่อระดับ</div>
 </div></section></div>`;
}
let publicSelectedSegment=null, publicTooltipTimer=null, mapTooltipTimer=null;
function highlightPublicSegment(segment){
 const detail=document.querySelector('#public-donut-detail');
 if(!detail)return;
 for(const node of document.querySelectorAll('[data-public-segment]')){
  node.classList.toggle('segment-highlight',Boolean(segment&&node.dataset.publicSegment===segment.dataset.publicSegment));
  node.setAttribute('aria-pressed',String(Boolean(publicSelectedSegment&&node.dataset.publicSegment===publicSelectedSegment.dataset.publicSegment)));
 }
 detail.classList.toggle('is-highlighted',Boolean(segment));
 detail.textContent=segment?`${segment.dataset.publicLabel} · ${segment.dataset.publicValue}`:'เลือกสีบนกราฟหรือชื่อระดับ';
}
function pickPublicSegment(segment){
 clearTimeout(publicTooltipTimer);
 publicSelectedSegment=publicSelectedSegment?.dataset.publicSegment===segment.dataset.publicSegment?null:segment;
 highlightPublicSegment(publicSelectedSegment);
}
for(const [eventName,enter] of [['pointerover',true],['pointerout',false],['focusin',true],['focusout',false]]){
 document.addEventListener(eventName,event=>{
  const segment=event.target.closest?.('[data-public-segment]');
  if(!segment||segment.contains(event.relatedTarget))return;
  clearTimeout(publicTooltipTimer);
  if(eventName==='pointerover')publicTooltipTimer=setTimeout(()=>{if(segment.isConnected)highlightPublicSegment(segment);},180);
  else highlightPublicSegment(enter?segment:publicSelectedSegment);
 });
}
document.addEventListener('keydown',event=>{
 const segment=event.target.closest?.('path[data-public-segment]');
 if(segment&&(event.key==='Enter'||event.key===' ')){event.preventDefault();pickPublicSegment(segment);}
});
function publicTotals(rows){
 return Object.fromEntries(['low','medium','high','unknown'].map(key=>[key,rows.reduce((sum,row)=>sum+row[key],0)]));
}
function publicMap(sums,valid){
 const regionTotals=healthRegionMap.map(shape=>{
  const data=publicTotals(publicData.filter(row=>row.region===shape.region&&(!publicPeriod||row.period===publicPeriod)));
  return {...shape,total:data.low+data.medium+data.high+data.unknown,high:data.high};
 });
 const max=Math.max(1,...regionTotals.map(row=>row.total));
 const selected=regionTotals.find(row=>regionLabel(row.region)===publicArea);
 const total=valid+sums.unknown;
 return `<section class="card data-chart public-region-map">
 <div class="admin-chart-title">${box('hospital')}<div><h2>ผลประเมินตามเขตสุขภาพ</h2><p>ชี้เพื่อดูยอดรวม หรือคลิกเขตเพื่อดูรายละเอียด</p></div></div>
 <div class="region-map-layout"><div class="region-map-stage public-map-stage">
 <svg viewBox="0 0 430 700" role="group" aria-label="เลือกเขตสุขภาพจากแผนที่ประเทศไทย">
 <defs><filter id="public-map-shadow" x="-15%" y="-10%" width="130%" height="130%"><feDropShadow dx="0" dy="4" stdDeviation="2" flood-color="#62416f" flood-opacity=".22"/></filter></defs>
 <g class="region-map-shapes" filter="url(#public-map-shadow)">${regionTotals.map(({region,path,anchor:[x,y],total:count,high})=>`<g data-public-region="${region}" data-map-tooltip="${regionLabel(region)} · ประเมิน ${count.toLocaleString('th-TH')} ครั้ง · เสี่ยงสูง ${high.toLocaleString('th-TH')} ครั้ง" role="button" tabindex="0" aria-label="${regionLabel(region)} ประเมิน ${count.toLocaleString('th-TH')} ครั้ง" aria-pressed="${selected?.region===region}"><path d="${path}" fill-rule="evenodd" fill="hsl(271 36% ${Math.round(88-31*count/max)}%)"/><text x="${x}" y="${y}" aria-hidden="true">${region}</text></g>`).join('')}</g></svg>
 <div class="public-map-tooltip" id="public-map-tooltip" aria-hidden="true" hidden></div></div>
 <div class="region-map-controls public-map-controls"><div class="public-map-heading">${box('chart')}<div><h3>${selected?regionLabel(selected.region):'ทุกเขตสุขภาพ'}</h3>
 <p>${publicPeriod||'ทุกเดือนในชุดตัวอย่าง'} · ข้อมูลจำลอง</p></div></div>
 <dl class="public-map-summary"><div><dt>ประเมินทั้งหมด</dt><dd>${total.toLocaleString('th-TH')} ครั้ง</dd></div><div><dt>สรุประดับได้</dt><dd>${valid.toLocaleString('th-TH')} ครั้ง</dd></div><div><dt>ผลเสี่ยงสูง</dt><dd>${sums.high.toLocaleString('th-TH')} ครั้ง · ${percent(sums.high,valid)}</dd></div></dl>
 <div class="region-map-picker" aria-label="เลือกเขตสุขภาพ">${healthRegionMap.map(({region})=>`<button data-public-region="${region}" aria-label="${regionLabel(region)}" aria-pressed="${selected?.region===region}">${region}</button>`).join('')}</div>
 ${selected?button('ดูทุกเขต','public-clear-region','refresh'):''}
 </div></div>
 <small class="public-map-credit"><a href="https://github.com/GeoThai/boundaries/tree/v2026.10.23" target="_blank" rel="noopener noreferrer">ขอบเขตแผนที่ดัดแปลงจาก GeoThai/boundaries</a> · <a href="https://creativecommons.org/licenses/by/3.0/igo/" target="_blank" rel="noopener noreferrer">CC BY 3.0 IGO</a></small></section>`;
}
function selectPublicRegion(region,fromMap=false){
 publicArea=region?regionLabel(region):'';
 const selector=region?`${fromMap?'g':'button'}[data-public-region="${region}"]`:'#data-area';
 updatePublicSample(selector);
}
for(const [name,enter] of [['pointerover',true],['pointerout',false],['focusin',true],['focusout',false]]){
 document.addEventListener(name,event=>{
  const shape=event.target.closest?.('g[data-map-tooltip]');
  if(!shape||shape.contains(event.relatedTarget))return;
  clearTimeout(mapTooltipTimer);
  const tip=document.querySelector('#public-map-tooltip');
  if(!tip)return;
  if(!enter){tip.hidden=true;return;}
  const show=()=>{if(shape.isConnected){tip.textContent=shape.dataset.mapTooltip;tip.hidden=false;}};
  if(name==='pointerover')mapTooltipTimer=setTimeout(show,180);
  else show();
 });
}
document.addEventListener('keydown',event=>{
 const shape=event.target.closest?.('g[data-public-region]');
 if(shape&&(event.key==='Enter'||event.key===' ')){event.preventDefault();selectPublicRegion(Number(shape.dataset.publicRegion),true);}
});
async function readPublicActivity(filters=new URLSearchParams()){
 const response=await fetch('activity.php?'+filters,{credentials:'omit',cache:'no-store'});
 if(!response.ok)throw new Error('Activity unavailable');
 return response.json();
}
function updatePublicProvinceOptions(form){
 const region=Number(form.elements.region.value);
 form.elements.province.replaceChildren(new Option('ทุกจังหวัด',''),...[...nationalProvinces]
  .filter(([, ,zone])=>!region||zone===region)
  .sort((a,b)=>a[1].localeCompare(b[1],'th'))
  .map(([code,name])=>new Option(name,code)));
}
async function loadPublicActivity(target){
 const section=target.closest('section');
 const sample=section.nextElementSibling;
 const retry=section.querySelector('[data-go="reload-public-activity"]');
 const form=section.querySelector('.public-area-filters');
 const metrics=[...section.querySelectorAll('[data-live-metric]')];
 retry.disabled=true;
  const metricPanel=section.querySelector('.public-live-metrics');
  metricPanel.setAttribute('aria-busy','true');
  section.classList.add('is-report-loading');
 for(const select of form.querySelectorAll('select'))select.disabled=true;
 target.textContent='กำลังโหลดสถิติ';
 try{
  const {region,province}=form.elements;
  const filters=new URLSearchParams({region:region.value,province:province.value});
  const data=await readPublicActivity(filters);
  if(!/^\d{4}-(0[1-9]|1[0-2])$/.test(data.month))throw new Error('Invalid month');
  const month=new Intl.DateTimeFormat('th-TH-u-ca-buddhist',{month:'long',year:'numeric',timeZone:'Asia/Bangkok'}).format(new Date(data.month+'-01T00:00:00Z'));
  metrics.forEach(metric=>{
   const value=data[metric.dataset.liveMetric];
   metric.textContent=Number.isSafeInteger(value)&&value>=10?value.toLocaleString('th-TH')+' ครั้ง':'ต่ำกว่า 10 ครั้ง';
  });
  const area=province.value?province.selectedOptions[0].textContent:region.value?regionLabel(Number(region.value)):'ทั่วประเทศ';
  target.textContent='ประจำเดือน '+month+' · '+area;
  sample.hidden=data.sample_enabled!==true;
  if(!sample.hidden&&target.isConnected)observeBarCharts();
 }catch{
  target.textContent='โหลดสถิติไม่ได้ในขณะนี้ กดโหลดใหม่เพื่อลองอีกครั้ง';
  metrics.forEach(metric=>metric.textContent='—');
  sample.hidden=true;
 }finally{
  retry.disabled=false;
  metricPanel.setAttribute('aria-busy','false');
  section.classList.remove('is-report-loading');
  for(const select of form.querySelectorAll('select'))select.disabled=false;
 }
}
function publicSampleMarkup(){
 const rows=publicRows();
 const sums=publicTotals(rows);
 const valid=sums.low+sums.medium+sums.high;
 publicSelectedSegment=null;clearTimeout(publicTooltipTimer);clearTimeout(mapTooltipTimer);
 return `<h2>ข้อมูลจำลอง</h2>
 <div class="data-toolbar"><div class="data-filters">${publicFilter('data-area','พื้นที่','area',publicArea)}${demoPeriodFilters('data-period',publicPeriod)}</div>${button('ดาวน์โหลด CSV ตัวอย่าง','export-public','download')}</div>
 <div class="grid data-kpis"><section class="card">${box('history')}<strong>${(valid+sums.unknown).toLocaleString('th-TH')}</strong><div>ครั้งที่ทำแบบประเมิน</div></section><section class="card">${box('check')}<strong>${valid.toLocaleString('th-TH')}</strong><div>ครั้งที่สรุประดับได้</div></section><section class="card">${box('refresh')}<strong>${sums.unknown.toLocaleString('th-TH')}</strong><div>ครั้งที่ยังสรุประดับไม่ได้</div></section></div>
 ${publicMap(sums,valid)}
 ${publicCharts(sums,valid)}
 <p class="notice">ร้อยละคำนวณจาก ${valid.toLocaleString('th-TH')} ครั้งที่สรุประดับได้ ในชุดข้อมูลจำลอง</p>`;
}
function updatePublicSample(focusSelector){
 const sample=main.querySelector('.public-sample-data:not([hidden])');
 if(!sample)return;
 const scroll=window.scrollY;
 sample.innerHTML=publicSampleMarkup();
 if(window.scrollY!==scroll)window.scrollTo({top:scroll,behavior:'instant'});
 observeBarCharts();
 if(focusSelector)sample.querySelector(focusSelector)?.focus({preventScroll:true});
}
function openData(){
 set(panel(`${backRow()}<header class="data-hero"><div class="data-hero-art">${box('chart')}</div><div><div class="eyebrow">Open Data</div><h1 class="title data-heading">${icon('chart')}<span>ภาพรวมผลประเมินโลหิตจาง</span></h1><p>ดูสถิติการใช้งานแบบประเมินต้นแบบ แยกตามเขตสุขภาพและจังหวัด</p></div></header>
 <section class="card data-chart public-live-panel">
  <div class="public-live-heading">
   <div class="admin-chart-title">${box('chart')}<div><h2>สถิติการใช้งานจริง</h2><div class="public-loading-status"><span class="report-spinner" aria-hidden="true"></span><p id="public-activity" role="status">กำลังโหลดสถิติ</p></div></div></div>
   ${button('โหลดสถิติใหม่','reload-public-activity','refresh')}
  </div>
  <form class="public-area-filters">
   <label>เขตสุขภาพ<select name="region"><option value="">ทุกเขตสุขภาพ</option>${adminRegions.map(zone=>`<option value="${zone}">${regionLabel(zone)}</option>`).join('')}</select></label>
   <label>จังหวัด<select name="province"><option value="">ทุกจังหวัด</option></select></label>
  </form>
  <div class="public-live-metrics">
   <div>${box('history')}<div><span>เริ่มแบบประเมิน</span><strong data-live-metric="started">—</strong></div></div>
   <div>${box('check')}<div><span>ทำรอบแรกครบ</span><strong data-live-metric="completed">—</strong></div></div>
   <div>${box('refresh')}<div><span>ตอบคำถามทบทวน</span><strong data-live-metric="reviewed">—</strong></div></div>
   <div>${box('hospital')}<div><span>เปิดค้นหาสถานบริการ</span><strong data-live-metric="directory">—</strong></div></div>
  </div>
  <details class="public-data-guide"><summary>${icon('help')}อ่านตัวเลขอย่างไร</summary>
   <ul><li>นับตามรอบประเมินที่เริ่มในเดือนนั้น คนเดียวอาจเริ่มหลายรอบได้</li>
    <li>ยอดเริ่มรวมการทดลองเส้นทางแจ้งเตือน ส่วนยอดทำครบจะนับเมื่อทำแบบประเมินรอบแรกจบ</li>
    <li>ยอดประเทศรวมรอบที่ไม่ระบุจังหวัด ยอดรายเขตและจังหวัดนับตามจังหวัดที่ผู้ใช้เลือก ยอดต่ำกว่า 10 ครั้งแสดงเป็นช่วง</li></ul>
  </details>
 </section>
 <section class="public-sample-data" hidden aria-label="ข้อมูลจำลอง">${publicSampleMarkup()}</section>
 <section class="card data-chart data-cta"><h2 class="data-heading">${box('book')}<span>ดูแลสุขภาพของคุณ</span></h2><div class="actions">${button('ลองประเมินตนเอง','start','check',true)}${button('อ่านความรู้เรื่องโลหิตจาง','learn','book')}</div></section>`,true));
 updatePublicProvinceOptions(main.querySelector('.public-area-filters'));
 loadPublicActivity(document.querySelector('#public-activity'));
}
async function exportPublic(){
 try{if((await readPublicActivity()).sample_enabled!==true){openData();return;}}
 catch{openData();return;}
 const rows=['พื้นที่,เดือน,เสี่ยงต่ำ,เสี่ยงปานกลาง,เสี่ยงสูง,ยังสรุประดับไม่ได้,รวมครั้ง,ประเภทข้อมูล'];
 for(const row of publicRows())rows.push([row.area,row.period,row.low,row.medium,row.high,row.unknown,row.low+row.medium+row.high+row.unknown,'จำลอง'].join(','));
 const href=URL.createObjectURL(new Blob(['\uFEFF'+rows.join('\r\n')],{type:'text/csv;charset=utf-8'}));
 const link=document.createElement('a');
 link.href=href;link.download='anemia-open-data-demo.csv';link.click();
 setTimeout(()=>URL.revokeObjectURL(href),1000);
}
document.addEventListener('change',event=>{
 if(event.target.id==='request-lookup-image-file'){checkRequestImage(event.target);return;}
 if(event.target.matches('input[name=signal-scenario]:checked')){showSignalNext(event.target.value);return;}
 const {id,value}=event.target;
 const areaForm=event.target.closest('.public-area-filters');
 if(areaForm){
  if(event.target.name==='region')updatePublicProvinceOptions(areaForm);
  loadPublicActivity(document.querySelector('#public-activity'));
  return;
 }
 if(id==='data-area')publicArea=value;
 else if(id==='data-period-year')publicPeriod=latestDemoPeriodForYear(value);
 else if(id==='data-period')publicPeriod=value;
 else return;
 updatePublicSample('#'+id);
});
function exportData(){const rows=['assessment_id,version,first_answers,confirmed_answers,displayed_result,request_status'];if(originalAnswers.length)rows.push(`DEMO-001,V${screeningVersion},${originalAnswers.map(value=>Array.isArray(value)?value.join('+'):value).join('|')},${answers.map(value=>Array.isArray(value)?value.join('+'):value).join('|')},${level},${request?stageNames[stage]:''}`);const link=document.createElement('a');const url=URL.createObjectURL(new Blob(['\uFEFF'+rows.join('\n')],{type:'text/csv;charset=utf-8'}));link.href=url;link.download='anemia-demo.csv';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
document.querySelectorAll('[data-icon]').forEach(el=>el.innerHTML=icon(el.dataset.icon));
document.addEventListener('pointerdown',event=>{
 if(!event.target.closest('.team-tip'))main.querySelectorAll('.team-tip button[aria-expanded=true]').forEach(button=>button.setAttribute('aria-expanded','false'));
});
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'&&document.activeElement?.matches('.team-tip button')){
  document.activeElement.setAttribute('aria-expanded','false');
  document.activeElement.blur();
 }
});
document.addEventListener('click',event=>{
 const el=event.target.closest('button,path[data-public-segment],path[data-admin-risk],g[data-public-region]');if(!el)return;
 if(el.dataset.calendarShift!==undefined){
  const calendar=el.closest('.request-calendar');
  const offset=Math.max(0,Math.min(6,Number(calendar.dataset.offset)+Number(el.dataset.calendarShift)));
  const shift=el.dataset.calendarShift;
  renderRequestCalendar(calendar,offset);
  (calendar.querySelector('[data-calendar-shift="'+shift+'"]:not(:disabled)')??calendar.querySelector('[data-calendar-day]:not(:disabled)'))?.focus({preventScroll:true});
  return;
 }
 if(el.dataset.calendarDay!==undefined){pickRequestDate(el.closest('.request-calendar'),el.dataset.calendarDay);return;}
 if(el.dataset.selectFacility!==undefined){
  const site=searchableDirectory[Number(el.dataset.selectFacility)];
  if(site)selectedFacility(site);
  return;
 }
 if(el.dataset.facilityRequest!==undefined){
  const site=searchableDirectory[Number(el.dataset.facilityIndex)];
  const kind=el.dataset.facilityRequest;
  if(site&&['appointment','callback'].includes(kind)){
   if(kind==='callback')logActivity('callback_open');
   facilityRequestForm(site,kind,el.dataset.facilityTrial==='1');
  }
  return;
 }
 if(el.dataset.answer!==undefined){answerQuestion(Number(el.dataset.answer));return;}
 if(el.dataset.riskAnswer!==undefined){finishRiskReview(Number(el.dataset.riskAnswer));return;}
 if(el.dataset.article){openArticle(el.dataset.article);return;}
 if(el.dataset.category!==undefined){
  knowledgeCategory=['',...new Set(knowledge.map(article=>article[1]))][Number(el.dataset.category)];
  document.querySelectorAll('[data-category]').forEach(button=>button.setAttribute('aria-pressed',String(button===el)));
  document.querySelector('#knowledge-list').innerHTML=knowledgeCards();
  return;
 }
 if(el.dataset.chartRegion!==undefined){selectChartRegion(Number(el.dataset.chartRegion));return;}
 if(el.dataset.publicRegion){selectPublicRegion(Number(el.dataset.publicRegion),el.tagName.toLowerCase()==='g');return;}
 if(el.dataset.adminRisk){pickAdminRisk(el);return;}
 if(el.dataset.publicSegment){pickPublicSegment(el);return;}
 if(el.dataset.rolloutCode){toggleProvinceReadiness(el.dataset.rolloutCode);return;}
 if(el.dataset.adminView){adminView=el.dataset.adminView;staff();return;}
 if(el.dataset.directoryType!==undefined){
  directoryType=Number(el.dataset.directoryType);
  renderDirectory();
  document.querySelector(`[data-directory-type="${directoryType}"]`)?.focus();
  return;
 }
 switch(el.dataset.go){
 case 'project':project();break;case 'home':home();break;case 'start':chooseAssessmentGroup();break;
 case 'back':goBack();break;
 case 'assessment-public':signalDemo('public');break;
 case 'assessment-student':signalDemo('student');break;
 case 'signal-urgent':signalAlert(true);break;
 case 'signal-check':signalAlert(false);break;
 case 'signal-facilities':logActivity('directory');facilities(false);break;
 case 'signal-callback':logActivity('directory');facilities(true);break;
 case 'review-risk':riskReview();break;
 case 'review-unsure':finishRiskReview();break;
 case 'review-confirm':{
  const message=document.querySelector('#review-message');
  if(questions[reviewIndex].measurements){
   const weight=Number(document.querySelector('#review-weight').value), height=Number(document.querySelector('#review-height').value);
   if(weight<1||weight>500||height<50||height>250){message.textContent='ลองตรวจน้ำหนักและส่วนสูงอีกครั้ง';break;}
   finishRiskReview(weight/(height/100)**2<18.5?0:1);
  }else{
   const selected=[...document.querySelectorAll('[name=review-symptom]:checked')].map(input=>Number(input.value));
   if(!selected.length||(selected.length>1&&selected.some(i=>questions[reviewIndex].exclusive.includes(i)))){message.textContent='ตรวจคำตอบที่ต้องเลือกเพียงข้อเดียว';break;}
   finishRiskReview(selected);
  }
  break;
 }
 case 'assessment':if(!screeningConfig&&location.protocol!=='file:'){set(panel('โหลดแบบประเมินไม่ได้ กรุณาเปิดหน้าใหม่'));break;}if(!activityRound)startActivity();reviewed=false;reviewIndex=null;answers=[];originalAnswers=[];bodyMeasurements=null;reviewingMissing=false;request=null;requestKind=null;requestReceipt=null;requestFacilityId=null;stage=0;step=0;question();break;
 case 'skip-optional':if(questions[step].required===false){delete answers[step];nextQuestion();}break;
 case 'skip-measurements':bodyMeasurements=null;answerQuestion(2);break;
 case 'next-multi':if(questions[step].multi&&answers[step]?.length)nextQuestion();break;
 case 'result':reviewingMissing=false;originalAnswers.length?result():home();break;case 'restart':restart();break;case 'review':riskReview();break;case 'review-missing':reviewMissing();break;
 case 'learn':learn();break;case 'lesson':lesson();break;
 case 'correct':completeTeamLesson();break;
 case 'team-challenge':showTeamChallenge();break;
 case 'team-join':showTeamChallenge(true);break;
 case 'team-preview':showTeamNetworkPreview();break;
 case 'team-share':shareTeamChallenge();break;
 case 'team-tip':{
  const open=el.getAttribute('aria-expanded')==='true';
  main.querySelectorAll('.team-tip button[aria-expanded=true]').forEach(button=>button.setAttribute('aria-expanded','false'));
  el.setAttribute('aria-expanded',String(!open));
  if(open)el.blur();
  break;
 }
 case 'team-qr':showTeamInviteQr();break;
 case 'tryagain':document.querySelector('#feedback').textContent='ลองมองหาปุ่มที่เปิดรายชื่อหน่วยบริการ';break;
 case 'facilities':logActivity('directory');facilities(false);break;case 'callback-directory':logActivity('directory');facilities(true);break;
 case 'edit-request-phone':{const form=document.querySelector('#facility-request-form');if(form.dataset.busy!=='1'){delete form.dataset.token;delete form.dataset.otpMode;setRequestVerification(form,false);}break;}
 case 'facility-directory':facilities(false);break;case 'facility-location':locateFacilities();break;
 case 'open-data':openData();break;case 'reload-public-activity':loadPublicActivity(document.querySelector('#public-activity'));break;case 'public-clear-region':selectPublicRegion(null);break;case 'export-public':exportPublic();break;case 'track':track();break;case 'save-request-receipt':saveRequestReceipt();break;case 'refresh-request-status':loadRequestState(document.querySelector('#request-status-dialog'),true);break;case 'staff-entry':if(window.location?.protocol==='http:'||window.location?.protocol==='https:'){window.location.assign('login');}else staff();break;case 'staff':staff();break;case 'admin-clear-region':if(adminScope()?.key==='central'){adminRegion='';staff();document.querySelector('#admin-region')?.focus();}break;case 'admin-reports':if(canReport(adminScope())){adminView='reports';staff();}break;case 'admin-csv':adminExport();break;case 'admin-print':if(canReport(adminScope())&&adminView==='reports')printDemoReport(adminScope());break;case 'advance':if(canUpdateQueue(adminScope())&&stage<2){stage++;staff();}break;case 'export':if(canUpdateQueue(adminScope()))exportData();break;
 }
});
if(formPreview){
 document.body.classList.add('voice-preview-page');
 document.addEventListener('click',event=>{
  const link=event.target.closest('a,[data-go]');
  if(link&&!['next-multi','skip-measurements','skip-optional','review-risk','review-confirm','review-unsure','review-missing'].includes(link.dataset.go)){
   event.preventDefault();event.stopImmediatePropagation();
  }
 },true);
 document.addEventListener('submit',event=>{
  if(!['measurements','assessment-area'].includes(event.target.id)&&!event.target.querySelector('[name=province]')){event.preventDefault();event.stopImmediatePropagation();}
 },true);
 question();
}else if(previewSlot && (Object.hasOwn(levels,previewSlot)||knowledge.some(article=>article[0]===previewSlot))){
 document.body.classList.add('voice-preview-page');
 document.addEventListener('click',event=>{
  if(event.target.closest('a,button:not(.voice-speaker)')){event.preventDefault();event.stopImmediatePropagation();}
 },true);
 if(Object.hasOwn(levels,previewSlot)){
  level=previewSlot;
  result();
 }else openArticle(previewSlot);
}else{
home();
if(testAppointmentOtp)facilities(false);
else if(teamInvite||new URLSearchParams(location.search).has('team'))showTeamChallenge();
else {
 switch(new URLSearchParams(location.search).get('view')){
  case 'start':chooseAssessmentGroup();break;
  case 'learn':learn();break;
  case 'facility-directory':facilities(false);break;
  case 'track':track();break;
  case 'project':project();break;
  case 'features':publicFeatures();break;
  case 'open-data':openData();break;
  default:openRequestFromHash();
 }
}
window.addEventListener('hashchange',openRequestFromHash);
}
