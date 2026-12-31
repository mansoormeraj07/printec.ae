var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
var Q=[];try{Q=JSON.parse(localStorage.getItem('printec-quote')||'[]')}catch(e){Q=[]}
function renderQ(){document.querySelectorAll('.badge').forEach(function(b){b.textContent=Q.length||''});var ul=document.getElementById('qitems');if(!ul)return;
 ul.innerHTML=Q.length?Q.map(function(x,k){return '<li><span>'+esc(x)+'</span><button type="button" data-k="'+k+'" aria-label="Remove '+esc(x)+'">×</button></li>'}).join(''):'<li class="muted">Add products or toner requests from our home page, or just describe your need below.</li>'}
function saveQ(){try{localStorage.setItem('printec-quote',JSON.stringify(Q))}catch(e){}renderQ();if(window.renderP)window.renderP()}
(function(){
var root=document.documentElement,mode=document.getElementById('mode');
var set=function(m){root.dataset.mode=m;mode.setAttribute('aria-label',m==='dark'?'Switch to light mode':'Switch to dark mode');try{localStorage.setItem('printec-mode',m)}catch(e){}};
if(mode){set(root.dataset.mode||'light');
mode.addEventListener('click',function(){set(root.dataset.mode==='dark'?'light':'dark')})}
var menu=document.getElementById('menu'),mnav=document.getElementById('mnav');
menu.addEventListener('click',function(){var o=mnav.classList.toggle('open');menu.setAttribute('aria-expanded',o);menu.setAttribute('aria-label',o?'Close menu':'Open menu')});
mnav.addEventListener('click',function(e){if(e.target.closest('a')){mnav.classList.remove('open');menu.setAttribute('aria-expanded','false')}});
var qi=document.getElementById('qitems');if(qi)qi.addEventListener('click',function(e){var b=e.target.closest('button');if(b){Q.splice(+b.dataset.k,1);saveQ()}});
var f=document.getElementById('qf');
if(f)f.addEventListener('submit',function(){document.getElementById('q-items').value=Q.join('\n')});
if(location.pathname.replace(/\/$/,'')==='/thank-you'){Q=[];saveQ();return}
renderQ();
})();
