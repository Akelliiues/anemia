(()=>{
 const root=document.getElementById('screening-studio'), $=id=>document.getElementById('studio-'+id);
 const [model,editable,version]=JSON.parse($('data').textContent);
 const rows=model.questions,form=$('question'),fields=form.elements,editor=$('editor');
 let dirty=false,index,drag;
 const notice=value=>$('notice').textContent=value;
 function changed(){
  dirty=true;
  notice('แก้ไขแล้ว · ยังไม่ได้บันทึกฉบับร่าง');
  if($('publish'))$('publish').disabled=true;
 }
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=true;}});
 $('version').onchange=e=>location.assign('dashboard.php?view=assessment&edition='+e.target.value);
 root.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
 if($('publish')){
  $('publish').onclick=()=>$('confirm').showModal();
  $('form').elements.approved.onchange=e=>$('form').querySelector('[value=publish]').disabled=!e.target.checked;
 }
 async function submit(operation){
  const data=new FormData($('form'));
  data.set('operation',operation);
  data.set('definition',JSON.stringify(model));
  const result=await fetch(location.href,{method:'POST',body:data});
  if(!result.ok)throw Error(result.status===422?await result.text():'ตรวจสิทธิ์หรือเปิดหน้าจัดการใหม่');
  if(operation==='preview')return result.json();
  if(!result.redirected)throw Error('บันทึกไม่ได้ กรุณาตรวจสอบสถานะการเข้าสู่ระบบ');
  dirty=false;location.replace(result.url);
 }
 $('form').onsubmit=async e=>{
  e.preventDefault();
  const button=e.submitter;
  if(!button)return;
  button.disabled=true;
  try{await submit(button.value);}
  catch(error){$('confirm').close();notice(error.message);button.disabled=false;}
 };
 async function preview(){
  $('frame').removeAttribute('src');
  try{
   const definition=editable?await submit('preview'):model;
   window.screeningPreview={...definition,version};
   $('frame').src='index.html?screeningPreview=1';
  }catch(error){notice(error.message);}
 }
 $('retry').onclick=preview;
 function pane(number){
  root.querySelectorAll('[data-pane]').forEach(b=>{b.classList.toggle('primary',b.dataset.pane===number);b.setAttribute('aria-pressed',String(b.dataset.pane===number));});
  root.querySelectorAll('[data-content]').forEach(s=>s.hidden=s.dataset.content!==number);
  if(number==='3')preview();else $('frame').removeAttribute('src');
  if(number==='1')render();
 }
 root.querySelector('.studio-nav').addEventListener('click',event=>{
  const tab=event.target.closest('button[data-pane]');
  if(tab)pane(tab.dataset.pane);
 });
 function move(from,to){
  if(!editable||!Number.isInteger(from)||from<1||to<1||to>=rows.length||from===to)return;
  rows.splice(to,0,rows.splice(from,1)[0]);changed();render();
 }
 function render(){
  const list=$('list');list.replaceChildren();
  let count=0;
  rows.forEach((q,i)=>{
   const row=document.createElement('div');
   row.className='studio-item';
   row.innerHTML='<button class="studio-caption" type="button"></button>';
   const caption=row.firstChild;
   caption.textContent=(q.enabled?++count+'. ':'ปิด · ')+q.prompt;
   caption.onclick=()=>edit(i);
   if(editable&&i){
    row.draggable=true;
    row.ondragstart=()=>drag=i;
    row.ondragend=()=>drag=null;
    row.ondragover=e=>e.preventDefault();
    row.ondrop=e=>{e.preventDefault();move(drag,i);};
    for(const delta of [-1,1]){
     const btn=document.createElement('button');
     btn.className='action';btn.textContent=delta<0?'↑':'↓';btn.title=delta<0?'เลื่อนขึ้น':'เลื่อนลง';
     btn.disabled=i+delta<1||i+delta>=rows.length;btn.onclick=()=>move(i,i+delta);row.append(btn);
    }
    const toggle=document.createElement('input');toggle.type='checkbox';toggle.checked=q.enabled;
    toggle.setAttribute('role','switch');toggle.setAttribute('aria-label','เปิดใช้ '+q.prompt);
    toggle.onchange=()=>{q.enabled=toggle.checked;changed();render();};row.append(toggle);
   }
   list.append(row);
  });
 }
 function addOption(label='',value=null,exclusive=false,locked=false){
  const el=document.createElement('div');el.className='studio-choice';
  el.innerHTML='<input required maxlength="160" aria-label="คำตอบ" placeholder="คำตอบ"><input type="number" min="0" max="99" aria-label="คะแนน" placeholder="คะแนน"><label><input type="checkbox"> เลือกเดี่ยว</label><button type="button" class="action" aria-label="ลบตัวเลือก">×</button>';
  el.children[0].value=label;el.children[1].value=value??'';
  el.querySelector('label').hidden=!fields.multi.checked;
  el.querySelector('label input').checked=exclusive;
  el.lastChild.disabled=locked;
  el.lastChild.onclick=()=>el.remove();
  if(locked)el.children[0].readOnly=true;
  $('options').append(el);
 }
 function edit(i){
  index=i;
  const q=rows[i]??{prompt:'',topic:'',symbol:'history',cue:'',options:['',''],points:[0,0],required:true};
  const fixed=['q0','q1'].includes(q.id);
  for(const field of ['topic','symbol','prompt','cue'])fields[field].value=q[field];
  fields.multi.checked=!!q.multi;fields.multi.disabled=fixed;
  fields.required.checked=q.required;fields.required.disabled=i===0;
  fields.when.replaceChildren(new Option('แสดงทุกครั้ง',''));
  fields.when.disabled=rows.slice(0,i).filter(q=>q.enabled).length<3;
  rows.slice(0,i).forEach((prev,n)=>{
   if(prev.enabled)prev.options.forEach((o,j)=>fields.when.add(new Option('ข้อ '+(n+1)+' · '+o,prev.id+':'+j)));
  });
  fields.when.value=q.when?q.when.id+':'+q.when.answer:'';
  $('help').textContent=fixed?'คงตัวเลือกอายุและ BMI ตามวิธีประมวลผลเดิม': 'เลือกเดี่ยว หมายถึงห้ามเลือกร่วมกับคำตอบอื่น';
  $('options').replaceChildren();$('option').disabled=fixed;
  q.options.forEach((o,j)=>addOption(o,q.points[j],q.exclusive?.includes(j),fixed));
  if(editable){
   $('delete').hidden=!i||!rows[i];$('delete').textContent='ลบคำถาม';
  }
  editor.showModal();
 }
 fields.multi.onchange=()=>$('options').querySelectorAll('label').forEach(el=>el.hidden=!fields.multi.checked);
 $('option').onclick=()=>addOption();
 if(editable){
  $('add').onclick=()=>edit(rows.length);
  $('delete').onclick=()=>{
   if($('delete').textContent==='ลบคำถาม'){$('delete').textContent='ยืนยันลบคำถาม';return;}
   rows.splice(index,1);changed();render();editor.close();
  };
 }
 form.onsubmit=e=>{
  e.preventDefault();if(!editable)return;
  const q={...rows[index],options:[],points:[],exclusive:[]};
  if(!q.id){q.id='q'+crypto.randomUUID();q.enabled=true;}
  for(const field of ['topic','symbol','prompt','cue'])q[field]=fields[field].value;
  q.required=fields.required.checked;q.multi=fields.multi.checked;
  const [id,answer]=fields.when.value.split(':');
  q.when=id&&!fields.when.disabled?{id,answer:Number(answer)}:null;
  [...$('options').children].forEach((el,j)=>{
   q.options.push(el.children[0].value);
   const v=el.children[1].value;q.points.push(v===''?null:Number(v));
   if(q.multi&&el.querySelector('label input').checked)q.exclusive.push(j);
  });
  if(q.options.length<2||q.options.length>12){$('help').textContent='ระบุ 2–12 ตัวเลือก';return;}
  rows[index]=q;editor.close();changed();render();
 };
 function range(){
  $('range').textContent='ต่ำ 0–'+(model.medium-1)+' · ปานกลาง '+model.medium+'–'+(model.high-1)+' · สูงตั้งแต่ '+model.high+' คะแนน';
 }
 for(const band of ['medium','high']){
  const input=document.getElementById('band-'+band);
  input.value=model[band];input.oninput=()=>{model[band]=Number(input.value);range();changed();};
 }
 model.messages??={};
 root.querySelectorAll('[data-band]').forEach(el=>{
  el.value=model.messages[el.dataset.band]??'';
  el.oninput=()=>{model.messages[el.dataset.band]=el.value;changed();};
 });
 range();render();pane(editable?'1':'0');
})();