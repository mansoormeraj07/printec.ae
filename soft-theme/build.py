import json, re, os, shutil, html
HERE=os.path.dirname(os.path.abspath(__file__))
SRC=os.path.join(HERE,'template.html'); REPO=os.path.dirname(HERE); OUT=os.path.join(HERE,'dist')
src=open(SRC).read()
site=json.load(open(f'{REPO}/src/data/site.json'))
services=json.load(open(f'{REPO}/src/data/services.json'))
E=lambda s: html.escape(s, quote=True)
shutil.rmtree(OUT, ignore_errors=True); os.makedirs(f'{OUT}/assets')

# ---------- CSS ----------
css=src[src.index('<style>')+7:src.index('</style>')]
css=css.replace("'Plus Jakarta Sans',","'Plus Jakarta Sans Variable','Plus Jakarta Sans',")
css="@font-face{font-family:'Plus Jakarta Sans Variable';font-style:normal;font-display:swap;font-weight:200 800;src:url(/assets/plus-jakarta-sans.woff2) format('woff2')}\n"+css+"""
.skip{position:absolute;left:-9999px;top:8px;z-index:50;padding:10px 18px;border-radius:999px;background:var(--bg);color:var(--acc);font-weight:700}
.skip:focus{left:16px}
.panel .acts{display:flex;gap:14px;flex-wrap:wrap;margin-top:28px}
.contact a:hover{color:var(--acc)}
.hp{display:none}
.phero .chip.c1{max-width:260px}
.ph1{font-size:clamp(38px,5vw,62px);font-weight:800;letter-spacing:-1.2px}
.ptag{font-size:clamp(19px,2vw,23px);font-weight:700;color:var(--acc);margin-top:18px;line-height:1.35}
.num{font-size:clamp(110px,16vw,190px);font-weight:800;letter-spacing:-6px;color:var(--acc);line-height:1}
.groups{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:24px}
.group{padding:28px}
.group h3{font-size:20px;margin-bottom:18px}
.group .list{grid-template-columns:1fr}
.svc-card{display:flex;flex-direction:column;gap:10px;transition:color .2s}
.svc-card:hover h3{color:var(--acc)}
.svc-card .n{font-weight:800;color:var(--acc2);font-size:14px}
.svc-card .more{margin-top:auto;font-weight:700;color:var(--acc);font-size:15px}
.simple{min-height:62vh;display:flex;align-items:center}
.simple h1{font-size:clamp(34px,4.6vw,56px);font-weight:800;max-width:820px}

/* ---------- phone layout ---------- */
.mbar{display:none}
@media(max-width:700px){
 body{font-size:15px;padding-bottom:84px}
 .up{box-shadow:6px 6px 14px var(--lo),-6px -6px 14px var(--hi)}
 .in{box-shadow:inset 4px 4px 9px var(--lo),inset -4px -4px 9px var(--hi)}
 .strip{font-size:12px;padding:8px 12px}.strip .xm{display:none}
 header{padding:10px 0}
 .bar{gap:10px;padding:8px 8px 8px 14px}
 .brand img{width:32px;height:32px}.brand b{font-size:16px;letter-spacing:2.4px}.brand small{font-size:8px;letter-spacing:1.8px}
 .toggle{width:64px;height:36px}.knob{width:28px;height:28px}[data-mode=dark] .knob{transform:translateX(28px)}
 .menu{width:40px!important;height:40px!important}
 .menu,.arrow,.qbtn{padding:0!important}.btn svg{flex:none}.qbtn svg{width:20px!important;height:20px!important}
 .mnav{margin-top:10px}
 section{padding:48px 0}
 .h2{font-size:27px;letter-spacing:-.4px}
 .eyebrow{font-size:13px;margin-bottom:8px}
 .btn{min-height:46px;padding:0 20px;font-size:15px}
 .hero{padding-top:20px;gap:28px}
 .hero h1,.ph1{font-size:36px;letter-spacing:-1px}
 .hero .lead{font-size:16px;margin-top:16px}
 .ptag{font-size:18px;margin-top:12px}
 .ctas{gap:12px;margin-top:24px}
 .slide-ctrl{margin-top:18px}.arrow{width:42px!important;height:42px!important}
 #slide{min-height:330px}
 .stage{max-width:300px;border-radius:36px}
 .chip{font-size:11px;padding:8px 12px;border-radius:14px}.chip i{font-size:10.5px}
 .c1{left:-6px;top:4%}.c2{right:-6px;bottom:4%}
 .num{font-size:96px;letter-spacing:-3px}
 .finder{gap:18px;border-radius:28px}
 .tiles{grid-template-columns:repeat(3,1fr);gap:12px}
 .tile{padding:16px 6px;border-radius:20px;font-size:12.5px;gap:8px}
 .tile .ico{width:44px;height:44px}.tile .ico svg{width:20px;height:20px}
 .filters,.cats-scroll{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;margin:18px -18px 8px;padding:6px 18px 14px}
 .filters button{flex:none;padding:9px 16px;font-size:13px}
 .prods,.guides{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;gap:16px;margin:0 -18px;padding:6px 18px 22px}
 .prod{flex:0 0 74%;scroll-snap-align:start;padding:14px;gap:10px}
 .guide{flex:0 0 82%;scroll-snap-align:start;padding:22px}
 .pimg{aspect-ratio:16/9;border-radius:16px}.pimg svg{width:40px;height:40px}
 .prod h3{font-size:16px}.prod ul{font-size:13px}
 .prod .row{flex-direction:column;align-items:stretch;gap:8px}.prod .btn{width:100%}
 .benefits{grid-template-columns:1fr 1fr;padding:18px;gap:16px;border-radius:24px}
 .benefit{flex-direction:column;align-items:flex-start;gap:8px}.benefit .ico{width:40px;height:40px}.benefit .ico svg{width:18px;height:18px}
 .benefit b{font-size:14px}.benefit span{font-size:12px}
 .tabs{margin:20px 0 24px}
 .tabs button{padding:10px 16px;font-size:13px}
 .panel{gap:24px;border-radius:28px}
 .panel h3{font-size:24px}
 .panel .acts .btn{flex:1}
 .list{grid-template-columns:1fr;gap:10px}.list li{padding:11px 14px;font-size:14px}
 .steps{grid-template-columns:1fr 1fr;gap:12px;margin-top:24px}
 .step{padding:16px;border-radius:20px}.step p{font-size:13px!important}
 .cards{gap:14px}
 .card{padding:18px;display:grid;grid-template-columns:44px 1fr;column-gap:14px;align-items:start;border-radius:22px}
 .card .ico{width:44px;height:44px;margin:0;grid-row:span 2}.card .ico svg{width:20px;height:20px}
 .card h3{font-size:16px;margin:2px 0 4px}.card p{font-size:14px}
 .svc-card{display:flex;padding:20px}
 .groups{gap:14px}.group{padding:20px}
 .pills{gap:10px}.pill{padding:9px 15px;font-size:13.5px}
 .faq details{padding:2px 18px;border-radius:20px}.faq summary{padding:13px 0;font-size:15px}
 .quote-wrap{gap:24px;padding:20px;border-radius:28px}
 form{gap:12px}
 .f{padding:8px 16px}.f input,.f select,.f textarea{font-size:16px}
 .contact{margin-top:18px;gap:10px}.contact .ico{width:40px;height:40px}
 .fcols{grid-template-columns:1fr 1fr;gap:24px 16px;padding:22px}
 .fcols>div:first-child{grid-column:1/-1}
 .fcols>div:last-child{grid-column:1/-1}
 .foot{flex-direction:column;gap:6px;text-align:center;font-size:12px}
 .simple{min-height:50vh}
 .mbar{display:flex;gap:10px;position:fixed;left:12px;right:12px;bottom:12px;z-index:30;padding:8px;border-radius:999px}
 .mbar .btn{flex:1;min-height:48px}
 .mbar .qbtn{flex:0 0 48px;display:inline-flex}
}
@media(max-width:380px){.tiles{grid-template-columns:1fr 1fr}.hero h1,.ph1{font-size:32px}.steps{grid-template-columns:1fr}}
"""
open(f'{OUT}/assets/soft.css','w').write(css)
shutil.copy(os.path.join(HERE,'fonts','plus-jakarta-sans.woff2'), f'{OUT}/assets/plus-jakarta-sans.woff2')

