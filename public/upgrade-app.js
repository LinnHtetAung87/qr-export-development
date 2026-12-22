/* QR Exporting upgrade 2026-12-22: visit/export history CSV (localStorage, frontend only) */
(function(){'use strict';if(window.__luQr)return;window.__luQr=1;
function luBtn(label,title){var b=document.createElement('button');b.type='button';b.textContent=label;b.title=title;b.setAttribute('aria-label',title);b.style.cssText='min-width:40px;height:40px;padding:0 12px;border-radius:20px;border:1px solid rgba(128,128,128,.45);background:rgba(20,20,28,.85);color:#fff;font-size:15px;cursor:pointer';return b;}
function luBar(){var d=document.createElement('div');d.setAttribute('data-upgrade-app','2026-12-22');d.style.cssText='position:fixed;right:10px;bottom:10px;z-index:99990;display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;max-width:92vw';document.body.appendChild(d);return d;}
function luSet(el,val){var proto=el.tagName==='TEXTAREA'?HTMLTextAreaElement.prototype:HTMLInputElement.prototype;var s=Object.getOwnPropertyDescriptor(proto,'value').set;s.call(el,val);el.dispatchEvent(new Event('input',{bubbles:true}));el.focus();}
function luInput(){return document.querySelector('textarea:not([disabled]),input[type=text]:not([disabled]),input:not([type]):not([disabled])');}

function hist(){try{return JSON.parse(localStorage.getItem('lu-qr-history')||'[]')}catch(e){return[]}}
function init(){var h=hist();h.push({time:new Date().toISOString(),path:location.pathname,title:document.title});try{localStorage.setItem('lu-qr-history',JSON.stringify(h.slice(-200)))}catch(e){}
var bar=luBar();var btn=luBtn('📥 History CSV','Download visit/export history as CSV');
btn.addEventListener('click',function(){var rows=[['time','path','title']].concat(hist().map(function(r){return[r.time,r.path,r.title]}));
var csv=rows.map(function(r){return r.map(function(c){return '"'+String(c).replace(/"/g,'""')+'"'}).join(',')}).join('\n');
var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='qr-history.csv';a.click();setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
if(window.LinnUpgrade)LinnUpgrade.toast('History CSV downloaded');});
bar.appendChild(btn);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();

/* Round-2 2026-12-22 (round2-2026-12-22): searchable history panel */
(function(){'use strict';if(window.__luQrHist)return;window.__luQrHist=1;
function hist(){try{return JSON.parse(localStorage.getItem('lu-qr-history')||'[]')}catch(e){return[]}}
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function init(){
 var bar=document.createElement('div');
 bar.style.cssText='position:fixed;left:10px;bottom:10px;z-index:99990';
 var btn=document.createElement('button');btn.type='button';btn.textContent='🕘 History';
 btn.title='Search visit/export history';btn.setAttribute('aria-label','Search history');
 btn.style.cssText='min-width:40px;height:40px;padding:0 12px;border-radius:20px;border:1px solid rgba(128,128,128,.45);background:rgba(20,20,28,.85);color:#fff;font-size:15px;cursor:pointer';
 var panel=document.createElement('div');
 panel.style.cssText='display:none;position:fixed;left:10px;bottom:58px;z-index:99991;background:#16161f;color:#fff;border-radius:14px;padding:12px;width:min(92vw,380px);box-shadow:0 8px 30px rgba(0,0,0,.4)';
 panel.innerHTML='<strong>History / မှတ်တမ်း</strong> <span id="luQrCount"></span>'+
  '<input id="luQrSearch" type="search" placeholder="Search path or title…" aria-label="Search history" style="display:block;width:100%;margin:8px 0;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,.3);background:transparent;color:#fff;box-sizing:border-box">'+
  '<div id="luQrList" style="max-height:40vh;overflow:auto;font-size:13px"></div>'+
  '<div style="display:flex;gap:6px;margin-top:8px">'+
  '<button type="button" id="luQrCsv" style="flex:1;padding:7px;border-radius:8px;cursor:pointer">📥 CSV (filtered)</button>'+
  '<button type="button" id="luQrClear" style="flex:1;padding:7px;border-radius:8px;cursor:pointer">🗑 Clear</button></div>';
 document.body.appendChild(panel);
 var filtered=[];
 function render(){var q=(panel.querySelector('#luQrSearch').value||'').toLowerCase();
  filtered=hist().slice().reverse().filter(function(r){
   return !q||(r.path+' '+r.title+' '+r.time).toLowerCase().indexOf(q)>-1;});
  panel.querySelector('#luQrCount').textContent='('+filtered.length+' / '+hist().length+')';
  panel.querySelector('#luQrList').innerHTML=filtered.length?
   filtered.slice(0,50).map(function(r){
    return '<div style="padding:6px 0;border-bottom:1px solid rgba(255,255,255,.12)">'+
     '<a href="'+esc(r.path)+'" style="color:#93c5fd;text-decoration:none">'+esc(r.title||r.path)+'</a>'+
     '<div style="opacity:.65;font-size:11px">'+esc(r.path)+' · '+esc(new Date(r.time).toLocaleString())+'</div></div>';
   }).join(''):'<div style="opacity:.7;padding:8px 0">No history matches / မတွေ့ပါ</div>';}
 panel.querySelector('#luQrSearch').addEventListener('input',render);
 panel.querySelector('#luQrCsv').addEventListener('click',function(){
  var rows=[['time','path','title']].concat(filtered.map(function(r){return[r.time,r.path,r.title]}));
  var csv=rows.map(function(r){return r.map(function(c){return '"'+String(c).replace(/"/g,'""')+'"'}).join(',')}).join('\n');
  var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
  a.download='qr-history-filtered.csv';a.click();setTimeout(function(){URL.revokeObjectURL(a.href)},2000);});
 panel.querySelector('#luQrClear').addEventListener('click',function(){
  if(confirm('Clear all saved history on this device?')){localStorage.removeItem('lu-qr-history');render();
   if(window.LinnUpgrade)LinnUpgrade.toast('History cleared');}});
 btn.addEventListener('click',function(){
  panel.style.display=panel.style.display==='none'?'block':'none';
  if(panel.style.display==='block'){render();panel.querySelector('#luQrSearch').focus();}});
 bar.appendChild(btn);document.body.appendChild(bar);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();
