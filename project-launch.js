(() => {
 const backup = document.getElementById('launch-export');
 const file = document.getElementById('launch-file');
 const review = document.getElementById('launch-review');
 const status = document.getElementById('launch-status');
 const dialog = document.getElementById('launch-confirm');
 const form = dialog.querySelector('form[method="post"]');
 const group = backup.elements.group;
 function resetFile(){
  file.value='';
  review.disabled=true;
  status.textContent='';
 }
 group.addEventListener('change',resetFile);
 backup.addEventListener('submit',resetFile);
 backup.closest('dialog').addEventListener('close',()=>{
  backup.reset();
  resetFile();
 });
 file.addEventListener('change',()=>{
  review.disabled=!file.files.length || !group.value;
  status.textContent=group.value?'':'เลือกประเภทข้อมูลด้านบนก่อน';
 });
 document.getElementById('launch-cancel').addEventListener('click',()=>dialog.close());
 review.addEventListener('click',async()=>{
  const selected=file.files[0];
  const kind=group.value;
  if(!selected || !kind)return;
  review.disabled=true;
  status.textContent='กำลังตรวจสอบไฟล์สำรอง…';
  try {
   const hash=await crypto.subtle.digest('SHA-256',await selected.arrayBuffer());
   form.reset();
   form.elements.digest.value=Array.from(new Uint8Array(hash),n=>n.toString(16).padStart(2,'0')).join('');
   form.elements.group.value=kind;
   const data=new FormData(form);
   data.set('launch_action','verify');
   const response=await fetch(location.href,{method:'POST',body:data,cache:'no-store'});
   const result=await response.json();
   if(file.files[0]!==selected || group.value!==kind)return;
   if(!response.ok || !result.rows){
    status.textContent=result.error || 'กรุณาสำรองข้อมูลใหม่แล้วตรวจสอบอีกครั้ง';
    return;
   }
   const unit=kind==='screening'?' รอบ':' รายการ';
   const details=[result.label+' '+result.count.toLocaleString('th-TH')+unit];
   const labels={anemia_draft_activity:'เหตุการณ์',anemia_request_history:'ประวัติคำขอ',anemia_request_confirmation:'ผลตรวจ',anemia_line_delivery:'รายการแจ้งเตือน'};
   for(const [key,label] of Object.entries(labels)){
    if(result.rows[key])details.push(label+' '+result.rows[key].toLocaleString('th-TH'));
   }
   document.getElementById('launch-selection').textContent=details.join(' · ');
   status.textContent='ตรวจสอบไฟล์สำรองแล้ว';
   dialog.showModal();
  } catch {
   status.textContent='ตรวจสอบไฟล์ไม่ได้ กรุณาเปิดหน้านี้ใหม่และลองอีกครั้ง';
  } finally {
   review.disabled=!file.files.length || !group.value;
  }
 });
})();
