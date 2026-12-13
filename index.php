<?php
require_once __DIR__ . '/auth.php';
startAppSession();
requireAuthRedirect();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ALF Coach · Program Hypertrophy 4 Hari</title>
<link rel="stylesheet" href="style.css?v=<?= @filemtime(__DIR__ . '/style.css') ?: time() ?>">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
</head>
<body>
<header>
  <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:0">
    <div class="row" style="margin-bottom:0;align-items:center;gap:12px">
      <div class="logowrap" style="margin-bottom:0"><img src="logo.png" alt="ALF Coach"></div>
      <div>
        <h1>Program Hypertrophy / Lean Bulk</h1>
        <p>4 hari per minggu · 55 minggu (14 Des 2026 – akhir Des 2027) · Prioritas upper body</p>
      </div>
    </div>
    <div class="row" style="margin-bottom:0;gap:6px">
      <button class="b g s" id="themeBtn" title="Ganti tema terang/gelap">🌙</button>
      <a class="b g s" href="logout.php" style="text-decoration:none" title="Keluar">Keluar</a>
    </div>
  </div>
  <div class="users" id="uBox"></div>
</header>
<div id="saveWarn"></div>
<nav id="tabs">
  <button data-t="log"><span class="navicon">📝</span><span class="navlabel">Log</span></button>
  <button data-t="program"><span class="navicon">📋</span><span class="navlabel">Program</span></button>
  <button data-t="kalender" class="on"><span class="navicon">📅</span><span class="navlabel">Kalender</span></button>
  <button data-t="dashboard"><span class="navicon">📊</span><span class="navlabel">Dashboard</span></button>
  <button data-t="rekap"><span class="navicon">📈</span><span class="navlabel">Rekap</span></button>
  <button data-t="panduan"><span class="navicon">ℹ️</span><span class="navlabel">Panduan</span></button>
</nav>
<main>
  <section id="log">
    <div class="row">
      <select id="wSel"></select>
      <select id="dSel"><option value="Senin">Senin</option><option value="Selasa">Selasa</option><option value="Kamis">Kamis</option><option value="Sabtu">Sabtu</option></select>
      <button class="b g" id="nowBtn">Minggu ini</button>
    </div>
    <div id="logBox"></div>
    <div class="row">
      <button class="b" id="csvBtn">Export CSV</button>
    </div>
  </section>
  <section id="program">
    <div class="row"><select id="bSel">
      <option value="1">Blok 1 – Base (mg 1–12)</option>
      <option value="13">Blok 2 – Variasi (mg 13–24)</option>
      <option value="25">Blok 3 – Intensifikasi (mg 25–36)</option>
      <option value="37">Blok 4 – Volume puncak (mg 37–48)</option>
      <option value="49">Mini-blok 5 – Konsolidasi (mg 49–55)</option>
    </select></div>
    <div id="progBox"></div>
  </section>
  <section id="kalender" class="on">
   <div class="info" id="calInfo"></div>
   <div class="row" style="justify-content:space-between;align-items:center">
    <div class="row" style="margin-bottom:0">
     <button class="b g s" id="calModeList">Daftar</button>
     <button class="b g s" id="calModeGrid">Grid</button>
    </div>
    <div class="row" id="calGridNav" style="margin-bottom:0;display:none">
     <button class="b g s" id="calPrevM">‹</button>
     <b id="calMLabel" style="min-width:140px;text-align:center"></b>
     <button class="b g s" id="calNextM">›</button>
    </div>
   </div>
   <div class="scroll" id="calListWrap"><table id="calTbl"></table></div>
   <div id="calGridWrap" style="display:none"></div>
  </section>
  <section id="dashboard"><div class="info" id="dbInfo"></div><div id="rkChart"></div><div id="rkEx"></div></section>
  <section id="rekap"><div class="info" id="rkInfo"></div><div class="scroll"><table id="rkTbl"></table></div></section>
  <section id="panduan"><div id="pdBox"></div></section>
</main>

<script>
const START = new Date(2026, 11, 14);
const DAYS = ['Senin','Selasa','Kamis','Sabtu'];
const OFF = {Senin:0, Selasa:1, Kamis:3, Sabtu:5};
const TOTAL = 55;
const MAX_EXTRA = 2;
const NO_HEAVY = ['Goblet Squat','DB Reverse Lunge'];
const USERS = {fajar:'Fajar Sodiq', khusnul:'Khusnul Fatimah'};
const PLATES = [1.25, 1.5, 2, 2.75, 3.5, 5];

// [nama, otot, sets, reps, rir, catatan, compound]
const P = {
 Senin:{t:'Day 1 – Barbell (±45–50 menit)', x:[
  ['Barbell Row','Back / Upper back',3,'8–12','1–2','Kontrol torso; hentikan set bila posisi rusak.',1],
  ['Barbell Romanian Deadlift','Hamstrings / Glutes',3,'8–10','2–3','Punggung netral; jangan dikejar mendekati failure.',1],
  ['Barbell Curl','Biceps',3,'8–12','0–2','Siku diam di samping badan.',0],
  ['Lying Triceps Extension','Triceps',3,'10–12','0–2','EZ bar bila ada; siku nyeri → close-grip floor press.',0]]},
 Selasa:{t:'Day 2 – Dumbbell (±55–60 menit)', x:[
  ['Flat DB Bench Press','Middle chest',4,'8–12','1–2','Bench datar.',1],
  ['Incline DB Press','Upper chest',3,'8–12','1–2','Sudut bench ±30–45°.',1],
  ['Bulgarian Split Squat','Quads / Glutes',3,'8–12/leg','1–2','Istirahat 2 menit.',1],
  ['DB Shoulder Press','Front delts',2,'8–12','1–2','Duduk/berdiri sesuai stabilitas.',1],
  ['DB Lateral Raise','Side delts',3,'12–20','0–2','Istirahat 60 detik; tanpa ayunan.',0]]},
 Kamis:{t:'Day 3 – Cable + Pull-up (±55–60 menit)', x:[
  ['Pull-up / Chin-up','Lats / Biceps',3,'6–12','1–2','Pasang D-handle saat istirahat set terakhir.',1],
  ['Single-arm Lat Pulldown','Lats',3,'10–15/arm','1–2','D-handle. Tarik siku ke arah pinggul.',0],
  ['Single-arm High Cable Row','Mid back',2,'10–15/arm','1–2','D-handle. Posisi tubuh stabil.',0],
  ['High-to-Low Cable Fly','Lower chest',2,'12–15/arm','0–2','D-handle. Tarik ke arah pinggul berlawanan.',0],
  ['High Cable Curl','Biceps',2,'10–15','0–2','D-handle. Lengan setinggi bahu.',0],
  ['Cable Triceps Pushdown','Triceps',2,'10–15','0–2','Rope. Superset dengan overhead extension.',0],
  ['Overhead Cable Triceps Extension','Triceps long head',2,'10–15','0–2','Rope. Cukup balik badan.',0],
  ['Face Pull','Rear delts / Upper back',3,'12–15','0–2','Rope. Waktu mepet → 2 set.',0],
  ['Cable Crunch','Abs',2,'12–20','0–2','Rope. Waktu mepet → 1 set.',0]]},
 Sabtu:{t:'Day 4 – Kombinasi (±95–100 menit)', x:[
  ['Incline DB Press','Upper chest',3,'8–12','1–2','Upper body dikerjakan lebih dulu.',1],
  ['Chest-supported DB Row','Mid back',3,'8–12','1–2','Dada bersandar di bench incline.',1],
  ['DB Lateral Raise','Side delts',4,'12–20','0–2','Tanpa ayunan.',0],
  ['Lean-away DB Lateral Raise','Side delts',2,'12–15/side','0–2','Pegangan stabil.',0],
  ['DB Reverse Fly','Rear delts',3,'12–20','0–2','Gerak terkontrol.',0],
  ['DB Shrug','Upper traps',2,'10–15','0–2','Jeda singkat di atas.',0],
  ['Incline DB Curl','Biceps long head',2,'10–12','0–2','Lengan menggantung di belakang badan.',0],
  ['Hammer Curl','Brachialis',2,'10–15','0–2','',0],
  ['Goblet Squat','Quads',3,'10–15','1–2','ROM aman.',1],
  ['Single-leg DB RDL','Hamstrings / Glutes',2,'10–12/leg','2','Fokus keseimbangan.',0],
  ['Sliding Leg Curl / Nordic','Hamstrings',2,'8–12','1–2','Handuk di lantai licin.',0],
  ['Standing DB Calf Raise','Gastrocnemius',2,'12–20','0–2','Jeda di bawah dan atas.',0],
  ['Seated DB Calf Raise','Soleus',1,'12–20','0–2','DB di atas lutut.',0],
  ['High-to-Low Cable Woodchop','Obliques',2,'12/side','1–2','Rotasi dari torso.',0],
  ['Plank','Core',2,'30–60 sec','2–3','Hentikan sebelum pinggang turun.',0]]}
};

