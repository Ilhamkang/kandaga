(function(){
'use strict';
const root=document.getElementById('updateCenter');if(!root)return;
const api=root.dataset.api, csrf=window.KANDAGA_CSRF||'', recovery=root.dataset.recovery;
let busy=false, pumping=false,current=null,remote=null,autoResumeJob=null;
const el=id=>document.getElementById(id);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const labels={preview:'Menunggu pemasangan',backup_code:'Mencadangkan kode',backup_db:'Mencadangkan database',install:'Memasang kode',migrate:'Memperbarui database',verify:'Memeriksa hasil',completed:'Selesai',failed_safe:'Gagal sebelum perubahan',needs_recovery:'Memerlukan pemulihan',rollback_code:'Memulihkan kode',restore_db:'Memulihkan database',rolled_back:'Kode dipulihkan',restored:'Kode dan database dipulihkan'};
const dateText=s=>{const d=new Date(s);return Number.isNaN(d.getTime())?s:d.toLocaleString('id-ID');};
const active=s=>['backup_code','backup_db','install','migrate','verify','rollback_code','restore_db'].includes(s);
function notice(text,type='info'){el('updateNotice').innerHTML='<div class="alert alert-'+type+'">'+esc(text)+'</div>';}
function scheduleAutoResume(summary){
 const running=summary.jobs.filter(j=>active(j.state));
 if(!summary.maintenance||running.length!==1||autoResumeJob===running[0].id||pumping)return;
 autoResumeJob=running[0].id;
 notice('Pekerjaan pembaruan aktif ditemukan. Melanjutkan dari tahap terakhir…','warning');
 setTimeout(()=>pump(autoResumeJob).catch(e=>notice(e.message||'Pembaruan belum dapat dilanjutkan.','danger')),350);
}
async function request(action,data={},file){const body=file||new FormData();body.set('action',action);body.set('csrf_token',csrf);Object.entries(data).forEach(([k,v])=>body.set(k,String(v)));const response=await fetch(api,{method:'POST',headers:{'X-CSRF-Token':csrf},credentials:'same-origin',cache:'no-store',body});let result;try{result=await response.json();}catch{throw Error('Respons server tidak terbaca. Muat ulang pusat pembaruan untuk melihat status terakhir.');}if(!response.ok||!result.success)throw Error(result.message||'Permintaan gagal.');return result.data;}
async function action(fn){if(busy)return;busy=true;root.setAttribute('aria-busy','true');try{await fn();}catch(e){notice(e.message,'danger');}finally{busy=false;root.removeAttribute('aria-busy');}}
function button(label,act,id,style='light border'){return '<button class="btn btn-'+style+' btn-sm" data-job="'+esc(id)+'" data-action="'+act+'">'+label+'</button>';}
async function load(){const s=await request('summary');el('updateVersion').textContent=s.version;el('updateDatabase').textContent=s.database||'';el('updateSetup').hidden=s.ready;el('uploadLimit').textContent='Upload bertahap 512 KB; batas paket '+s.limit_mb+' MB. Batas PHP saat ini: '+s.upload_max+' / POST '+s.post_max+'.';el('migrationList').innerHTML=s.migrations.map(m=>'<span class="badge bg-'+(m.state==='applied'?'success':m.state==='verify_existing'?'info':'warning')+' me-2 mb-2">'+esc(m.id)+' · '+esc({applied:'Siap',verify_existing:'Struktur tersedia',pending:'Perlu migrasi'}[m.state])+'</span>').join('');
 const diagnostics=el('updateDiagnostics');if(diagnostics){const notes=[];if(s.maintenance_stale){const age=s.maintenance_age_seconds?Math.round(s.maintenance_age_seconds/60):'cukup lama';notes.push('Maintenance aktif selama '+age+' menit. Periksa pekerjaan tertunda dan gunakan Lanjutkan atau Pemulihan.');}if(s.maintenance_idle){const idle=s.maintenance_idle_seconds?Math.round(s.maintenance_idle_seconds/60):'beberapa';notes.push('Tidak ada heartbeat Update Center selama '+idle+' menit. Buka kembali halaman ini untuk mencoba melanjutkan; tidak ada job atau unggahan yang dihapus otomatis.');}if(s.stale_incoming_uploads>0)notes.push(s.stale_incoming_uploads+' unggahan paket tertunda berusia lebih dari satu jam. Unggahan ini belum dihapus otomatis; periksa sebelum pembersihan manual.');diagnostics.innerHTML=notes.length?notes.map(n=>'<div class="alert alert-warning">'+esc(n)+'</div>').join(''):'';}
 el('updateHistory').innerHTML=s.jobs.length?'<div class="table-responsive"><table class="table"><thead><tr><th>Versi / tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>'+s.jobs.map(j=>'<tr><td data-label="Versi / tanggal"><strong>'+esc(j.from)+' → '+esc(j.to)+'</strong><br><small>'+esc(dateText(j.created_at))+' · '+esc(j.actor)+' · '+esc(j.source)+'</small></td><td data-label="Status">'+esc(labels[j.state]||j.state)+'</td><td data-label="Aksi"><div class="update-actions">'+button('<i class="fa-solid fa-eye"></i> Buka','open',j.id)+(j.code_backup_ready||j.backup_ready?button('<i class="fa-solid fa-file-zipper"></i> Kode','backup-code',j.id):'')+(j.backup_ready?button('<i class="fa-solid fa-database"></i> SQL','backup-database',j.id):'')+(['preview','failed_safe','completed','rolled_back','restored'].includes(j.state)?button('<i class="fa-solid fa-trash"></i> Hapus','delete',j.id):'')+'</div></td></tr>').join('')+'</tbody></table></div>':'<p class="text-muted">Belum ada pekerjaan update.</p>';
 if(s.maintenance){notice('Maintenance aktif. Pekerjaan yang tertunda akan dilanjutkan dari tahap terakhir.','warning');scheduleAutoResume(s);}
}
function preview(j){current=j;el('updatePreview').hidden=false;el('updateProgress').hidden=true;
 const conflicts=j.changes.filter(c=>c.local_modified);const counts={add:0,replace:0,delete:0};j.changes.forEach(c=>counts[c.action]++);
 const modes={code:'Kode saja',full:'Kode dan database penuh'};
 const recommended=j.recommended_backup||j.backup_mode;
 const canChoose=j.code_only_allowed && j.database_backup_allowed;
 const backupSelector=`<section class="border rounded p-3 mb-3">
   <h3 class="h6">Cadangan otomatis: ${esc(modes[recommended]||'Periksa ulang paket')}</h3>
   <p class="small mb-2">${esc(j.backup_reason||'Periksa ulang paket untuk memperbarui rekomendasi.')}</p>
   ${canChoose?`<label class="form-label" for="backupMode">Strategi pencadangan</label>
    <select id="backupMode" class="form-select">
      <option value="auto">Otomatis — ${esc(modes[recommended])}</option>
      <option value="full">Selalu cadangkan kode dan database</option>
    </select>`:'<input type="hidden" id="backupMode" value="auto">'}
   <p class="small text-muted mt-2 mb-0" id="backupExplanation"></p>
 </section>`;
 el('updatePreview').innerHTML='<h2 class="h5">Pratinjau '+esc(j.from)+' → '+esc(j.to)+'</h2><p>'+counts.add+' berkas baru · '+counts.replace+' diperbarui · '+counts.delete+' dihapus</p>'+ (j.checksum_source==='legacy_without_checksum'?'<div class="alert alert-warning">Repositori lama belum menyediakan checksum ZIP. Hash isi paket sudah diperiksa; identitas penerbit belum diverifikasi dengan tanda tangan digital.</div>':'')+'<div class="update-scroll mb-3"><table class="table table-sm"><thead><tr><th>Berkas</th><th>Perubahan</th></tr></thead><tbody>'+j.changes.map(c=>'<tr><td class="update-path">'+esc(c.path)+'</td><td>'+esc(c.action)+(c.local_modified?' · <strong class="text-warning">Modifikasi lokal</strong>':'')+'</td></tr>').join('')+'</tbody></table></div><p>Migrasi: '+j.migrations.map(m=>esc(m.id)+' ('+esc({applied:'Siap',verify_existing:'Struktur tersedia',pending:'Perlu migrasi'}[m.state]||m.state)+')').join(', ')+'</p>'+backupSelector+'<p class="small text-muted">Konfigurasi koneksi dan gambar/upload dilindungi. Backup pilihan dibuat sebelum pemasangan. Selama proses, situs berada dalam maintenance.</p>'+(conflicts.length?'<label class="d-block"><input type="checkbox" id="acceptModified"> Saya menyetujui penimpaan '+conflicts.length+' berkas dengan modifikasi lokal di atas.</label>':'')+'<button id="beginUpdate" class="btn btn-primary"><i class="fa-solid fa-play me-2"></i>Jalankan Update</button>';
 const selected=()=>el('backupMode').value==='auto'?recommended:el('backupMode').value;
 function explain(){
  el('backupExplanation').textContent=selected()==='code'
   ?'Tabel tidak disalin dan migrasi tidak dijalankan. Pemulihan hanya mengembalikan kode.'
   :'Kode dan seluruh tabel dicadangkan sebelum pemasangan.';
 }
 el('backupMode').onchange=explain;
 explain();
 el('beginUpdate').onclick=()=>action(async()=>{
  if(conflicts.length&&!el('acceptModified').checked)throw Error('Periksa dan setujui daftar modifikasi lokal dahulu.');
  const choice=el('backupMode').value;
  const result=await Swal.fire({title:'Jalankan pembaruan?',text:`Cadangan: ${modes[selected()]}. Situs akan masuk mode pemeliharaan.`,icon:'question',showCancelButton:true,confirmButtonText:'Jalankan',cancelButtonText:'Batal'});
  if(!result.isConfirmed)return;
  await request('begin',{job:j.id,accept_modified:conflicts.length?1:0,backup_mode:choice});
  await pump(j.id);
 });
 if(j.source!=='database'){
  const status=document.createElement('div');
  status.className='alert '+(j.verified_signer?'alert-success':'alert-warning');
  status.textContent=j.verified_signer?'Tanda tangan penerbit terverifikasi · Ed25519 · ID kunci '+j.verified_signer.slice(0,16):'Tanda tangan belum diverifikasi. Periksa ulang paket.';
  el('updatePreview').prepend(status);
  el('beginUpdate').disabled=!j.verified_signer;
 }
 if(!j.backup_options?.length){
  el('beginUpdate').disabled=true;
  el('backupExplanation').textContent='Pilihan cadangan tidak tersedia. Periksa kembali paket pembaruan.';
 }
 el('updatePreview').scrollIntoView({behavior:'smooth',block:'start'});
}
function progress(j){current=j;el('updatePreview').hidden=true;el('updateProgress').hidden=false;const pct={backup_code:10,backup_db:25,install:50,migrate:75,verify:95,completed:100,rolled_back:100,restored:100}[j.state]||0;
 const codeReady=!!j.code_backup_ready||!!j.backup_ready;const modeNote=j.backup_mode==='code'?'Backup kode saja':'Backup kode + database penuh';
 el('updateProgress').innerHTML='<h2 class="h5">'+esc(labels[j.state]||j.state)+'</h2><p>'+esc(j.from)+' → '+esc(j.to)+' · '+esc(modeNote)+'</p><div class="update-progress-track mb-3"><span style="width:'+pct+'%"></span></div>'+(j.error?'<div class="alert alert-warning">'+esc(j.error)+'</div>':'')+'<pre>'+j.log.map(l=>esc(l.at+' ['+(l.by||'admin')+'] — '+l.message)).join('\n')+'</pre><div class="update-actions">'+(active(j.state)?button('<i class="fa-solid fa-play"></i> Lanjutkan','continue',j.id,'primary'):'')+(j.state==='needs_recovery'?button('<i class="fa-solid fa-rotate-right"></i> Coba lanjutkan','retry',j.id,'primary'):'')+(['completed','needs_recovery'].includes(j.state)&&codeReady?button('<i class="fa-solid fa-clock-rotate-left"></i> Pulihkan kode','rollback',j.id):'')+(['completed','needs_recovery','rolled_back'].includes(j.state)&&j.backup_ready?button('<i class="fa-solid fa-database"></i> Pulihkan kode & database','restore',j.id,'outline-danger'):'')+'</div>'+(pumping?'<p class="small text-muted mt-2">Proses berjalan bertahap di server. Browser hanya memantau; jika tertutup, buka kembali halaman ini untuk melanjutkan.</p>':'');
}
async function pump(id){if(pumping)return;pumping=true;try{let j=await request('job',{job:id});progress(j);while(active(j.state)){j=await request('tick',{job:id});progress(j);await new Promise(r=>setTimeout(r,250));}if(j.state==='completed')notice('Pembaruan selesai. Muat ulang halaman untuk memakai versi terbaru.','success');else if(j.state==='needs_recovery')notice('Proses terhenti. Maintenance tetap aktif; periksa rincian dan pilih tindakan pemulihan.','warning');await load();}finally{pumping=false;if(current)progress(current);}}
async function downloadBackup(id,kind){const body=new FormData();body.set('action','backup');body.set('job',id);body.set('kind',kind);body.set('csrf_token',csrf);const res=await fetch(api,{method:'POST',headers:{'X-CSRF-Token':csrf},body});if(!res.ok){const e=await res.json();throw Error(e.message||'Unduhan backup gagal.');}const blob=await res.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='kandaga-backup-'+id+'-'+(kind==='code'?'code.zip':'database.sql');a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
root.addEventListener('click',e=>{const b=e.target.closest('[data-action]');if(!b)return;action(async()=>{const id=b.dataset.job;switch(b.dataset.action){case 'open':{const j=await request('job',{job:id});j.state==='preview'?preview(j):progress(j);break;}case 'continue':await pump(id);break;case 'retry':await request('retry',{job:id});await pump(id);break;case 'backup-code':await downloadBackup(id,'code');break;case 'backup-database':await downloadBackup(id,'database');break;case 'delete':{const answer=await Swal.fire({title:'Hapus pekerjaan dan backup?',text:'Cadangan pekerjaan ini tidak dapat dipakai lagi setelah dihapus.',icon:'warning',showCancelButton:true,confirmButtonText:'Hapus',cancelButtonText:'Batal'});if(answer.isConfirmed){await request('delete',{job:id,confirmation:'HAPUS BACKUP'});await load();}break;}case 'rollback':case 'restore':{const database=b.dataset.action==='restore';const answer=await Swal.fire({title:database?'Pulihkan seluruh database?':'Pulihkan kode?',text:database?'Data baru sejak backup akan hilang. Ketik PULIHKAN DATABASE untuk melanjutkan.':'Kode akan dikembalikan; migrasi tambahan yang kompatibel tetap tersimpan.',input:database?'text':undefined,icon:'warning',showCancelButton:true,confirmButtonText:'Pulihkan',cancelButtonText:'Batal'});if(!answer.isConfirmed)return;await request('rollback',{job:id,database:database?1:0,confirmation:database?answer.value:''});window.location.href=recovery+'?job='+encodeURIComponent(id);break;}}});});
el('refreshUpdates').onclick=()=>action(load);el('setupUpdates').onclick=()=>action(async()=>{await request('setup');notice('Pusat pembaruan siap.','success');await load();});
el('schemaUpdate').onclick=()=>action(async()=>{
 const result=await request('schema');
 if(result.up_to_date){
  el('updatePreview').hidden=true;
  notice('Seluruh migrasi sudah sesuai. Tidak perlu pencadangan atau sinkronisasi.','success');
  await load();
 }else preview(result);
});
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible'&&!busy)action(load);});
el('checkRemote').onclick=()=>action(async()=>{remote=await request('remote');el('remoteResult').innerHTML='<strong>Versi repositori: '+esc(remote.version)+'</strong><p>'+esc(remote.description)+'</p>'+(remote.newer?'<button id="downloadPackage" class="btn btn-primary"><i class="fa-solid fa-download me-2"></i>Unduh & Periksa</button>':'<p class="text-success">Tidak ada versi lebih baru di repositori.</p>');if(remote.newer)el('downloadPackage').onclick=()=>action(async()=>preview(await request('download',{expected_version:remote.version})));});
el('packageUpload').onsubmit=e=>{e.preventDefault();action(async()=>{const file=el('packageFile').files[0];if(!file||!file.name.toLowerCase().endsWith('.zip'))throw Error('Pilih paket ZIP.');
 const upload=await request('upload_begin',{size:file.size});let offset=0;
 while(offset<file.size){const fd=new FormData();fd.set('chunk',file.slice(offset,offset+524288),'chunk.bin');let result;for(let attempt=0;attempt<3;attempt++){try{result=await request('upload_chunk',{upload:upload.upload,offset},fd);break;}catch(err){if(attempt===2)throw err;}}if(result.offset<=offset)throw Error('Upload tidak bergerak. Ulangi unggahan.');offset=result.offset;notice('Mengunggah paket: '+Math.round(offset/file.size*100)+'%');}
 notice('Upload selesai. Memeriksa isi paket…');preview(await request('upload_finish',{upload:upload.upload}));notice('Paket sudah diperiksa. Tinjau perubahan sebelum menjalankan update.');});};
action(load);
})();
