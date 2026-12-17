<?php
/**
 * Page for a client checklist (included by inc/client-checklists.php with $c and $api set).
 * Same design as the original launch checklist: progress route, owner filters, ticks, notes, add items.
 * Saves through the yroc/v1 checklist API and refreshes every 20 seconds so everyone sees the same list.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$owners = $c['owners'];
$multi  = count( $owners ) > 1;
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex, nofollow"><meta name="referrer" content="no-referrer">
<title><?php echo esc_html( $c['title'] ); ?></title>
<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/img/favicon/favicon.ico' ) ); ?>" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&display=swap" rel="stylesheet">
<style>
:root{color-scheme:light dark;--bg:light-dark(#F7F3EA,#0F1626);--paper:light-dark(#FFFDF8,#162036);--ink:light-dark(#16203A,#E9EDF5);--muted:light-dark(#5A6274,#A3ADC2);--navy:light-dark(#0A2D64,#9DB8EA);--navy-s:light-dark(#0A2D64,#24407a);--gold:#F0BE28;--gold-ink:light-dark(#8A6604,#F0BE28);--rust:light-dark(#B4410F,#FF8A5B);--line:light-dark(#E2D9C6,#2A3550)}
*{box-sizing:border-box;min-width:0}
body{background:var(--bg);color:var(--ink);font:17px/1.55 'Source Serif 4',Georgia,serif;margin:0;overflow-x:clip}
.band{padding-block:clamp(24px,4vw,48px);padding-left:max(5vw,16px,env(safe-area-inset-left,0px));padding-right:max(5vw,16px,env(safe-area-inset-right,0px))}
.wrap{max-width:1180px;margin:0 auto}
h1,h2,h3,.f,.chip,button,label,.st b{font-family:Archivo,system-ui,sans-serif}
.top{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:32px;align-items:end}
h1{font-size:clamp(34px,4.6vw,52px);line-height:1.04;letter-spacing:-.025em;margin:0 0 12px;color:var(--navy)}
.lede{margin:0;color:var(--muted);max-width:60ch}
.figs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border-top:2px solid var(--navy)}
.fig{padding:14px 12px 0 0}
.fig b{display:block;font-family:Archivo,sans-serif;font-size:clamp(30px,3.6vw,42px);line-height:1;font-weight:800;color:var(--navy);font-variant-numeric:tabular-nums}
.fig.bl b{color:var(--rust)}
.fig span{font-size:14px;color:var(--muted)}
.route{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:6px;margin-top:28px}
.st{background:var(--paper);border:1px solid var(--line);padding:12px 12px 10px;text-decoration:none;color:inherit;display:flex;flex-direction:column;gap:6px;position:relative}
.st:hover{border-color:var(--navy)}
.st small{font-family:Archivo,sans-serif;font-size:12px;font-weight:700;color:var(--gold-ink)}
.st b{font-size:15px;line-height:1.2;color:var(--navy)}
.st .bar{height:6px;background:var(--line);margin-top:auto}
.st .bar i{display:block;height:100%;background:var(--gold);transition:width .4s}
.st .n{font-size:13px;color:var(--muted)}
.st.p2{border-style:dashed}
.st.done .bar i{background:var(--navy)}
.tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:22px}
.tools button{font-size:15px;font-weight:600;padding:10px 14px;min-height:44px;border:1.5px solid var(--navy);background:transparent;color:var(--navy);cursor:pointer}
.tools button[aria-pressed=true]{background:var(--navy-s);color:#fff;border-color:var(--navy-s)}
.tools .sp{flex:1}
.status{font-family:Archivo,sans-serif;font-size:14px;color:var(--muted)}
section.g{margin-top:36px}
.gh{display:flex;justify-content:space-between;align-items:baseline;gap:16px;border-bottom:2px solid var(--navy);padding-bottom:8px;flex-wrap:wrap}
.gh h2{font-size:24px;margin:0;color:var(--navy);letter-spacing:-.01em}
.gh p{margin:4px 0 0;color:var(--muted);font-size:15px;width:100%}
.gh .cnt{font-family:Archivo,sans-serif;font-size:14px;font-weight:600;color:var(--muted);white-space:nowrap}
ul.items{list-style:none;margin:0;padding:0}
li.it{display:grid;grid-template-columns:44px minmax(0,1fr);gap:10px;padding:14px 0;border-bottom:1px solid var(--line)}
li.it.done .t{text-decoration:line-through;text-decoration-color:var(--gold);color:var(--muted)}
.ck{width:44px;height:44px;display:grid;place-items:center;cursor:pointer}
.ck input{appearance:none;width:24px;height:24px;border:2px solid var(--navy);background:var(--paper);margin:0;cursor:pointer;display:grid;place-items:center}
.ck input:checked{background:var(--navy-s);border-color:var(--navy-s)}
.ck input:checked::after{content:"";width:6px;height:12px;border:solid #fff;border-width:0 2.5px 2.5px 0;transform:rotate(45deg) translate(-1px,-1px)}
.ck input:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.row1{display:flex;flex-wrap:wrap;gap:6px 10px;align-items:baseline}
.t{font-family:Archivo,sans-serif;font-weight:600;font-size:17px;color:var(--ink)}
.chip{font-size:12px;font-weight:700;padding:3px 8px;border:1px solid var(--line);white-space:nowrap}
.chip.o0{background:var(--gold);border-color:var(--gold);color:#16203A}
.chip.o1{background:var(--navy-s);border-color:var(--navy-s);color:#fff}
.chip.blocker{color:var(--rust);border-color:var(--rust)}
.chip.later{color:var(--muted)}
.chip.phase2{color:var(--muted);border-style:dashed}
.num{font-family:Archivo,sans-serif;font-weight:700;font-size:15px;color:var(--gold-ink);font-variant-numeric:tabular-nums;min-width:1.6em}
.flat .gh{display:none}
.flat .route{display:none}
.d{margin:4px 0 0;color:var(--muted);font-size:15.5px}
.meta{font-family:Archivo,sans-serif;font-size:13px;color:var(--muted);margin-top:4px}
.note{margin-top:8px}
.note textarea{width:100%;font:15px/1.45 'Source Serif 4',serif;color:var(--ink);background:var(--paper);border:1px solid var(--line);padding:8px 10px;resize:vertical;min-height:40px}
.note textarea:focus{outline:2px solid var(--navy);outline-offset:-1px}
.addf{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.addf input,.addf select{font:16px 'Source Serif 4',serif;padding:10px 12px;border:1px solid var(--line);background:var(--paper);color:var(--ink);min-height:44px}
.addf input{flex:1 1 240px}
.addf button{font-weight:700;font-size:15px;padding:10px 16px;min-height:44px;border:0;background:var(--navy-s);color:#fff;cursor:pointer}
.empty{padding:28px;border:1px dashed var(--line);background:var(--paper);margin-top:28px;color:var(--muted)}
.key{font-size:14px;color:var(--muted);margin-top:40px;border-top:1px solid var(--line);padding-top:14px}
.by{font-family:Archivo,sans-serif;font-size:13px;color:var(--muted);margin-top:18px}
.by a{color:inherit}
@media(max-width:900px){.top{grid-template-columns:1fr;gap:20px}.route{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:560px){.route{grid-template-columns:repeat(2,minmax(0,1fr))}.figs .fig b{font-size:30px}.tools .sp{display:none}}
@media(prefers-reduced-motion:reduce){.st .bar i{transition:none}}
</style></head><body>
<div class="band"><div class="wrap">
  <div class="top">
    <div>
      <h1><?php echo esc_html( $c['heading'] ); ?></h1>
      <p class="lede"><?php echo esc_html( $c['lede'] ); ?></p>
    </div>
    <div class="figs" aria-live="polite">
      <div class="fig bl"><b id="fBlock">–</b><span>priority items open</span></div>
      <?php if ( $multi ) : ?>
      <div class="fig"><b id="fO0">–</b><span>open for <?php echo esc_html( $owners[0] ); ?></span></div>
      <div class="fig"><b id="fO1">–</b><span>open for <?php echo esc_html( $owners[1] ); ?></span></div>
      <?php else : ?>
      <div class="fig"><b id="fO0">–</b><span>open in total</span></div>
      <div class="fig"><b id="fDone">–</b><span>done</span></div>
      <?php endif; ?>
    </div>
  </div>
  <nav class="route" id="route" aria-label="Sections"></nav>
  <div class="tools" role="group" aria-label="Filters">
    <?php if ( $multi ) : ?><button type="button" data-own="all" aria-pressed="true">Everyone</button>
    <?php foreach ( $owners as $o ) : ?><button type="button" data-own="<?php echo esc_attr( $o ); ?>" aria-pressed="false"><?php echo esc_html( $o ); ?></button>
    <?php endforeach; ?><?php endif; ?>
    <button type="button" id="bBlock" aria-pressed="false">Priority only</button>
    <button type="button" id="bOpen" aria-pressed="false">Hide done</button>
    <span class="sp"></span><span class="status" id="status">Loading the checklist…</span>
  </div>
  <div id="list"></div>
  <p class="key"><?php echo esc_html( $c['keynote'] ); ?></p>
  <p class="by">Shared by <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Yroc Consulting</a>. Anyone with this link can update the checklist, so please keep it within your team.</p>
</div></div>
<script>
{
const API=<?php echo wp_json_encode( $api ); ?>;
const OWNERS=<?php echo wp_json_encode( array_values( $owners ) ); ?>;
const MULTI=OWNERS.length>1;
const PRI={blocker:"Priority",launch:"Before launch",later:"After launch",phase2:"Phase 2"};
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
let GROUPS=[],items=[],own="all",onlyBlock=false,hideDone=false,loaded=false;
const $=id=>document.getElementById(id);
const status=t=>{$("status").textContent=t};
const oc=o=>"o"+Math.max(0,OWNERS.indexOf(o));
const p2=id=>(GROUPS.find(g=>g.id===id)||{}).p2;

function render(){
  const FLAT=GROUPS.length===1;document.body.classList.toggle("flat",FLAT);
  const open=items.filter(i=>!i.done);
  $("fBlock").textContent=open.filter(i=>i.priority==="blocker"&&!p2(i.group)).length;
  $("fO0").textContent=open.filter(i=>i.owner===OWNERS[0]&&!p2(i.group)).length;
  if(MULTI)$("fO1").textContent=open.filter(i=>i.owner===OWNERS[1]&&!p2(i.group)).length;
  else $("fDone").textContent=items.filter(i=>i.done).length+" of "+items.length;
  $("route").innerHTML=GROUPS.map((g,k)=>{
    const all=items.filter(i=>i.group===g.id),d=all.filter(i=>i.done).length,pct=all.length?Math.round(d/all.length*100):0;
    return `<a class="st${g.p2?" p2":""}${all.length&&d===all.length?" done":""}" href="#${esc(g.id)}"><small>${esc(g.p2?"Phase 2":(MULTI?g.o:"Step "+(k+1)))}</small><b>${esc(g.n)}</b><span class="n">${all.length?`${all.length-d} open of ${all.length}`:"No items"}</span><span class="bar"><i style="width:${pct}%"></i></span></a>`;
  }).join("");
  const vis=i=>(own==="all"||i.owner===own)&&(!onlyBlock||i.priority==="blocker")&&(!hideDone||!i.done);
  const html=GROUPS.map(g=>{
    const all=items.filter(i=>i.group===g.id).sort((a,b)=>(a.order??0)-(b.order??0));
    const shown=all.filter(vis);
    if(!shown.length&&(own!=="all"||onlyBlock||hideDone))return "";
    const rows=shown.map(i=>`<li class="it${i.done?" done":""}" data-id="${esc(i.id)}">
      <label class="ck"><input type="checkbox" ${i.done?"checked":""} aria-label="${esc(i.title)}"></label>
      <div><div class="row1">${FLAT?`<span class="num">${all.indexOf(i)+1}.</span>`:""}<span class="t">${esc(i.title)}</span>${MULTI?`<span class="chip ${oc(i.owner)}">${esc(i.owner)}</span>`:""}${i.priority?`<span class="chip ${esc(i.priority)}">${esc(PRI[i.priority]||i.priority)}</span>`:""}</div>
      ${i.detail?`<p class="d">${esc(i.detail)}</p>`:""}
      ${i.done&&i.doneAt?`<div class="meta">Done ${esc(i.doneAt)}</div>`:""}
      <div class="note"><textarea rows="1" placeholder="Add a note: who has it, what's it waiting on…" aria-label="Note for ${esc(i.title)}">${esc(i.note)}</textarea></div></div></li>`).join("");
    const add=`<form class="addf" data-g="${esc(g.id)}"><input placeholder="${FLAT?"Add an item to the end of the list":"Add an item to "+esc(g.n.toLowerCase())}" aria-label="New item"><select aria-label="Owner"${MULTI?"":" hidden"}>${OWNERS.map(o=>`<option${o===g.o?" selected":""}>${esc(o)}</option>`).join("")}</select><button>Add</button></form>`;
    const d=all.filter(i=>i.done).length;
    return `<section class="g" id="${esc(g.id)}"><div class="gh"><h2>${esc(g.n)}</h2><span class="cnt">${d} of ${all.length} done</span><p>${esc(g.p)}</p></div><ul class="items">${rows}</ul>${add}</section>`;
  }).join("");
  $("list").innerHTML=html||`<div class="empty">Nothing matches these filters.</div>`;
}

function apply(data){GROUPS=data.groups||[];items=data.items||[];loaded=true}
async function load(){
  try{const r=await fetch(API+"?t="+Date.now(),{cache:"no-store"});if(!r.ok)throw 0;const data=await r.json();
    const busy=document.activeElement&&document.activeElement.matches(".note textarea,.addf input");
    apply(data);if(!busy)render();status("Saved for everyone");}
  catch(e){status(loaded?"Couldn't refresh. Showing the last copy.":"The checklist couldn't be loaded right now.")}
}
async function send(body){
  status("Saving…");
  try{const r=await fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(body),cache:"no-store"});if(!r.ok)throw 0;
    const data=await r.json();const busy=document.activeElement&&document.activeElement.matches(".note textarea,.addf input");apply(data);if(!busy)render();status("Saved for everyone")}
  catch(e){status("Couldn't save that change. Try again.")}
}

document.addEventListener("change",e=>{
  const t=e.target;if(!t.matches(".ck input"))return;
  const id=t.closest("li").dataset.id,done=t.checked,it=items.find(i=>i.id===id);
  if(it){it.done=done}render();send({action:"done",id,done});
});
document.addEventListener("focusout",e=>{
  const t=e.target;if(!t.matches(".note textarea"))return;
  const id=t.closest("li").dataset.id,it=items.find(i=>i.id===id);
  if(it&&(it.note||"")!==t.value){it.note=t.value;send({action:"note",id,note:t.value})}
});
document.addEventListener("submit",e=>{
  e.preventDefault();const f=e.target;if(!f.matches(".addf"))return;
  const inp=f.querySelector("input"),title=inp.value.trim();if(!title)return;
  inp.value="";send({action:"add",group:f.dataset.g,owner:f.querySelector("select").value,title});
});
document.querySelectorAll("[data-own]").forEach(b=>b.addEventListener("click",()=>{own=b.dataset.own;document.querySelectorAll("[data-own]").forEach(x=>x.setAttribute("aria-pressed",x===b));render()}));
$("bBlock").addEventListener("click",e=>{onlyBlock=!onlyBlock;e.currentTarget.setAttribute("aria-pressed",onlyBlock);render()});
$("bOpen").addEventListener("click",e=>{hideDone=!hideDone;e.currentTarget.setAttribute("aria-pressed",hideDone);render()});

load();setInterval(()=>{if(!document.hidden)load()},20000);
document.addEventListener("visibilitychange",()=>{if(!document.hidden)load()});
}
</script>
</body></html>
