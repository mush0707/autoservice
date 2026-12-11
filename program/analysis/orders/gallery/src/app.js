/* AS-005 (TR-692's page) — draws the examples' cards and keeps the choice in the link as a plain name: #pick-7-like-1-2 (one chosen by
   «Ընտրել», several marked «Դուր է գալիս»), also in the browser. A picture that does not load gives way to its link. */
(function () {
  'use strict';
  var EX = window.AS_EXAMPLES, KEY = 'as005.pick';
  var S = {pick: 0, like: []};
  function $(s) { return document.querySelector(s); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); }
  function host(u) { try { return new URL(u).hostname.replace(/^www\./, ''); } catch (e) { return u; } }
  function byId(id) { return EX.filter(function (e) { return e.id === id; })[0]; }

  function card(e) {
    var pics = e.pics.length ? '<div class="pics">' + e.pics.map(function (p) {
      return '<figure class="pic"><a class="im" href="' + esc(p.u) + '" target="_blank" rel="noopener noreferrer"><img src="' + esc(p.u) + '" alt="' + esc(e.name + ' — ' + p.c) + '" loading="lazy" referrerpolicy="no-referrer"></a>' +
        '<figcaption>' + esc(p.c) + ' · <a href="' + esc(p.u) + '" target="_blank" rel="noopener noreferrer"><span class="miss">նկարն այստեղ չի բացվում՝ </span>բացել նկարը (' + esc(host(p.u)) + ')</a></figcaption></figure>';
    }).join('') + '</div>' : '<p class="none">Նկար այստեղ ցույց տալ չի լինում․ տես աղբյուրի էջում։</p>';
    return '<article class="ex" id="ex-' + e.id + '">' +
      '<div><h3>' + e.id + ' · ' + esc(e.name) + '</h3><div class="meta"><span>' + esc(e.kind) + '</span>' +
        (e.rec ? '<span class="chip rec">խորհուրդ եմ տալիս</span>' : '') + (e.gpt ? '<span class="chip gpt">ChatGPT</span>' : '') + '</div></div>' +
      pics +
      '<dl class="lines"><dt class="g">Լավ է</dt><dd>' + esc(e.good) + '</dd><dt class="b">Չի սազում</dt><dd>' + esc(e.bad) + '</dd></dl>' +
      '<div class="srcs"><span>Աղբյուր՝ <a href="' + esc(e.src) + '" target="_blank" rel="noopener noreferrer">' + esc(e.src) + '</a></span>' +
        (e.src2 ? '<span>Նաև՝ <a href="' + esc(e.src2) + '" target="_blank" rel="noopener noreferrer">' + esc(e.src2) + '</a></span>' : '') + '</div>' +
      '<div class="acts"><label class="pick"><input type="radio" name="pick" id="pick-' + e.id + '" value="' + e.id + '"><span>Ընտրել</span></label>' +
        '<label class="like"><input type="checkbox" id="like-' + e.id + '" value="' + e.id + '"><span>Դուր է գալիս</span></label></div>' +
      '</article>';
  }

  function code() { return (S.pick ? 'pick-' + S.pick : 'pick-0') + (S.like.length ? '-like-' + S.like.join('-') : ''); }
  function parse(str) {
    var m = /^#?pick-(\d+)(?:-like-([\d-]+))?$/.exec(String(str || ''));
    if (!m) return null;
    var ok = function (n) { return !!byId(n); };
    return {pick: ok(+m[1]) ? +m[1] : 0, like: (m[2] ? m[2].split('-').map(Number) : []).filter(ok).filter(function (n, i, a) { return a.indexOf(n) === i; })};
  }
  function save() {
    var c = code();
    try { history.replaceState(null, '', '#' + c); } catch (e) { try { location.hash = c; } catch (e2) { /* a frame that keeps its link */ } }
    try { localStorage.setItem(KEY, c); } catch (e) { /* no storage: the link alone keeps it */ }
  }
  function paint() {
    EX.forEach(function (e) {
      $('#pick-' + e.id).checked = S.pick === e.id;
      $('#like-' + e.id).checked = S.like.indexOf(e.id) >= 0;
      $('#ex-' + e.id).classList.toggle('picked', S.pick === e.id);
    });
    var names = function (ids) { return ids.map(function (i) { return i + ' · ' + byId(i).name; }).join(', '); };
    $('#now').innerHTML = '<b>Ընտրված է՝</b> ' + (S.pick ? esc(names([S.pick])) : 'դեռ ոչ մեկը') +
      ' &nbsp;·&nbsp; <b>Դուր է գալիս՝</b> ' + (S.like.length ? esc(names(S.like)) : 'դեռ ոչ մեկը');
  }

  $('#gal').innerHTML = EX.map(card).join('');
  // a picture its source (or this page's host) refuses gives way to its link
  Array.prototype.forEach.call(document.querySelectorAll('.pic img'), function (im) {
    var off = function () { im.closest('.pic').classList.add('off'); };
    im.addEventListener('error', off);
    if (im.complete && !im.naturalWidth && im.currentSrc) off();
  });
  $('#gal').addEventListener('change', function (ev) {
    var t = ev.target, id = +t.value;
    if (t.name === 'pick') S.pick = id;
    else { S.like = S.like.filter(function (n) { return n !== id; }); if (t.checked) S.like.push(id); S.like.sort(function (a, b) { return a - b; }); }
    save(); paint();
  });
  window.addEventListener('hashchange', function () {
    if (location.hash.replace(/^#/, '') === code()) return;
    var o = parse(location.hash); if (o) { S = o; paint(); }   // «#ex-7» (a recommended one's link) only scrolls
  });
  var o = parse(location.hash);
  if (!o) { try { o = parse(localStorage.getItem(KEY)); } catch (e) { o = null; } }
  if (o) S = o;
  paint();
  window.AS_PAGE = {state: function () { return S; }, code: code};
})();