# ---------- shared bits ----------
ARROW='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
hdr=src[src.index('<header>'):src.index('</header>')+9]
toggle=re.search(r'<button class="toggle.*?</button>', hdr, re.S).group(0)
qicon=re.search(r'<a href="#quote" class="btn qbtn".*?</a>', hdr, re.S).group(0)
qicon=qicon.replace('href="#quote"','href="/contact#quote"').replace('aria-label="Quote list"','aria-label="Your quote list"')
QSVG=re.search(r'<svg.*?</svg>', qicon, re.S).group(0)
menubtn=re.search(r'<button class="btn menu".*?</button>', hdr, re.S).group(0)
NAV=[('/', 'Home','Home'),('/printing-solutions','Printing','Printing Solutions'),('/managed-print-services','Managed Print','Managed Print Services'),('/document-management','Documents','Document Management'),('/it-solutions','IT Solutions','IT Solutions'),('/about','About','About Us'),('/contact','Contact','Contact Us')]
CATS=[('Printers','Printers'),('MFPs','Multifunction (MFP)'),('Scanners','Scanners'),('Toner & Ink','Toners &amp; Ink'),('Accessories','Accessories')]
def catlink(f): return '/?cat='+f.replace(' ','+').replace('&','%26')+'#shop'
def header(active, home):
    nav=''.join(f'<a href="{u}"{" class=\"on\" aria-current=\"page\"" if u==active else ""}>{s}</a>' for u,s,_ in NAV)
    mnav=''.join(f'<a href="{u}"{" aria-current=\"page\"" if u==active else ""}>{l}</a>' for u,_,l in NAV)
    cats=''.join(f'<a href="{"#shop" if home else catlink(f)}" class="up" data-f="{E(f)}">{l}</a>' for f,l in CATS)
    cats+=f'<a href="/managed-print-services" class="up">Managed Print</a><a href="/it-solutions" class="up">IT Solutions</a><a href="{"#finder" if home else "/#finder"}" class="up">Toner Finder</a>'
    return f'''<div class="strip"><span class="xm">Genuine &amp; compatible supplies · Business pricing on request · </span><b>Installation and support by our own technicians</b></div>
<header>
  <div class="w">
    <div class="bar up">
      <a href="/" class="brand" aria-label="Printec Technologies LLC, home"><img src="/mark.svg" alt="" width="38" height="38"><span><b>PRINTEC</b><small>TECHNOLOGIES LLC</small></span></a>
      <nav aria-label="Main">{nav}</nav>
      {toggle}
      {qicon}
      <a href="#quote" class="btn pri quote">Request a Quote</a>
      {menubtn}
    </div>
    <div class="cats" aria-label="Product categories">{cats}</div>
    <div class="mnav up" id="mnav">{mnav}</div>
  </div>
</header>'''