const SUB = {
 'Barbell Row':{n:'Underhand Barbell Row'},
 'Flat DB Bench Press':{n:'Neutral-grip DB Bench Press'},
 'Incline DB Press':{n:'Low Incline DB Press (±30°)'},
 'Pull-up / Chin-up':{n:'Chin-up (ditukar dari Pull-up)'},
 'Goblet Squat':{n:'DB Reverse Lunge',r:'8–12/leg'}
};

const PREFIX = ['hl|','hr|','hx|','hm|'];

/* Toast kecil untuk konfirmasi non-intrusif (upload sukses, sinkron pulih, dll) */
function toast(msg){
 let wrap=document.getElementById('toastwrap');
 if(!wrap){wrap=document.createElement('div');wrap.id='toastwrap';document.body.appendChild(wrap)}
 const t=document.createElement('div');
 t.className='toast';t.textContent=msg;
 wrap.appendChild(t);
 setTimeout(()=>t.remove(),2500);
}

/* Storage: cache di memori, disinkronkan ke server (MySQL via api.php) */
let CACHE = {};
function setSaveWarn(bad){
 const el=document.getElementById('saveWarn');
 if(!el)return;
 el.innerHTML=bad?'<div class="saveerr">⚠ Gagal menyimpan ke server, akan dicoba lagi otomatis. Aman untuk refresh — perubahan tersimpan sementara di perangkat ini sampai berhasil tersinkron.</div>':'';
}

/* Antrian retry: perubahan yang gagal tersimpan ke server disimpan sementara
   di localStorage (device ini saja) dan dikirim ulang otomatis sampai berhasil,
   supaya refresh/koneksi putus saat input tidak membuat data hilang. */
const PENDING_KEY='hm_pending_v1';
function loadPending(){try{return JSON.parse(localStorage.getItem(PENDING_KEY))||{}}catch(e){return {}}}
function savePending(){try{localStorage.setItem(PENDING_KEY,JSON.stringify(PENDING))}catch(e){}}
let PENDING=loadPending();
let retryTimer=null;
function queuePending(k,v){PENDING[k]=v;savePending();scheduleRetry()}
function scheduleRetry(){if(retryTimer)return;retryTimer=setTimeout(flushPending,4000)}
async function flushPending(){
 retryTimer=null;
 const keys=Object.keys(PENDING);
 if(!keys.length){setSaveWarn(false);return}
 try{
  const items={};keys.forEach(k=>items[k]=PENDING[k]);
  const res=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'bulk',items})});
  if(!res.ok)throw new Error('http '+res.status);
  keys.forEach(k=>delete PENDING[k]);
  savePending();
  setSaveWarn(false);
  toast('✓ Tersinkron kembali');
 }catch(e){
  console.error('Retry simpan masih gagal:',e);
  setSaveWarn(true);
  scheduleRetry();
 }
}
window.addEventListener('online',flushPending);

function apiCall(body){
 return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)})
  .then(r=>{if(!r.ok)throw new Error('http '+r.status);setSaveWarn(false);return r})
  .catch(err=>{
   console.error('Gagal menyimpan ke server, dimasukkan ke antrian retry:',err);
   if(body.action==='set')queuePending(body.k,body.v);
   else if(body.action==='bulk')Object.keys(body.items).forEach(k=>queuePending(k,body.items[k]));
   setSaveWarn(true);
  });
}
const S = {
 get(k){return Object.prototype.hasOwnProperty.call(CACHE,k)?CACHE[k]:null},
 set(k,v){
  if(v===''||v===null||v===undefined){this.del(k);return}
  v=String(v);
  if(CACHE[k]===v)return;
  CACHE[k]=v;apiCall({action:'set',k,v});
 },
 del(k){
  if(!(k in CACHE))return;
  delete CACHE[k];apiCall({action:'set',k,v:''});
 },
 all(){const o={};Object.keys(CACHE).forEach(k=>{if(PREFIX.some(p=>k.startsWith(p)))o[k]=CACHE[k]});return o}
};

/* Key lama (tanpa pengguna) → milik Fajar */
function upgradeKey(k){
 const p=k.split('|');
 if(['hl','hr','hx'].includes(p[0])&&/^\d+$/.test(p[1]))return p[0]+'|fajar|'+p.slice(1).join('|');
 return k;
}
function migrate(){
 if(S.get('hm|v2'))return;
 const o=S.all();
 Object.keys(o).forEach(k=>{const nk=upgradeKey(k);if(nk!==k){S.set(nk,o[k]);S.del(k)}});
 S.set('hm|v2','1');
}

let U = 'fajar';

function addDays(d,n){const x=new Date(d);x.setDate(x.getDate()+n);return x}
function wDate(w,day){return addDays(START,(w-1)*7+OFF[day])}
function fmt(d){return d.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'})}
function fmtS(d){return d.toLocaleDateString('id-ID',{day:'numeric',month:'short'})}
function fmtKg(n){return Number(n).toLocaleString('id-ID',{maximumFractionDigits:2})}
function blokNo(w){return w<=12?1:w<=24?2:w<=36?3:w<=48?4:5}
function blokName(w){return ['','Blok 1 – Base','Blok 2 – Variasi','Blok 3 – Intensifikasi','Blok 4 – Volume puncak','Mini-blok 5 – Konsolidasi'][blokNo(w)]}
function isDeload(w){return [12,24,36,48,54].includes(w)}
function fase(w){
 if(isDeload(w))return 'Deload';
 if(w===55)return 'Istirahat aktif';
 if(w===53)return 'Evaluasi';
 if(w<=3)return 'Baseline & teknik';
 if([13,25,37].includes(w))return 'Adaptasi';
 return 'Progresi';
}
function today0(){const t=new Date();t.setHours(0,0,0,0);return t}
function weekOf(d){
 const w=Math.floor(Math.round((d-START)/864e5)/7)+1;
 return Math.min(Math.max(w,1),TOTAL);
}
function curWeek(){return weekOf(today0())}
function targetDate(){const t=today0();return t.getDay()===0?addDays(t,1):t}

function canExtra(w){return blokNo(w)===4&&!isDeload(w)}
function xKey(w,d,n){return `hx|${U}|${w}|${d}|${n}`}
function extraOf(w,d,n){return canExtra(w)?(+S.get(xKey(w,d,n))||0):0}

function getDay(w,day){
 let it=P[day].x.map(a=>({n:a[0],o:a[1],s:a[2],r:a[3],rir:a[4],c:a[5],cp:a[6]}));
 const b=blokNo(w);
 if(b===2){
  const out=[];
  it.forEach(i=>{
   if(i.n==='Barbell Curl'){out.push({...i,n:'Reverse-grip Barbell Curl',o:'Brachialis / Forearm',s:2});out.push({...i,s:2})}
   else{if(SUB[i.n])Object.assign(i,SUB[i.n]);out.push(i)}
  });
  it=out;
 }
 if(b===3)it.forEach(i=>{if(i.cp&&!NO_HEAVY.includes(i.n))i.r=i.r.includes('/leg')?'6–10/leg':'6–10'});
 if(isDeload(w))it.forEach(i=>{i.s=Math.ceil(i.s/2);i.rir='3–5'});
 it.forEach(i=>{i.x=extraOf(w,day,i.n);i.s+=i.x});
 return it;
}
function key(w,d,n,s,f){return `hl|${U}|${w}|${d}|${n}|${s}|${f}`}
function dayDone(w,d){
 if(w===55)return false;
 return getDay(w,d).some(i=>{for(let s=1;s<=i.s;s++)if(S.get(key(w,d,i.n,s,'done'))==='1')return true;return false});
}
function esc(t){return String(t).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]))}

