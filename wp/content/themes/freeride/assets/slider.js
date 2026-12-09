/* Слайдер фотографій.

   Доріжка гортається сама — це звичайний скрол зі snap. Скрипт лише
   додає те, чого скрол не дає: стрілки, крапки й підсвічування
   поточного кадру. Тому він не будує розмітку й нічого не ховає
   назавжди: без нього слайдер просто гортають пальцем.

   Положення читаємо зі scrollLeft, а не памʼятаємо в змінній: людина
   може гортнути сама, і власна памʼять скрипта одразу розійшлася б
   із тим, що насправді на екрані. */
(function () {
  'use strict';

  var slides = document.querySelectorAll('[data-pslide]');
  if (!slides.length) return;

  var still = window.matchMedia('(prefers-reduced-motion: reduce)');

  Array.prototype.forEach.call(slides, function (box) {
    var track = box.querySelector('.pslide-track');
    var items = box.querySelectorAll('.pslide-item');
    var prev = box.querySelector('.pslide-prev');
    var next = box.querySelector('.pslide-next');
    var dots = box.querySelectorAll('.pslide-dots button');
    if (!track || items.length < 2) return;

    /* Кнопки лежать у розмітці схованими: без скрипта вони нічого не
       роблять, і показувати їх було б обіцянкою, якої ніхто не стримає. */
    if (prev) prev.hidden = false;
    if (next) next.hidden = false;

    function at() {
      var w = items[0].offsetWidth || 1;
      return Math.round(track.scrollLeft / w);
    }

    function go(i) {
      var max = items.length - 1;
      i = i < 0 ? 0 : (i > max ? max : i);
      track.scrollTo({
        left: i * (items[0].offsetWidth || 0),
        behavior: still.matches ? 'auto' : 'smooth'
      });
    }

    function paint() {
      var i = at();
      Array.prototype.forEach.call(dots, function (d, n) {
        if (n === i) { d.setAttribute('aria-current', 'true'); }
        else { d.removeAttribute('aria-current'); }
      });
      /* Кінці доріжки: кнопка лишається на місці, але гасне й не
         натискається — зникаючі стрілки смикали б розкладку. */
      if (prev) prev.disabled = i <= 0;
      if (next) next.disabled = i >= items.length - 1;
    }

    if (prev) prev.addEventListener('click', function () { go(at() - 1); });
    if (next) next.addEventListener('click', function () { go(at() + 1); });

    Array.prototype.forEach.call(dots, function (d) {
      d.addEventListener('click', function () { go(+d.getAttribute('data-go') || 0); });
    });

    /* Стрілки клавіатури — коли фокус на самій доріжці. Браузер і так
       прокрутить її, але не на рівно один кадр: snap доводить до
       найближчого, і довгий кадр можна «застрягнути» посередині. */
    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(at() - 1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(at() + 1); }
    });

    var tick = 0;
    track.addEventListener('scroll', function () {
      if (tick) return;
      tick = requestAnimationFrame(function () { tick = 0; paint(); });
    }, { passive: true });

    /* Ширина кадру змінюється разом із вікном, а scrollLeft лишається
       старим — без цього після повороту телефона доріжка зупиняється
       між двома кадрами. */
    if (window.ResizeObserver) {
      var w = items[0].offsetWidth;
      new ResizeObserver(function () {
        if (items[0].offsetWidth === w) return;
        var i = Math.round(track.scrollLeft / (w || 1));
        w = items[0].offsetWidth;
        track.scrollLeft = i * w;
        paint();
      }).observe(track);
    }

    paint();
  });
})();