ic=lambda p:f'<span class="ico in"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{p}</svg></span>'
PHONE='<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>'
MAIL='<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'
PIN='<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>'
CHAT='<path d="M21 11.5a8.4 8.4 0 0 1-12.3 7.5L3 21l2-5.5A8.4 8.4 0 1 1 21 11.5z"/>'
CLOCK='<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'
def contact_items():
    out=[]
    if site['phone']: out.append(f'<li>{ic(PHONE)}<a href="tel:{E(re.sub(r"[^+0-9]","",site["phone"]))}">{E(site["phone"])}</a></li>')
    if site['whatsapp']: out.append(f'<li>{ic(CHAT)}<a href="https://wa.me/{re.sub(r"[^0-9]","",site["whatsapp"])}" rel="noopener">WhatsApp {E(site["whatsapp"])}</a></li>')
    if site['email']: out.append(f'<li>{ic(MAIL)}<a href="mailto:{E(site["email"])}">{E(site["email"])}</a></li>')
    if site['hours']: out.append(f'<li>{ic(CLOCK)}{E(site["hours"])}</li>')
    out.append(f'<li>{ic(PIN)}{E(site["address"])}</li>')
    return ''.join(out)

form_src=src[src.index('<form id="qf">'):src.index('</form>',src.index('<form id="qf">'))+7]
def quote_section(selected='', title='Tell us what you need.'):
    f=form_src
    key=site['web3formsKey']
    hidden=('<input type="hidden" name="subject" value="New quote request from printec.ae">'
            '<input type="hidden" name="from_name" value="printec.ae website">'
            '<input type="hidden" name="redirect" value="https://printec.ae/thank-you">'
            '<input type="hidden" name="quote_list" id="q-items" value="">'
            '<input type="checkbox" name="botcheck" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">')
    if key: hidden='<input type="hidden" name="access_key" value="'+E(key)+'">'+hidden
    attrs=f'id="qf" method="POST" data-key="{"1" if key else ""}" data-email="{E(site["email"])}"'+(' action="https://api.web3forms.com/submit"' if key else '')
    f=f.replace('<form id="qf">',f'<form {attrs}>\n          '+hidden)
    f=re.sub(r'<select id="q-service" name="service">.*?</select>', lambda m:'<select id="q-service" name="service">'+''.join(f'<option{" selected" if s["title"]==selected else ""}>{E(s["title"])}</option>' for s in services)+'<option>Other / not sure</option></select>', f, flags=re.S)
    f=f.replace('autocomplete="tel">','autocomplete="tel" required>')
    f=f.replace('Send request '+ARROW,'Send request '+ARROW)
    return f'''<section id="quote" style="padding-top:0">
    <div class="w">
      <div class="quote-wrap up">
        <div>
          <p class="eyebrow">Request a Quote</p>
          <h2 class="h2">{title}</h2>
          <p class="muted" style="margin-top:14px">Our team will come back with a clear proposal.</p>
          <ul class="contact">{contact_items()}</ul>
        </div>
        {f}
      </div>
    </div>
  </section>'''