/* Grafik tren (SVG inline, tanpa library eksternal) */
function lineChartSVG(points,color){
 if(points.length<2)return '<p class="meta">Belum cukup data untuk grafik (minimal 2 minggu terisi).</p>';
 const W=640,H=120,pad=24;
 const vals=points.map(p=>p.v);
 const minV=Math.min(...vals),maxV=Math.max(...vals),rangeV=(maxV-minV)||1;
 const minW=points[0].w,maxW=points[points.length-1].w,rangeW=(maxW-minW)||1;
 const x=w=>pad+((w-minW)/rangeW)*(W-2*pad);
 const y=v=>H-pad-((v-minV)/rangeV)*(H-2*pad);
 const coords=points.map(p=>`${x(p.w).toFixed(1)},${y(p.v).toFixed(1)}`).join(' ');
 const dots=points.map(p=>`<circle cx="${x(p.w).toFixed(1)}" cy="${y(p.v).toFixed(1)}" r="2.5" fill="${color}"/>`).join('');
 return `<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" class="chart">
  <polyline points="${coords}" fill="none" stroke="${color}" stroke-width="2" vector-effect="non-scaling-stroke"/>${dots}
 </svg><div class="chartaxis"><span>Mg ${minW} · ${fmtKg(minV)}</span><span>Mg ${maxW} · ${fmtKg(maxV)}</span></div>`;
}
function sparklineSVG(points){
 if(points.length<2)return '';
 const W=220,H=36,pad=4;
 const vals=points.map(p=>p.v);
 const minV=Math.min(...vals),maxV=Math.max(...vals),rangeV=(maxV-minV)||1;
 const stepX=(W-2*pad)/(points.length-1);
 const coords=points.map((p,idx)=>`${(pad+idx*stepX).toFixed(1)},${(H-pad-((p.v-minV)/rangeV)*(H-2*pad)).toFixed(1)}`).join(' ');
 const up=points[points.length-1].v>=points[0].v;
 const color=up?'var(--ok)':'var(--warn)';
 return `<div class="sparkwrap"><svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" class="spark"><polyline points="${coords}" fill="none" stroke="${color}" stroke-width="2"/></svg><span class="meta">Mg${points[0].w}: ${fmtKg(points[0].v)} kg → Mg${points[points.length-1].w}: ${fmtKg(points[points.length-1].v)} kg</span></div>`;
}
function exerciseTrend(curW,d,n){
 const pts=[];
 for(let w=1;w<=curW;w++){
  const v=parseFloat(S.get(key(w,d,n,1,'kg')));
  if(!isNaN(v))pts.push({w,v});
 }
 return pts;
}
/* Media gerakan (gambar diupload sendiri, link video diisi manual).
   Gambar: file di uploads/exercises/<slug>.<jpg|png|webp|gif>, dicoba berurutan.
   Video: URL disimpan di kv dengan key global (bukan per pengguna, bukan per minggu). */
const EX_IMG_EXT=['jpg','jpeg','png','webp','gif'];
function exSlug(n){return n.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'')}
function exVidKey(n){return `ex|vid|${exSlug(n)}`}
function exImgFallback(img){
 const tries=(+img.dataset.try||0)+1;
 if(tries<EX_IMG_EXT.length){
  img.dataset.try=tries;
  img.src=`uploads/exercises/${img.dataset.slug}.${EX_IMG_EXT[tries]}?v=${img.dataset.v}`;
 }else{
  img.style.display='none';
  const ph=img.parentElement.querySelector('.eximgph');
  if(ph)ph.style.display='flex';
 }
}
function exImgHTML(name){
 const slug=exSlug(name),v=Date.now();
 return `<div class="eximgwrap">
  <img class="eximg" data-slug="${slug}" data-v="${v}" data-try="0" src="uploads/exercises/${slug}.${EX_IMG_EXT[0]}?v=${v}" onerror="exImgFallback(this)" alt="${esc(name)}">
  <div class="eximgph">Belum ada gambar</div>
 </div>`;
}
/* Edit (tab Program): upload gambar + isi link video */
function exMediaEditHTML(name){
 return `<div class="exmedia">
  <div class="eximgwrap-edit">${exImgHTML(name)}
   <label class="b g s exuploadbtn">📷 Upload gambar<input type="file" accept="image/*" class="exupload" data-name="${esc(name)}" hidden></label>
  </div>
  <div class="exvideo">
   <input type="url" placeholder="Tempel link video (YouTube/lainnya)" data-k="${exVidKey(name)}">
   <a class="b g s exvideolink" target="_blank" rel="noopener" style="display:none">▶ Tonton video</a>
  </div>
 </div>`;
}
/* Tampil saja (tab Log): gambar + tombol tonton, tanpa kontrol edit */
function exMediaViewHTML(name){
 const vid=S.get(exVidKey(name))||'';
 return `<div class="exmedia">
  ${exImgHTML(name)}
  ${vid?`<a class="b g s exvideolink" href="${esc(vid)}" target="_blank" rel="noopener">▶ Tonton video</a>`:'<span class="meta">Belum ada link video — isi di tab Program.</span>'}
 </div>`;
}
function recoveryGoodRecently(w){
 for(let w2=w;w2>=Math.max(1,w-1);w2--){
  const r=parseFloat(S.get(`hr|${U}|${w2}|recovery`));
  if(!isNaN(r)&&r<3)return false;
 }
 return true;
}
function updateProgress(checkboxEl){
 const card=checkboxEl.closest('.card');if(!card)return;
 const boxes=card.querySelectorAll('.exbody input[type=checkbox]');
 let done=0;boxes.forEach(b=>{if(b.checked)done++});
 const total=boxes.length, pct=total?Math.round(done/total*100):0;
 const fill=card.querySelector('.progbar>div'), txt=card.querySelector('.progpct');
 if(fill)fill.style.width=pct+'%';
 if(txt)txt.textContent=`${done}/${total} set selesai · ${pct}%`;
}

