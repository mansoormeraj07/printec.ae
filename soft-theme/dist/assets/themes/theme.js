// Product search in the Shop Style header.
(function () {
  var input = document.getElementById('sq'), prods = document.getElementById('prods');
  if (!input || !prods) return;
  function search() {
    var words = input.value.trim().toLowerCase().split(/\s+/), shown = 0;
    document.querySelectorAll('#filters button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.f === ''); });
    prods.querySelectorAll('.prod').forEach(function (p) {
      var text = p.dataset.s.toLowerCase();
      // "printers" also finds "printer"
      p.hidden = !words.every(function (w) { return text.indexOf(w.length > 3 ? w.replace(/s$/, '') : w) >= 0; });
      if (!p.hidden) shown++;
    });
    document.getElementById('noprods').hidden = shown > 0;
  }
  input.addEventListener('input', search);
  document.getElementById('sf').addEventListener('submit', function (e) {
    e.preventDefault();
    document.getElementById('shop').scrollIntoView();
  });
  document.addEventListener('click', function (e) { if (e.target.closest('[data-f]')) input.value = ''; });
  var q = new URLSearchParams(location.search).get('q');
  if (q) { input.value = q; search(); document.getElementById('shop').scrollIntoView(); }
})();