def footer():
    prod=''.join(f'<li><a href="{catlink(f)}">{l}</a></li>' for f,l in CATS)+'<li><a href="/#finder">Toner Finder</a></li>'
    svc=''.join(f'<li><a href="/{s["slug"]}">{E(s["title"])}</a></li>' for s in services)
    return f'''<footer>
  <div class="w">
    <div class="fcols up">
      <div><a href="/" class="brand" style="margin-bottom:14px"><img src="/mark.svg" alt="" width="38" height="38"><span><b>PRINTEC</b><small>TECHNOLOGIES LLC</small></span></a><p class="muted" style="font-size:14px">Printers and supplies, managed print, document management and IT solutions for businesses across the UAE.</p>
        <ul class="contact" style="margin-top:18px;font-size:14px">{contact_items()}</ul></div>
      <div><h4>Products</h4><ul>{prod}</ul></div>
      <div><h4>Services</h4><ul>{svc}</ul></div>
      <div><h4>Company</h4><ul><li><a href="/about">About Us</a></li><li><a href="/contact">Contact Us</a></li><li><a href="/contact#quote">Request a Quote</a></li><li><a href="/#faq">FAQs</a></li></ul></div>
    </div>
    <div class="foot up"><span><b style="color:var(--ink);letter-spacing:2px">PRINTEC TECHNOLOGIES LLC</b></span><span>© 2026 · United Arab Emirates</span></div>
  </div>
</footer>'''