/* Isi otomatis dari hari yang sama pada minggu sebelumnya (kg/reps/plat saja, bukan "selesai") */
const CARRY_FIELDS = ['kg','reps','pl'];
function carryValue(w,d,n,s,f){
 for(let w2=w-1;w2>=1;w2--){
  const v=S.get(key(w2,d,n,s,'')+f);
  if(v)return v;
 }
 return null;
}
function fillCarryOver(w,d){
 if(w<=1)return;
 const items={};
 getDay(w,d).forEach(i=>{
  for(let s=1;s<=i.s;s++){
   const b=key(w,d,i.n,s,'');
   CARRY_FIELDS.forEach(f=>{
    const ck=b+f;
    if(S.get(ck)===null){
     const prev=carryValue(w,d,i.n,s,f);
     if(prev!==null)items[ck]=prev;
    }
   });
  }
 });
 if(Object.keys(items).length){
  Object.assign(CACHE,items);
  apiCall({action:'bulk',items});
 }
}

/* Plat */
function getPl(b){
 try{const a=JSON.parse(S.get(b+'pl'));if(Array.isArray(a)&&a.length===PLATES.length)return a.map(x=>+x||0)}catch(e){}
 return PLATES.map(()=>0);
}
function plTotal(a){return Math.round(a.reduce((t,c,j)=>t+c*PLATES[j],0)*100)/100}
function plText(a){return a.map((c,j)=>c?`${c}×${fmtKg(PLATES[j])}`:'').filter(Boolean).join(' + ')}
function plSumHTML(b){
 const a=getPl(b), t=plTotal(a);
 if(!t)return '';
 const kg=parseFloat(S.get(b+'kg'));
 const bad=!isNaN(kg)&&Math.abs(kg-t)>0.001;
 return `<span class="${bad?'bad':''}">Plat: ${plText(a)}${bad?` = ${fmtKg(t)} kg ⚠ beda dengan beban`:''}</span>`;
}
function plPanelHTML(b,prevB){
 const a=getPl(b);
 let h='<div class="plates">';
 PLATES.forEach((p,j)=>{
  h+=`<div class="pl"><span>${fmtKg(p)} kg</span><button data-pm="-1" data-j="${j}" data-b="${esc(b)}" ${a[j]<=0?'disabled':''}>−</button><b>${a[j]}</b><button data-pm="1" data-j="${j}" data-b="${esc(b)}">+</button></div>`;
 });
 h+=`<span class="pltot">= ${fmtKg(plTotal(a))} kg</span></div><div class="row" style="margin:8px 0 0">`;
 if(prevB)h+=`<button class="b g s" data-pc="${esc(b)}" data-prev="${esc(prevB)}">Salin set sebelumnya</button>`;
 h+=`<button class="b g s" data-pr0="${esc(b)}">Reset</button></div>`;
 return h;
}
function setPl(b,a,box,prevB){
 const t=plTotal(a);
 S.set(b+'pl',t?JSON.stringify(a):'');
 const kgVal=t?String(t):'';
 S.set(b+'kg',kgVal);
 const kgIn=box.querySelector(`input[data-k="${CSS.escape(b+'kg')}"]`);
 if(kgIn)kgIn.value=kgVal;
 const panel=box.querySelector(`[data-panel="${CSS.escape(b)}"]`);
 if(panel)panel.innerHTML=plPanelHTML(b,prevB);
 const sum=box.querySelector(`[data-sum="${CSS.escape(b)}"]`);
 if(sum)sum.innerHTML=plSumHTML(b);
}

/* Pengguna */
function renderUsers(){
 document.getElementById('uBox').innerHTML=Object.entries(USERS).map(([id,n])=>`<button data-u="${id}" class="${id===U?'on':''}">${esc(n)}</button>`).join('');
 document.querySelectorAll('#uBox button').forEach(b=>b.onclick=()=>{
  U=b.dataset.u;S.set('hm|user',U);renderUsers();
  const t=document.querySelector('#tabs button.on').dataset.t;
  renderLog();if(t==='kalender')renderCal();if(t==='rekap')renderRekap();if(t==='dashboard')renderDashboard();
 });
}

/* Tabs */
document.querySelectorAll('#tabs button').forEach(b=>b.onclick=()=>showTab(b.dataset.t));
function showTab(t){
 document.querySelectorAll('#tabs button').forEach(x=>x.classList.toggle('on',x.dataset.t===t));
 document.querySelectorAll('section').forEach(x=>x.classList.toggle('on',x.id===t));
 if(t==='rekap')renderRekap();
 if(t==='dashboard')renderDashboard();
 if(t==='kalender')renderCal();
 if(t==='log')renderLog();
 window.scrollTo(0,0);
}

/* Log */
const wSel=document.getElementById('wSel'), dSel=document.getElementById('dSel');
for(let w=1;w<=TOTAL;w++){const o=document.createElement('option');o.value=w;o.textContent=`Minggu ${w} · ${fmtS(wDate(w,'Senin'))}`;wSel.appendChild(o)}
function autoDay(d){
 const t=d.getDay();
 return t<=1?'Senin':t===2?'Selasa':t<=4?'Kamis':'Sabtu';
}
function goNow(){const d=targetDate();wSel.value=weekOf(d);dSel.value=autoDay(d);renderLog()}
document.getElementById('nowBtn').onclick=goNow;
wSel.onchange=renderLog;dSel.onchange=renderLog;

