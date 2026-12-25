var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
var icon={print:'<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',scan:'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 12h18"/>',drop:'<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',box:'<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',tool:'<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-.5-.5-2.5z"/>',user:'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',shield:'<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',coin:'<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9 9.5h4.5a2 2 0 0 1 0 4H10a2 2 0 0 0 0 4h5"/>',link:'<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',doc:'<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',net:'<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',cloud:'<path d="M17.5 19H7a5 5 0 1 1 1-9.9A6 6 0 0 1 19.5 11 4 4 0 0 1 17.5 19z"/>',chart:'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',search:'<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',flow:'<circle cx="6" cy="6" r="3"/><circle cx="18" cy="18" r="3"/><path d="M9 6h5a4 4 0 0 1 4 4v5"/>',eye:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'};
var svg=function(k){return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+icon[k]+'</svg>'};
var Q=[];try{Q=JSON.parse(localStorage.getItem('printec-quote')||'[]')}catch(e){Q=[]}
function renderQ(){document.querySelectorAll('.badge').forEach(function(b){b.textContent=Q.length||''});var ul=document.getElementById('qitems');if(!ul)return;
 ul.innerHTML=Q.length?Q.map(function(x,k){return '<li><span>'+esc(x)+'</span><button type="button" data-k="'+k+'" aria-label="Remove '+esc(x)+'">×</button></li>'}).join(''):'<li class="muted">Add products or toner requests from our home page, or just describe your need below.</li>'}
function saveQ(){try{localStorage.setItem('printec-quote',JSON.stringify(Q))}catch(e){}renderQ();if(window.renderP)window.renderP()}
(function(){
var root=document.documentElement,mode=document.getElementById('mode');
var set=function(m){root.dataset.mode=m;mode.setAttribute('aria-label',m==='dark'?'Switch to light mode':'Switch to dark mode');try{localStorage.setItem('printec-mode',m)}catch(e){}};
set(root.dataset.mode||'light');
mode.addEventListener('click',function(){set(root.dataset.mode==='dark'?'light':'dark')});
var menu=document.getElementById('menu'),mnav=document.getElementById('mnav');
menu.addEventListener('click',function(){var o=mnav.classList.toggle('open');menu.setAttribute('aria-expanded',o);menu.setAttribute('aria-label',o?'Close menu':'Open menu')});
mnav.addEventListener('click',function(e){if(e.target.closest('a')){mnav.classList.remove('open');menu.setAttribute('aria-expanded','false')}});
var qi=document.getElementById('qitems');if(qi)qi.addEventListener('click',function(e){var b=e.target.closest('button');if(b){Q.splice(+b.dataset.k,1);saveQ()}});
var f=document.getElementById('qf');
if(f)f.addEventListener('submit',function(e){
 var list=Q.join('\n');document.getElementById('q-items').value=list;
 if(f.dataset.key){try{localStorage.setItem('printec-quote','[]')}catch(x){}return}
 e.preventDefault();var d=new FormData(f),note=document.getElementById('note');
 var body=['name','company','email','phone','service','message'].map(function(k){return k.charAt(0).toUpperCase()+k.slice(1)+': '+(d.get(k)||'')}).join('\n')+(list?'\n\nQuote list:\n'+list:'');
 if(f.dataset.email){location.href='mailto:'+f.dataset.email+'?subject='+encodeURIComponent('Quote request from printec.ae')+'&body='+encodeURIComponent(body)}
 else{note.textContent='Online requests are being set up. Please contact us by phone or email for now.'}
});
renderQ();
})();