jsonld=json.dumps({'@context':'https://schema.org','@type':'LocalBusiness','name':site['name'],'url':site['url'],'logo':site['url']+'/logo.svg','description':site['description'],'areaServed':'AE','address':{'@type':'PostalAddress','addressCountry':'AE','streetAddress':site['address']},**({'telephone':site['phone']} if site['phone'] else {}),**({'email':site['email']} if site['email'] else {})})
def page(path, title, desc, body, active, home=False, extra_js='', noindex=False):
    full=f'{title} | Printec UAE' if title else f'{site["name"]} | Printing, Managed Print, Document Management & IT Solutions in UAE'
    canon=site['url']+('' if path=='/' else path)
    return f'''<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{E(full)}</title>
<meta name="description" content="{E(desc)}">
{'<meta name="robots" content="noindex">' if noindex else ''}
<link rel="canonical" href="{canon}">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="preload" href="/assets/plus-jakarta-sans.woff2" as="font" type="font/woff2" crossorigin>
<meta name="theme-color" content="#e4e8ee">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{E(site['name'])}">
<meta property="og:title" content="{E(full)}">
<meta property="og:description" content="{E(desc)}">
<meta property="og:url" content="{canon}">
<meta property="og:image" content="{site['url']}/og-image.png">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json">{jsonld}</script>
<script>try{{var m=localStorage.getItem('printec-mode');document.documentElement.dataset.mode=m||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}}catch(e){{}}</script>
<link rel="stylesheet" href="/assets/soft.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
{header(active, home)}
<main id="main">
{body}
</main>
{footer()}
<div class="mbar up" aria-label="Quick actions"><a href="#quote" class="btn pri">Request a Quote</a><a href="/contact#quote" class="btn qbtn" aria-label="Your quote list">{QSVG}<span class="badge"></span></a></div>
<script src="/assets/site.js"></script>
{extra_js}
</body>
</html>
'''

# ---------- site.js ----------
icon_line=re.search(r'^const icon=.*?;$', src, re.M).group(0)
icon_line=icon_line.replace("};", ",doc:'<path d=\"M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z\"/><path d=\"M14 3v6h6M8 13h8M8 17h5\"/>',net:'<rect x=\"9\" y=\"3\" width=\"6\" height=\"5\" rx=\"1\"/><rect x=\"3\" y=\"16\" width=\"6\" height=\"5\" rx=\"1\"/><rect x=\"15\" y=\"16\" width=\"6\" height=\"5\" rx=\"1\"/><path d=\"M12 8v4M6 16v-4h12v4\"/>',cloud:'<path d=\"M17.5 19H7a5 5 0 1 1 1-9.9A6 6 0 0 1 19.5 11 4 4 0 0 1 17.5 19z\"/>',chart:'<path d=\"M4 20V10M10 20V4M16 20v-7M22 20H2\"/>',search:'<circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m21 21-4.3-4.3\"/>',flow:'<circle cx=\"6\" cy=\"6\" r=\"3\"/><circle cx=\"18\" cy=\"18\" r=\"3\"/><path d=\"M9 6h5a4 4 0 0 1 4 4v5\"/>',eye:'<path d=\"M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/>'};")
sitejs=r"""var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})};
"""+icon_line.replace('const icon=','var icon=')+r"""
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
"""
open(f'{OUT}/assets/site.js','w').write(sitejs)

# ---------- home ----------
main=src[src.index('<main id="top">')+len('<main id="top">'):src.index('</main>')]
main=re.sub(r'\s*<h2 class="h2" style="font-size:30px;margin:64px 0 4px">Technology partners</h2>\s*<div class="partners">.*?</div></div>','',main,flags=re.S)
main=re.sub(r'<section id="quote".*?</section>', lambda m: quote_section(), main, flags=re.S)
main=main.replace('<img src="mark.svg" alt="Printec mark">','<img src="/mark.svg" alt="Printec mark" width="200" height="200">')
main=main.replace('<p class="sample" style="margin-top:20px">Sample product names for the design. Real models and stock will be added from Printec’s catalogue.</p>','')
assert 'Partner logo' not in main
js=src[src.index('<script>\n{')+10:src.index('}\n</script>\n<script type="module">')]
def cut(pat):
    global js
    n=len(js); js=re.sub(pat,'',js,flags=re.M|re.S); assert len(js)<n, pat