function renderLog(){
 const w=+wSel.value,d=dSel.value,box=document.getElementById('logBox');
 const bcls=isDeload(w)?'deloadcell':`blok${blokNo(w)}`;
 let h=`<div class="info ${bcls}">👤 <b>${esc(USERS[U])}</b><br><b>${d}, ${fmt(wDate(w,d))}</b><br>${blokName(w)} · <span class="badge ${isDeload(w)?'deload':''}">${fase(w)}</span><br>${esc(P[d].t)}`;
 if(isDeload(w))h+=`<br><span class="note">Deload: set dikurangi ±35–50% (dibulatkan ke atas), RIR 3–5, fokus teknik.</span>`;
 if(blokNo(w)===3)h+=`<br><span class="note">Blok 3: compound memakai 6–10 reps dengan beban lebih berat (kecuali goblet squat / lunge).</span>`;
 if(canExtra(w))h+=`<br><span class="note">Blok 4: tambah maks. 1 set pada 2–3 otot upper yang tertinggal bila recovery baik — pakai tombol “+ set”.</span>`;
 if(w===53)h+=`<br><span class="note">Minggu evaluasi: catat beban terbaik di RIR 1–2.</span>`;
 h+='</div>';
 if(w===55){box.innerHTML=h+'<div class="card">Minggu istirahat aktif / libur akhir tahun. Jalan kaki, mobilitas, dan tidur cukup.</div>';return}
 fillCarryOver(w,d);
 getDay(w,d).forEach((i,idx)=>{
  let done=0;for(let s=1;s<=i.s;s++)if(S.get(key(w,d,i.n,s,'done'))==='1')done++;
  const pct=i.s?Math.round(done/i.s*100):0;
  const trend=exerciseTrend(w,d,i.n);
  const stagnant=trend.length>=3&&trend[trend.length-1].v<=trend[trend.length-3].v&&recoveryGoodRecently(w);
  h+=`<div class="card collapsed ${bcls}"><div class="exhead">`;
  h+=`<h3>${idx+1}. ${esc(i.n)}</h3><div class="meta">${esc(i.o)} · ${i.s} × ${esc(i.r)} · RIR ${esc(i.rir)}${i.x?` <span class="extra">(+${i.x} set tambahan)</span>`:''}</div>`;
  if(i.c)h+=`<div class="meta">${esc(i.c)}</div>`;
  if(stagnant)h+=`<div class="note">📈 Stagnan 3 sesi terakhir &amp; recovery baik — pertimbangkan tambah 1 set atau naikkan beban sedikit.</div>`;
  h+=`<div class="progwrap"><div class="progbar"><div style="width:${pct}%"></div></div><span class="progpct">${done}/${i.s} set selesai · ${pct}%</span></div>`;
  h+=`</div><div class="exbody">`;
  h+=exMediaViewHTML(i.n);
  if(trend.length>=2)h+=`<div class="meta">Tren beban set 1:</div>${sparklineSVG(trend)}`;
  h+='<table><tr><th>Set</th><th>Beban (kg)</th><th>Reps</th><th>Selesai</th><th></th></tr>';
  for(let s=1;s<=i.s;s++){
   const b=key(w,d,i.n,s,''), prevB=s>1?key(w,d,i.n,s-1,''):'';
   h+=`<tr><td>${s}</td><td><input type="number" step="0.25" inputmode="decimal" data-k="${esc(b+'kg')}"><div class="plsum" data-sum="${esc(b)}">${plSumHTML(b)}</div></td><td><input type="number" inputmode="numeric" data-k="${esc(b+'reps')}"></td><td><input type="checkbox" data-k="${esc(b+'done')}"></td><td><button class="b g s" data-pt="${esc(b)}">Plat</button></td></tr>`;
   h+=`<tr class="plrow" data-prow="${esc(b)}" hidden><td colspan="5"><div data-panel="${esc(b)}">${plPanelHTML(b,prevB)}</div></td></tr>`;
  }
  h+='</table>';
  if(canExtra(w))h+=`<div class="row" style="margin:8px 0 0"><button class="b g s" data-x="${esc(i.n)}" data-dir="1" ${i.x>=MAX_EXTRA?'disabled':''}>+ set</button><button class="b g s" data-x="${esc(i.n)}" data-dir="-1" ${i.x<=0?'disabled':''}>− set</button></div>`;
  h+='</div></div>';
 });
 box.innerHTML=h;
 box.querySelectorAll('[data-k]').forEach(el=>{
  const v=S.get(el.dataset.k);
  if(el.type==='checkbox'){el.checked=v==='1';el.onchange=()=>{
   S.set(el.dataset.k,el.checked?'1':'');updateProgress(el);
   if(el.checked){el.classList.remove('pop');void el.offsetWidth;el.classList.add('pop')}
  }}
  else{
   if(v!==null)el.value=v;
   el.oninput=()=>{
    S.set(el.dataset.k,el.value);
    if(el.dataset.k.endsWith('|kg')){
     const b=el.dataset.k.slice(0,-2), sum=box.querySelector(`[data-sum="${CSS.escape(b)}"]`);
     if(sum)sum.innerHTML=plSumHTML(b);
    }
   };
  }
 });
 box.onclick=e=>{
  const head=e.target.closest('.exhead');
  if(head){head.closest('.card').classList.toggle('collapsed');return}
  const t=e.target.closest('button');if(!t)return;
  if(t.dataset.x!==undefined){
   const n=t.dataset.x, cur=extraOf(w,d,n), nx=Math.min(Math.max(cur+(+t.dataset.dir),0),MAX_EXTRA);
   S.set(xKey(w,d,n),nx?String(nx):'');renderLog();return;
  }
  if(t.dataset.pt!==undefined){
   const r=box.querySelector(`[data-prow="${CSS.escape(t.dataset.pt)}"]`);
   if(r)r.hidden=!r.hidden;return;
  }
  const prevOf=b=>{const m=b.match(/\|(\d+)\|$/);const s=m?+m[1]:1;return s>1?b.replace(/\|\d+\|$/,`|${s-1}|`):''};
  if(t.dataset.pm!==undefined){
   const b=t.dataset.b, a=getPl(b), j=+t.dataset.j;
   a[j]=Math.max(0,a[j]+(+t.dataset.pm));
   setPl(b,a,box,prevOf(b));return;
  }
  if(t.dataset.pc!==undefined){
   const b=t.dataset.pc, pb=t.dataset.prev, a=getPl(pb);
   if(plTotal(a))setPl(b,a,box,pb);
   else{
    const kg=S.get(pb+'kg')||'';S.set(b+'kg',kg);S.set(b+'pl','');
    const kgIn=box.querySelector(`input[data-k="${CSS.escape(b+'kg')}"]`);if(kgIn)kgIn.value=kg;
    const panel=box.querySelector(`[data-panel="${CSS.escape(b)}"]`);if(panel)panel.innerHTML=plPanelHTML(b,pb);
    const sum=box.querySelector(`[data-sum="${CSS.escape(b)}"]`);if(sum)sum.innerHTML=plSumHTML(b);
   }
   return;
  }
  if(t.dataset.pr0!==undefined){
   const b=t.dataset.pr0;setPl(b,PLATES.map(()=>0),box,prevOf(b));return;
  }
 };
}

/* Program */
const bSel=document.getElementById('bSel');
bSel.onchange=renderProg;
function renderProg(){
 const w=+bSel.value;
 const bk=blokNo(w);
 let h=`<div class="calglegend">
  <span><i class="calgdot blok1"></i>Blok 1</span><span><i class="calgdot blok2"></i>Blok 2</span>
  <span><i class="calgdot blok3"></i>Blok 3</span><span><i class="calgdot blok4"></i>Blok 4</span>
  <span><i class="calgdot blok5"></i>Mini-blok 5</span><span><i class="calgdot deloadcell"></i>Deload (lihat Kalender)</span>
 </div>`;
 if(blokNo(w)===4)h+='<div class="info">Blok 4: +1 set opsional pada 2–3 otot upper yang tertinggal (atur di Log).</div>';
 if(blokNo(w)===5)h+='<div class="info">Mini-blok 5: program standar, evaluasi mg 53, deload mg 54, istirahat aktif mg 55.</div>';
 DAYS.forEach(d=>{
  h+=`<div class="card blok${bk}"><h3>${d} – ${esc(P[d].t)}</h3><div class="scroll"><table><tr><th>#</th><th>Exercise</th><th>Otot</th><th>Set</th><th>Reps</th><th>RIR</th></tr>`;
  getDay(w,d).forEach((i,k)=>{
   h+=`<tr class="exrow" data-exn="${esc(i.n)}" style="cursor:pointer"><td>${k+1}</td><td>🖼️ ${esc(i.n)}${i.c?`<br><span class="meta">${esc(i.c)}</span>`:''}</td><td>${esc(i.o)}</td><td>${i.s-i.x}</td><td>${esc(i.r)}</td><td>${esc(i.rir)}</td></tr>`;
   h+=`<tr class="exmrow" data-exn="${esc(i.n)}" hidden><td colspan="6"></td></tr>`;
  });
  h+='</table></div></div>';
 });
 h+=`<div class="card"><h3>Volume mingguan dasar (direct sets)</h3><table>
 <tr><td>Dada</td><td>12</td><td>Triceps</td><td>7 + press</td></tr>
 <tr><td>Punggung</td><td>14</td><td>Quads</td><td>6</td></tr>
 <tr><td>Side delt</td><td>9</td><td>Hamstring</td><td>7</td></tr>
 <tr><td>Rear delt</td><td>6</td><td>Calves</td><td>3</td></tr>
 <tr><td>Biceps</td><td>9</td><td>Traps</td><td>2</td></tr>
 <tr><td>Core</td><td>6</td><td></td><td></td></tr></table></div>`;
 const box=document.getElementById('progBox');
 box.innerHTML=h;
 box.querySelectorAll('tr.exrow').forEach(r=>r.onclick=()=>{
  const mrow=box.querySelector(`tr.exmrow[data-exn="${CSS.escape(r.dataset.exn)}"]`);
  if(!mrow)return;
  if(mrow.hidden&&!mrow.dataset.loaded){
   mrow.querySelector('td').innerHTML=exMediaEditHTML(r.dataset.exn);
   mrow.dataset.loaded='1';
   bindExMedia(mrow);
  }
  mrow.hidden=!mrow.hidden;
 });
}
/* Wiring upload gambar + input link video (dipakai di editor Program) */
function bindExMedia(scope){
 scope.querySelectorAll('.exvideo').forEach(wrap=>{
  const inp=wrap.querySelector('input[type=url]'), a=wrap.querySelector('.exvideolink');
  const v=S.get(inp.dataset.k);if(v!==null)inp.value=v;
  const sync=()=>{const u=inp.value.trim();a.href=u;a.style.display=u?'':'none'};
  sync();
  inp.oninput=()=>{S.set(inp.dataset.k,inp.value);sync()};
 });
 scope.querySelectorAll('.exupload').forEach(inp=>{
  inp.onchange=async()=>{
   const f=inp.files[0];if(!f)return;
   const wrap=inp.closest('.exmedia'), img=wrap.querySelector('.eximg'), ph=wrap.querySelector('.eximgph');
   const fd=new FormData();fd.append('file',f);fd.append('name',inp.dataset.name);
   try{
    const res=await fetch('upload.php',{method:'POST',body:fd});
    const data=await res.json();
    if(!res.ok||data.error)throw new Error(data.error||'gagal upload');
    img.dataset.try='0';img.style.display='';ph.style.display='none';
    img.src=data.path;
    toast('✓ Gambar tersimpan');
   }catch(e){alert('Upload gagal: '+e.message)}
   inp.value='';
  };
 });
}

