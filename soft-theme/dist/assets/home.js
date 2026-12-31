// Home page: slides, product filter, quote list buttons, toner finder and service tabs.
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var all = function (sel, root) { return [].slice.call((root || document).querySelectorAll(sel)); };

  // Slides
  var slides = all('#slide .slide'), photos = all('.slide-photo'), stage = document.querySelector('.visual .stage'), cur = 0, timer = null;
  var dots = document.createElement('div');
  dots.className = 'dots slide-dots';
  function go(k) {
    cur = (k + slides.length) % slides.length;
    slides.forEach(function (s, i) { s.hidden = i !== cur; });
    var hasPhoto = false;
    photos.forEach(function (p) { p.hidden = +p.dataset.n !== cur; if (!p.hidden) hasPhoto = true; });
    if (stage) stage.hidden = hasPhoto;
    all('button', dots).forEach(function (d, i) { d.classList.toggle('a', i === cur); });
  }
  if (slides.length) {
    if (slides.length > 1) {
      slides.forEach(function (_, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', 'Slide ' + (i + 1));
        b.addEventListener('click', function () { go(i); stop(); });
        dots.appendChild(b);
      });
      document.querySelector('.slide-ctrl').appendChild(dots);
      $('prev').addEventListener('click', function () { go(cur - 1); stop(); });
      $('next').addEventListener('click', function () { go(cur + 1); stop(); });
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { go(cur + 1); }, 7000);
    }
    go(0);
  }
  function stop() { clearInterval(timer); }

  // Products
  var filters = $('filters'), prods = $('prods');
  function filter(f) {
    if (!filters) return;
    if (!all('button', filters).some(function (b) { return b.dataset.f === f; })) f = '';
    var shown = 0;
    all('button', filters).forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.f === f); });
    all('.prod', prods).forEach(function (p) { p.hidden = f !== '' && p.dataset.c !== f; if (!p.hidden) shown++; });
    $('noprods').hidden = shown > 0;
  }
  window.renderP = function () {
    all('#prods button[data-n]').forEach(function (b) {
      var on = Q.indexOf(b.dataset.n) >= 0;
      b.classList.toggle('added', on);
      b.textContent = on ? '✓ Added' : 'Add to quote';
    });
  };
  if (filters) {
    filters.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) filter(b.dataset.f); });
    prods.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-n]');
      if (!b) return;
      var k = Q.indexOf(b.dataset.n);
      if (k >= 0) Q.splice(k, 1); else Q.push(b.dataset.n);
      saveQ();
    });
    all('.cats a[data-f], #tiles a[data-f]').forEach(function (a) { a.addEventListener('click', function () { filter(a.dataset.f); }); });
    filter(new URLSearchParams(location.search).get('cat') || '');
    window.renderP();
  }

  // Toner finder
  $('ff').addEventListener('submit', function (e) {
    e.preventDefault();
    var m = $('f-model').value.trim();
    if (!m) return;
    var item = 'Toner for ' + $('f-brand').value + ' ' + m;
    if (Q.indexOf(item) < 0) Q.push(item);
    saveQ();
    $('fnote').textContent = 'Added to your quote list.';
    $('f-model').value = '';
  });

  // Service tabs
  var tabs = $('tabs');
  if (!tabs) return;
  var btns = all('button', tabs);
  function show(n) {
    btns.forEach(function (b, k) {
      b.setAttribute('aria-selected', k === n);
      b.tabIndex = k === n ? 0 : -1;
      $('p' + k).hidden = k !== n;
    });
  }
  tabs.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) show(btns.indexOf(b)); });
  tabs.addEventListener('keydown', function (e) {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    var n = (btns.indexOf(document.activeElement) + (e.key === 'ArrowRight' ? 1 : btns.length - 1)) % btns.length;
    show(n);
    btns[n].focus();
  });
})();