cut(r"^const esc=.*?\n"); cut(r"^const icon=.*?\n"); cut(r"^const svg=.*?\n")
cut(r"^const root=.*?^mnav\.addEventListener.*?\n")
cut(r"^document\.getElementById\('qf'\).*?\n")
cut(r"^const saveQ=.*?\n"); cut(r"^const renderQ=.*?\n.*?\n"); cut(r"^document\.getElementById\('qitems'\).*?\n")
cut(r"^document\.getElementById\('sub'\).*?\n"); cut(r"^try\{Q=JSON.*?\n")
js=js.replace("let filt='All',Q=[];","let filt=new URLSearchParams(location.search).get('cat')||'All';if(!CATS.includes(filt))filt='All';")
js=js.replace("go(0);start();renderQ();renderP();","go(0);start();renderP();window.renderP=renderP;")
js=js.replace("const renderP=","var renderP=")
# guides -> service pages
js=js.replace("<a href=\"#quote\">Read guide →</a>","<a href=\"${u}\">Learn more →</a>")
js=re.sub(r"\.map\(\(\[k,t,d\]\)=>", ".map(([k,t,d],n)=>{const u=['/printing-solutions','/printing-solutions','/managed-print-services'][n];return ", js)
js=js.replace("Learn more →</a></div>`).join('')","Learn more →</a></div>`}).join('')")
# tabs: add details link
slugs=json.dumps([s['slug'] for s in services])
js=js.replace('<a href="#quote" class="btn pri" style="margin-top:28px">Get a quote</a>', '<div class="acts"><a href="/${SL_[n]}" class="btn pri">View details</a><a href="#quote" class="btn">Get a quote</a></div>')
js="const SL_="+slugs+";\n"+js
js=js.replace("'#services'],b:","'/managed-print-services'],b:") if False else js
assert 'Read guide' not in js and 'Get a quote</a></div>' in js
home_js='<script>\n{\n'+js+'}\n</script>'
pages={}
pages['index.html']=page('/', '', site['description'], main, '/', home=True, extra_js=home_js)

# ---------- service pages ----------
KW=[('scan','scan'),('digiti','scan'),('toner','drop'),('ink','drop'),('consumable','drop'),('accessor','box'),('suppl','box'),('install','tool'),('maint','tool'),('support','tool'),('amc','tool'),('cctv','eye'),('surveil','eye'),('secur','shield'),('access','shield'),('backup','shield'),('cost','coin'),('leas','coin'),('rental','coin'),('cloud','cloud'),('host','cloud'),('web','link'),('network','net'),('cabling','net'),('server','net'),('monitor','chart'),('report','chart'),('optimi','chart'),('retriev','search'),('search','search'),('index','search'),('workflow','flow'),('automat','flow'),('fleet','print'),('print','print'),('mfp','print'),('archiv','doc'),('record','doc'),('document','doc'),('hardware','box'),('consult','user')]
def pick(t):
    t=t.lower()
    for k,v in KW:
        if k in t: return v
    return 'doc'