/* Kalender */
let CAL_MODE='grid';
try{CAL_MODE=localStorage.getItem('hm|calmode_v2')||'grid'}catch(e){}
const END=addDays(START,(TOTAL-1)*7+5);
let calCursor=new Date(today0().getFullYear(),today0().getMonth(),1);
function setCalMode(m){
 CAL_MODE=m;
 try{localStorage.setItem('hm|calmode_v2',m)}catch(e){}
 document.getElementById('calModeList').classList.toggle('on',m==='list');
 document.getElementById('calModeGrid').classList.toggle('on',m==='grid');
 document.getElementById('calListWrap').style.display=m==='list'?'':'none';
 document.getElementById('calGridWrap').style.display=m==='grid'?'':'none';
 document.getElementById('calGridNav').style.display=m==='grid'?'':'none';
 renderCal();
}
document.getElementById('calModeList').onclick=()=>setCalMode('list');
document.getElementById('calModeGrid').onclick=()=>setCalMode('grid');
document.getElementById('calModeList').classList.toggle('on',CAL_MODE==='list');
document.getElementById('calModeGrid').classList.toggle('on',CAL_MODE==='grid');
document.getElementById('calListWrap').style.display=CAL_MODE==='list'?'':'none';
document.getElementById('calGridWrap').style.display=CAL_MODE==='grid'?'':'none';
document.getElementById('calGridNav').style.display=CAL_MODE==='grid'?'':'none';
document.getElementById('calPrevM').onclick=()=>{calCursor=new Date(calCursor.getFullYear(),calCursor.getMonth()-1,1);renderCalGrid()};
document.getElementById('calNextM').onclick=()=>{calCursor=new Date(calCursor.getFullYear(),calCursor.getMonth()+1,1);renderCalGrid()};
function renderCal(){
 document.getElementById('calInfo').innerHTML=`Kalender latihan <b>${esc(USERS[U])}</b>. Ketuk ${CAL_MODE==='grid'?'tanggal':'baris'} untuk membuka Log minggu tersebut.`;
 if(CAL_MODE==='grid')renderCalGrid();else renderCalList();
}
function renderCalList(){
 const c=curWeek();
 let h='<tr><th>Mg</th><th>Sen</th><th>Sel</th><th>Kam</th><th>Sab</th><th>Blok</th><th>Fase</th></tr>';
 for(let w=1;w<=TOTAL;w++){
  const bcls=isDeload(w)?'deloadcell':`blok${blokNo(w)}`;
  h+=`<tr class="${bcls}${w===c?' cur':''}" data-w="${w}" style="cursor:pointer"><td>${w}</td>${DAYS.map(d=>`<td>${fmtS(wDate(w,d))}${dayDone(w,d)?' <span class="done">✓</span>':''}</td>`).join('')}<td>${blokName(w)}</td><td><span class="badge ${isDeload(w)?'deload':''}">${fase(w)}</span></td></tr>`;
 }
 const t=document.getElementById('calTbl');t.innerHTML=h;
 t.querySelectorAll('tr[data-w]').forEach(r=>r.onclick=()=>{wSel.value=r.dataset.w;showTab('log')});
}
/* Peta tanggal latihan -> {w, d} untuk lookup cepat di grid */
function trainingDayMap(){
 const map={};
 for(let w=1;w<=TOTAL;w++)DAYS.forEach(d=>{map[wDate(w,d).toDateString()]={w,d}});
 return map;
}
/* Persentase set selesai (dicentang) dari total set hari itu */
function dayProgressPct(w,d){
 let done=0,total=0;
 getDay(w,d).forEach(i=>{
  for(let s=1;s<=i.s;s++){
   total++;
   if(S.get(key(w,d,i.n,s,'done'))==='1')done++;
  }
 });
 return total?Math.round(done/total*100):0;
}
/* Volume total hari itu (kg x reps dijumlahkan semua set yang terisi) */
function dayVolume(w,d){
 let vol=0;
 getDay(w,d).forEach(i=>{
  for(let s=1;s<=i.s;s++){
   const kg=parseFloat(S.get(key(w,d,i.n,s,'kg')));
   const reps=parseFloat(S.get(key(w,d,i.n,s,'reps')));
   if(!isNaN(kg)&&!isNaN(reps))vol+=kg*reps;
  }
 });
 return vol;
}
function renderCalGrid(){
 const map=trainingDayMap();
 const y=calCursor.getFullYear(),m=calCursor.getMonth();
 document.getElementById('calMLabel').textContent=calCursor.toLocaleDateString('id-ID',{month:'long',year:'numeric'});
 const first=new Date(y,m,1);
 const startOffset=(first.getDay()+6)%7; // Senin=0
 const daysInMonth=new Date(y,m+1,0).getDate();
 const t0=today0();
 let h='<div class="calgrid"><div class="calghead">Sen</div><div class="calghead">Sel</div><div class="calghead">Rab</div><div class="calghead">Kam</div><div class="calghead">Jum</div><div class="calghead">Sab</div><div class="calghead">Min</div>';
 for(let i=0;i<startOffset;i++)h+='<div class="calgcell empty"></div>';
 for(let day=1;day<=daysInMonth;day++){
  const dt=new Date(y,m,day);
  const info=map[dt.toDateString()];
  const inRange=dt>=START&&dt<=END;
  const isToday=dt.getTime()===t0.getTime();
  let cls='calgcell'+(isToday?' today':'')+(info?' train':'')+(!inRange?' outrange':'');
  let body=`<span class="calgnum">${day}</span>`;
  if(info){
   const dn=dayDone(info.w,info.d);
   cls+=dn?' done':'';
   cls+=isDeload(info.w)?' deloadcell':` blok${blokNo(info.w)}`;
   body+=`<span class="calgtag">Mg${info.w}${dn?' ✓':''}</span>`;
   const pct=dayProgressPct(info.w,info.d);
   if(pct>0)body+=`<div class="calgbar"><div style="width:${pct}%"></div></div><span class="calgpct">${pct}%</span>`;
   const vol=dayVolume(info.w,info.d);
   if(vol>0)body+=`<span class="calgvol">${fmtKg(vol)} kg</span>`;
  }
  h+=`<div class="${cls}" ${info?`data-w="${info.w}" data-d="${info.d}" style="cursor:pointer"`:''}>${body}</div>`;
 }
 h+='</div>';
 h+=`<div class="calglegend">
  <span><i class="calgdot blok1"></i>Blok 1</span><span><i class="calgdot blok2"></i>Blok 2</span>
  <span><i class="calgdot blok3"></i>Blok 3</span><span><i class="calgdot blok4"></i>Blok 4</span>
  <span><i class="calgdot blok5"></i>Mini-blok 5</span><span><i class="calgdot deloadcell"></i>Deload</span>
  <span><i class="calgdot done"></i>Sesi selesai</span>
 </div>`;
 document.getElementById('calGridWrap').innerHTML=h;
 document.getElementById('calGridWrap').querySelectorAll('[data-w]').forEach(c=>c.onclick=()=>{wSel.value=c.dataset.w;dSel.value=c.dataset.d;showTab('log')});
}

