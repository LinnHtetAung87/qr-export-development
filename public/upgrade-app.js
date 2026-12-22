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