mps_steps=re.search(r'<div class="steps">.*?</div>\s*</div>\s*</section>', main, re.S).group(0)
mps_steps=mps_steps[:mps_steps.index('<div class="steps">')]+mps_steps[mps_steps.index('<div class="steps">'):]
steps_html=re.search(r'<div class="steps">(?:(?!</section>).)*?</div>\s*(?=</div>\s*</section>)', main, re.S).group(0)
for s in services:
    others=[o for o in services if o['slug']!=s['slug']]
    items=''.join(f'<div class="card up">{ic(icon_path) if False else ""}<span class="ico in">ICON:{pick(i["title"])}</span><h3>{E(i["title"])}</h3><p>{E(i["text"])}</p></div>' for i in s['items'])
    body=f'''<div class="w hero phero">
    <div>
      <p class="eyebrow">Service {s["number"]}</p>
      <h1 class="ph1">{E(s["title"])}</h1>
      <p class="ptag">{E(s["tagline"])}</p>
      <p class="lead">{E(s["intro"])}</p>
      <div class="ctas"><a href="#quote" class="btn pri">Request a Quote {ARROW}</a><a href="#included" class="btn">What’s included</a></div>
    </div>
    <div class="stage up">
      <div class="ring up">
        <svg class="arc" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96"/></svg>
        <div class="core in"><span class="num" aria-hidden="true">{s["number"]}</span></div>
      </div>
      <div class="chip up c1">{E(s["navTitle"])}<i>Printec Technologies LLC</i></div>
      <div class="chip up c2">In-house technicians<i>Install · Maintain · Support</i></div>
    </div>
  </div>
  <section id="included">
    <div class="w">
      <p class="eyebrow">What’s included</p>
      <h2 class="h2" style="margin-bottom:36px">{E(s["summary"])}</h2>
      <div class="cards">{items}</div>
    </div>
  </section>'''
    if s.get('groups'):
        g=''.join(f'<div class="group up"><h3>{E(x["title"])}</h3><ul class="list">'+''.join(f'<li class="in">{E(i)}</li>' for i in x['items'])+'</ul></div>' for x in s['groups'])
        body+=f'''
  <section style="padding-top:0">
    <div class="w">
      <p class="eyebrow">At a glance</p>
      <h2 class="h2" style="margin-bottom:36px">Three areas, one IT partner</h2>
      <div class="groups">{g}</div>
    </div>
  </section>'''
    if s['slug']=='managed-print-services':
        body+=f'''
  <section style="padding-top:0">
    <div class="w">
      <p class="eyebrow">How it works</p>
      <h2 class="h2">From assessment to ongoing savings</h2>
      {steps_html}
    </div>
  </section>'''
    oc=''.join(f'<a href="/{o["slug"]}" class="card up svc-card"><span class="n">{o["number"]}</span><h3>{E(o["title"])}</h3><p>{E(o["summary"])}</p><span class="more">View service →</span></a>' for o in others)
    body+=f'''
  <section style="padding-top:0">
    <div class="w">
      <p class="eyebrow">Other services</p>
      <h2 class="h2" style="margin-bottom:36px">More from Printec</h2>
      <div class="cards">{oc}</div>
    </div>
  </section>
  {quote_section(s["title"], "Get a quote for " + s["title"] + ".")}'''
    pages[s['slug']+'.html']=page('/'+s['slug'], s['title'], s['summary']+' '+s['tagline'], body, '/'+s['slug'])

# ---------- about ----------
industries=re.search(r"\['Corporate offices'.*?\]", src).group(0)
ind_html=''.join(f'<span class="pill up">{E(x)}</span>' for x in json.loads(industries.replace("'",'"')))
svc_cards=''.join(f'<a href="/{o["slug"]}" class="card up svc-card"><span class="n">{o["number"]}</span><h3>{E(o["title"])}</h3><p>{E(o["summary"])}</p><span class="more">View service →</span></a>' for o in services)
about=f'''<div class="w hero phero">
    <div>
      <p class="eyebrow">About Printec</p>
      <h1 class="ph1">A single, dependable partner for print, documents and IT.</h1>
      <p class="lead">Printec Technologies LLC helps UAE businesses buy, run and support the technology behind their daily work. We began as a specialist in printing supplies, known as a pioneer of compatible toner, and grew into a full provider of managed print, document management and IT services.</p>
      <div class="ctas"><a href="#quote" class="btn pri">Request a Quote {ARROW}</a><a href="#what" class="btn">What we do</a></div>
    </div>
    <div class="stage up">
      <div class="ring up">
        <svg class="arc" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96"/></svg>
        <div class="core in"><img src="/mark.svg" alt="Printec mark" width="200" height="200"></div>
      </div>
      <div class="chip up c1">Pioneer of Compatible Toner<i>Genuine and compatible supplies</i></div>
      <div class="chip up c2">Based in the UAE<i>Serving businesses nationwide</i></div>
    </div>
  </div>
  <section>
    <div class="w">
      <p class="eyebrow">How we work</p>
      <h2 class="h2" style="margin-bottom:36px">Clear advice, delivered and supported</h2>
      <div class="cards">
        <div class="card up"><span class="ico in">ICON:search</span><h3>We start by listening</h3><p>Every engagement begins with understanding your offices, volumes, systems and budget.</p></div>
        <div class="card up"><span class="ico in">ICON:doc</span><h3>We recommend, then deliver</h3><p>Clear proposals, professional installation and a handover your team can rely on.</p></div>
        <div class="card up"><span class="ico in">ICON:shield</span><h3>We stay accountable</h3><p>Our own technicians support what we supply, under plans with transparent pricing.</p></div>
      </div>
    </div>
  </section>
  <section id="what" style="padding-top:0">
    <div class="w">
      <p class="eyebrow">What we do</p>
      <h2 class="h2" style="margin-bottom:36px">Four service lines. One team.</h2>
      <div class="cards">{svc_cards}</div>
      <h2 class="h2" style="font-size:30px;margin:72px 0 24px">Industries we serve</h2>
      <div class="pills">{ind_html}</div>
    </div>
  </section>
  {quote_section()}'''