/* Rekap */
function renderRekapChart(){
 const bbPts=[],pgPts=[];
 for(let w=1;w<=TOTAL;w++){
  const bb=parseFloat(S.get(`hr|${U}|${w}|bb`));if(!isNaN(bb))bbPts.push({w,v:bb});
  const pg=parseFloat(S.get(`hr|${U}|${w}|pinggang`));if(!isNaN(pg))pgPts.push({w,v:pg});
 }
 document.getElementById('rkChart').innerHTML=
  `<div class="card"><h3>Tren berat badan</h3>${lineChartSVG(bbPts,'var(--acc)')}</div>`+
  `<div class="card"><h3>Tren lingkar pinggang</h3>${lineChartSVG(pgPts,'var(--warn)')}</div>`;
}
/* Progress beban per gerakan: untuk setiap nama exercise yang pernah muncul,
   kumpulkan beban maksimum (di antara semua set) tiap minggu. Exercise yang
   namanya berubah antar blok (lihat SUB/blok 2) dihitung sebagai seri terpisah
   per nama literal, bukan digabung. */
function exerciseSeriesAll(){
 const series={};
 DAYS.forEach(d=>{
  for(let w=1;w<=TOTAL;w++){
   getDay(w,d).forEach(i=>{
    let best=NaN;
    for(let s=1;s<=i.s;s++){
     const v=parseFloat(S.get(key(w,d,i.n,s,'kg')));
     if(!isNaN(v)&&(isNaN(best)||v>best))best=v;
    }
    if(isNaN(best))return;
    if(!series[i.n])series[i.n]={o:i.o,pts:[]};
    series[i.n].pts.push({w,v:best});
   });
  }
 });
 return series;
}
function renderRekapEx(){
 const series=exerciseSeriesAll();
 const names=Object.keys(series).filter(n=>series[n].pts.length>=2).sort((a,b)=>a.localeCompare(b));
 if(!names.length){
  document.getElementById('rkEx').innerHTML='<div class="card"><h3>Progress beban per gerakan</h3><p class="meta">Belum cukup data (minimal 2 minggu terisi per gerakan).</p></div>';
  return;
 }
 let h=`<div class="card"><h3>Progress beban per gerakan (${names.length})</h3>`;
 names.forEach(n=>{
  const {o,pts}=series[n];
  const pr=Math.max(...pts.map(p=>p.v));
  h+=`<div class="exprog"><div class="row" style="justify-content:space-between;margin-bottom:4px">
   <b>${esc(n)}</b><span class="meta">${esc(o)} · PR ${fmtKg(pr)} kg</span></div>
   ${lineChartSVG(pts,'var(--acc)')}</div>`;
 });
 h+='</div>';
 document.getElementById('rkEx').innerHTML=h;
}
function renderDashboard(){
 document.getElementById('dbInfo').innerHTML=`Dashboard <b>${esc(USERS[U])}</b>. Tren berat badan, lingkar pinggang, dan progress beban tiap gerakan dari data Log &amp; Rekap.`;
 renderRekapChart();
 renderRekapEx();
}
function renderRekap(){
 document.getElementById('rkInfo').innerHTML=`Rekap <b>${esc(USERS[U])}</b>. Sesi selesai dihitung otomatis dari Log (hari dianggap selesai bila minimal satu set dicentang).`;
 const c=curWeek();
 let h='<tr><th>Mg</th><th>Sesi</th><th>Patuh</th><th>BB (kg)</th><th>Pinggang (cm)</th><th>Energi 1–5</th><th>Recovery 1–5</th><th>Catatan</th></tr>';
 for(let w=1;w<=TOTAL;w++){
  const target=w===55?0:4, done=DAYS.filter(d=>dayDone(w,d)).length;
  const pct=target?Math.round(done/target*100)+'%':'–';
  h+=`<tr class="${w===c?'cur':''}"><td>${w}</td><td>${done}/${target}</td><td>${pct}</td>`;
  ['bb','pinggang','energi','recovery'].forEach(f=>h+=`<td><input type="number" step="0.1" style="width:70px" data-k="hr|${U}|${w}|${f}"></td>`);
  h+=`<td><input type="text" style="width:160px" data-k="hr|${U}|${w}|catatan"></td></tr>`;
 }
 const t=document.getElementById('rkTbl');t.innerHTML=h;
 t.querySelectorAll('[data-k]').forEach(el=>{
  const v=S.get(el.dataset.k);if(v!==null)el.value=v;
  el.oninput=()=>{S.set(el.dataset.k,el.value)};
 });
}

