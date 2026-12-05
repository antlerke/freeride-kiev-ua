/* Фільтр розділів на сторінці галереї.
   Нічого не вантажить — просто ховає те, що не підходить. */
(function () {
  'use strict';

  var pills = document.querySelector('.gl-pills');
  if (!pills) return;

  var items = [].slice.call(document.querySelectorAll('[data-tag]'));

  pills.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-tag]');
    if (!b) return;

    var tag = b.getAttribute('data-tag');
    [].forEach.call(pills.querySelectorAll('.pill-btn'), function (p) {
      p.classList.toggle('is-on', p === b);
    });

    items.forEach(function (el) {
      el.hidden = tag !== '' && el.getAttribute('data-tag') !== tag;
    });

    /* Перша картка добірки велика. Якщо вона сховалася, великою має
       стати перша з видимих — інакше в сітці лишається дірка. */
    var feat = [].slice.call(document.querySelectorAll('.gl-feat .gl-item'));
    var first = true;
    feat.forEach(function (el) {
      var lead = !el.hidden && first;
      el.classList.toggle('is-lead', lead);
      if (lead) first = false;
    });
  });
})();

/* Перегляд альбому.

   Знімки лежать у <script type="application/json"> поряд із плиткою:
   сторінка не тягне жодного зайвого байта, доки альбом не відкрили,
   і не потрібен ні запит до сервера, ні бібліотека. */
(function () {
  'use strict';

  var view = document.getElementById('gl-view');
  if (!view) return;

  var src = document.getElementById('gl-albums-data');
  var data = {};
  try { data = JSON.parse(src.textContent); } catch (e) { return; }

  var shots = [], at = 0, opener = null;

  function render() {
    var s = shots[at];
    view.innerHTML =
      '<div class="gl-view-bar">' +
        '<b class="gl-view-t"></b>' +
        '<s class="gl-view-n"></s>' +
        '<button class="gl-view-x" type="button" aria-label="Закрити">\u00d7</button>' +
      '</div>' +
      '<button class="gl-view-nav gl-view-prev" type="button" aria-label="Попередній знімок">\u2039</button>' +
      '<img class="gl-view-img" alt="">' +
      '<button class="gl-view-nav gl-view-next" type="button" aria-label="Наступний знімок">\u203a</button>';
    view.querySelector('.gl-view-t').textContent = view.getAttribute('data-title') || '';
    paint();
  }

  function paint() {
    var s = shots[at];
    var img = view.querySelector('.gl-view-img');
    img.src = s.src;
    img.alt = s.alt || '';
    if (s.w && s.h) { img.width = s.w; img.height = s.h; }
    view.querySelector('.gl-view-n').textContent = (at + 1) + ' / ' + shots.length;
    var one = shots.length < 2;
    view.querySelector('.gl-view-prev').hidden = one;
    view.querySelector('.gl-view-next').hidden = one;
    /* Наступний кадр підвантажується заздалегідь: інакше при кожному
       натисканні стрілки картинка на мить зникає. */
    if (!one) {
      var nxt = new Image();
      nxt.src = shots[(at + 1) % shots.length].src;
    }
  }

  function open(key, btn) {
    var a = data[key];
    if (!a || !a.shots.length) return;
    shots = a.shots; at = 0; opener = btn;
    view.setAttribute('data-title', a.title || '');
    view.hidden = false;
    view.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('gl-locked');
    render();
    view.querySelector('.gl-view-x').focus();
  }

  function close() {
    view.hidden = true;
    view.setAttribute('aria-hidden', 'true');
    view.innerHTML = '';
    document.documentElement.classList.remove('gl-locked');
    if (opener) { opener.focus(); opener = null; }
  }

  function step(d) {
    at = (at + d + shots.length) % shots.length;
    paint();
  }

  document.addEventListener('click', function (e) {
    var tile = e.target.closest('.gl-album[data-album]');
    if (tile) { open(tile.getAttribute('data-album'), tile); return; }
    if (view.hidden) return;
    if (e.target.closest('.gl-view-x') || e.target === view) { close(); return; }
    if (e.target.closest('.gl-view-prev')) { step(-1); return; }
    if (e.target.closest('.gl-view-next')) { step(1); }
  });

  document.addEventListener('keydown', function (e) {
    if (view.hidden) return;
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowLeft') { step(-1); }
    else if (e.key === 'ArrowRight') { step(1); }
  });

  /* Гортання пальцем: на телефоні стрілки дрібні, а свайп очікуваний. */
  var x0 = null;
  view.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  view.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    x0 = null;
    if (Math.abs(dx) > 40) { step(dx < 0 ? 1 : -1); }
  }, { passive: true });
})();