pages['about.html']=page('/about','About Us','Printec Technologies LLC is a UAE provider of printing solutions, managed print services, document management and IT solutions.',about,'/about')

contact=f'''<section style="padding-bottom:56px">
    <div class="w">
      <p class="eyebrow">Contact Us</p>
      <h1 class="ph1" style="max-width:900px">Tell us what you need. We will reply with a clear proposal.</h1>
    </div>
  </section>
  {quote_section('', 'Let’s talk about your business.')}'''
pages['contact.html']=page('/contact','Contact Us','Contact Printec Technologies LLC for printers, toners, managed print, document management and IT solutions in the UAE. Request a quote online.',contact,'/contact')
pages['thank-you.html']=page('/thank-you','Thank you','Your request has been received.',f'''<section class="simple"><div class="w"><p class="eyebrow">Request received</p><h1>Thank you. Our team will contact you shortly.</h1><a href="/" class="btn pri" style="margin-top:32px">Back to home {ARROW}</a></div></section>''','',noindex=True,extra_js="<script>try{localStorage.setItem('printec-quote','[]')}catch(e){}Q=[];renderQ();</script>")
pages['404.html']=page('/404','Page not found','This page could not be found.',f'''<section class="simple"><div class="w"><p class="eyebrow">404</p><h1>This page could not be found.</h1><div class="ctas"><a href="/" class="btn pri">Go to home {ARROW}</a><a href="/contact" class="btn">Contact us</a></div></div></section>''','',noindex=True)

for name,h in pages.items():
    h=re.sub(r'ICON:(\w+)</span>', lambda m:f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{ICONS[m.group(1)]}</svg></span>', h) if False else h
    pages[name]=h
# resolve ICON: placeholders using icon map from js
icons=dict(re.findall(r"(\w+):'(.*?)'", icon_line[icon_line.index('{')+1:]))
for name,h in pages.items():
    h=re.sub(r'ICON:(\w+)', lambda m:f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{icons[m.group(1)]}</svg>', h)
    h=h.replace('\\"','"')
    import hashlib
    for a in ['soft.css','site.js']:
        v=hashlib.md5(open(f'{OUT}/assets/{a}','rb').read()).hexdigest()[:8]
        h=h.replace(f'/assets/{a}"',f'/assets/{a}?v={v}"')
    open(f'{OUT}/{name}','w').write(h)

# ---------- static files ----------
for f in ['favicon.svg','logo.svg','logo-white.svg','mark.svg','mark-white.svg','og-image.png','.htaccess']:
    shutil.copy(f'{REPO}/public/{f}', f'{OUT}/{f}')
open(f'{OUT}/robots.txt','w').write('User-agent: *\nAllow: /\nDisallow: /thank-you\n\nSitemap: https://printec.ae/sitemap.xml\n')
urls=['/','/'+'','/about','/contact']+['/'+s['slug'] for s in services]
urls=list(dict.fromkeys(['/']+['/'+s['slug'] for s in services]+['/about','/contact']))
open(f'{OUT}/sitemap.xml','w').write('<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'+''.join(f'  <url><loc>{site["url"]}{"" if u=="/" else u}</loc></url>\n' for u in urls)+'</urlset>\n')
print(sorted(os.listdir(OUT)))