/* Panduan */
function renderPd(){
 document.getElementById('pdBox').innerHTML=`
 <h2>Cara pakai</h2><ul>
 <li><b>Pengguna:</b> pilih Fajar Sodiq atau Khusnul Fatimah di atas. Log, Kalender, Rekap, dan CSV terpisah per orang.</li>
 <li><b>Plat:</b> tekan tombol <b>Plat</b> di tiap set, atur jumlah plat (${PLATES.map(fmtKg).join(' · ')} kg). Beban terisi otomatis. Contoh 7 kg = 2×3,5 atau 2×2 + 2×1,5.</li>
 <li>Gunakan <b>Salin set sebelumnya</b> agar tidak mengisi plat dari awal.</li></ul>
 <h2>Prinsip</h2><ul>
 <li><b>Tujuan:</b> hypertrophy & lean bulk; prioritas upper body, lower body maintenance+.</li>
 <li><b>Jadwal:</b> Senin Barbell · Selasa Dumbbell · Kamis Cable + Pull-up · Sabtu Kombinasi. Rabu/Jumat/Minggu recovery.</li>
 <li><b>Durasi:</b> weekday 05:15–06:15 (±50–60 menit), Sabtu ±95–100 menit.</li>
 <li><b>Istirahat:</b> compound 2–3 menit, isolasi 60–90 detik, single-arm cukup 45–60 detik tambahan.</li>
 <li><b>Intensitas:</b> compound RIR 1–2 (RDL 2–3), isolasi RIR 0–2.</li>
 <li><b>Progresi:</b> double progression. Semua set mencapai batas atas reps dengan RIR sesuai → naikkan beban sedikit, kembali ke batas bawah reps.</li></ul>
 <h2>Struktur tahunan</h2><ul>
 <li><b>Blok 1 – Base (mg 1–12):</b> program standar.</li>
 <li><b>Blok 2 – Variasi (mg 13–24):</b> Underhand Row; Reverse-grip Curl 2 set + Barbell Curl 2 set; DB Bench grip netral; Incline ±30°; Chin-up; Goblet Squat → DB Reverse Lunge.</li>
 <li><b>Blok 3 – Intensifikasi (mg 25–36):</b> compound 6–10 reps, beban lebih berat (goblet squat tetap 10–15).</li>
 <li><b>Blok 4 – Volume puncak (mg 37–48):</b> +1 set pada 2–3 otot upper yang tertinggal bila recovery baik; tambahan di Sabtu bila weekday lewat 60 menit.</li>
 <li><b>Mini-blok 5 (mg 49–55):</b> konsolidasi, evaluasi di mg 53, deload mg 54, istirahat aktif mg 55.</li>
 <li><b>Deload:</b> mg 12, 24, 36, 48, 54 · set dikurangi ±35–50% (dibulatkan ke atas), RIR 3–5.</li></ul>
 <h2>Efisiensi waktu</h2><ul>
 <li><b>Kamis:</b> Pull-up → blok D-handle → blok rope (ganti attachment 1×). Pasang D-handle saat istirahat pull-up terakhir. Lewat 60 menit → Face Pull 3→2, Crunch 2→1.</li>
 <li><b>Selasa:</b> istirahat BSS 2 menit, lateral 60 detik; bila tertinggal, lateral boleh 2 set.</li>
 <li><b>Sabtu:</b> bila sering molor, Shrug dan Seated Calf paling mudah dipindah ke weekday.</li>
 <li>Gunakan timer dan catat posisi pin beban.</li></ul>
 <h2>Fatigue & keamanan</h2><ul>
 <li>Performa turun 2 sesi beruntun atau tidur &lt; 6 jam → kurangi 1 set aksesori.</li>
 <li>Stagnan 2–3 minggu dengan recovery baik → +1 set otot prioritas.</li>
 <li>Senin → Selasa: RDL lalu BSS; jaga RDL di RIR 2–3.</li>
 <li>Siku nyeri → ganti lying extension dengan close-grip barbell floor press.</li>
 <li>Hindari back squat, barbell bench, dan OHP tanpa rack. Cek anchor pulley, kabel, attachment.</li>
 <li>Betis tertinggal → tambah 2 set single-leg DB calf raise di Selasa.</li></ul>
 <h2>Cakupan otot</h2><p class="meta">Dada upper/middle/lower · delt front/side/rear · lats, mid back, traps · biceps long/short head, brachialis · triceps semua head · quads, glutes, hamstring (hinge + leg curl), gastrocnemius + soleus · abs + obliques.</p>
 <h2>Nutrisi & recovery</h2><ul>
 <li>Protein 1,6–2,2 g/kg BB/hari; snack kecil sebelum latihan pagi.</li>
 <li>Berat badan naik ±0,5–1 kg/bulan; pinggang naik lebih cepat → kurangi 150–200 kkal/hari.</li>
 <li>Tidur 21:30–22:00 (7+ jam). Target energi & recovery di Rekap ≥ 3.</li>
 <li><b>Ramadan (jika berpuasa):</b> perkiraan ±8 Feb – ±9 Mar 2027 (mg 9–13; deload mg 12 jatuh di tengahnya). Latihan ±1 jam sebelum berbuka atau setelah tarawih, RIR +1, aksesori −1 set. Tanggal pasti mengikuti pengumuman resmi.</li></ul>
 <h2>Data</h2><p class="meta">Data tersimpan otomatis di database server (MySQL) via PHP, bisa diakses dari device manapun di jaringan yang sama — tidak perlu backup manual.</p>
 <h2>Evaluasi</h2><p class="meta">Tiap akhir blok: berat badan, lingkar pinggang, foto, beban kerja gerakan utama.</p>`;
}

/* Export CSV */
document.getElementById('csvBtn').onclick=()=>{
 const rows=[['Pengguna','Tanggal','Minggu','Hari','Blok','Fase','Exercise','Target Otot','Set ke-','Target Reps','Target RIR','Beban (kg)','Plat','Reps Aktual','Status']];
 for(let w=1;w<TOTAL;w++)DAYS.forEach(d=>getDay(w,d).forEach(i=>{for(let s=1;s<=i.s;s++){
  const b=key(w,d,i.n,s,'');
  const kg=S.get(b+'kg')||'',rp=S.get(b+'reps')||'',dn=S.get(b+'done')==='1',pl=plText(getPl(b));
  if(kg||rp||dn)rows.push([USERS[U],fmt(wDate(w,d)),w,d,blokName(w),fase(w),i.n,i.o,s,i.r,i.rir,kg.replace('.',','),pl,rp,dn?'DONE':'']);
 }}));
 const csv='﻿'+rows.map(r=>r.map(v=>`"${String(v).replace(/"/g,'""')}"`).join(';')).join('\n');
 dl(new Blob([csv],{type:'text/csv'}),`log-latihan-${U}.csv`);
};
function dl(blob,name){const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}

/* Tema (preferensi tampilan per-perangkat, tidak disinkron ke server) */
function applyTheme(t){
 document.documentElement.setAttribute('data-theme',t);
 const btn=document.getElementById('themeBtn');
 if(btn)btn.textContent=t==='dark'?'☀️':'🌙';
}
function initTheme(){
 let t;try{t=localStorage.getItem('hm|theme')}catch(e){t=null}
 applyTheme(t==='dark'?'dark':'light');
}
document.getElementById('themeBtn').onclick=()=>{
 const next=document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark';
 try{localStorage.setItem('hm|theme',next)}catch(e){}
 applyTheme(next);
};
initTheme();

/* Boot: muat data dari server, lalu render */
async function loadCache(){
 try{
  const res=await fetch('api.php?action=all');
  if(!res.ok)throw new Error('http '+res.status);
  CACHE=await res.json();
 }catch(e){
  CACHE={};
  console.error('Gagal memuat data dari server:',e);
  document.getElementById('saveWarn').innerHTML='<div class="saveerr">⚠ Gagal memuat data dari server. Cek koneksi/konfigurasi database (config.php), lalu muat ulang halaman.</div>';
 }
}
async function importLegacyLocalStorage(){
 if(Object.keys(CACHE).length>0)return;
 let ls;try{ls=window.localStorage}catch(e){return}
 if(!ls||!ls.length)return;
 const items={};
 for(let i=0;i<ls.length;i++){const k=ls.key(i);if(PREFIX.some(p=>k.startsWith(p)))items[k]=ls.getItem(k)}
 if(!Object.keys(items).length)return;
 await apiCall({action:'bulk',items});
 Object.assign(CACHE,items);
}
async function boot(){
 await loadCache();
 await importLegacyLocalStorage();
 Object.keys(PENDING).forEach(k=>{if(PENDING[k]==='')delete CACHE[k];else CACHE[k]=PENDING[k]});
 migrate();
 U=USERS[S.get('hm|user')]?S.get('hm|user'):'fajar';
 renderUsers();renderProg();renderPd();goNow();renderCal();
 if(Object.keys(PENDING).length)flushPending();
}
/* Lightbox: klik gambar gerakan (Log atau Program) untuk lihat ukuran penuh */
document.addEventListener('click',e=>{
 const img=e.target.closest('.eximg');
 if(!img||img.style.display==='none')return;
 let lb=document.getElementById('lightbox');
 if(!lb){
  lb=document.createElement('div');lb.id='lightbox';
  lb.innerHTML='<img>';
  lb.onclick=()=>lb.classList.remove('show');
  document.body.appendChild(lb);
 }
 lb.querySelector('img').src=img.src;
 lb.classList.add('show');
});

boot();
</script>
</body>
</html>
