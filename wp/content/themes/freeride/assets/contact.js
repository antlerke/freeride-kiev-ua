/* FreeRide — віджет звʼязку. На вузькому екрані рейка згортається
   в одну кнопку, щоб не перекривати контент. Без залежностей. */
(function () {
  'use strict';

  var box = document.getElementById('callme');
  if (!box) return;
  var btn = box.querySelector('.callme-toggle');
  var list = document.getElementById('callme-list');
  if (!btn || !list) return;

  var mq = window.matchMedia('(max-width: 1379px)');

  function open() {
    box.classList.add('open');
    btn.setAttribute('aria-expanded', 'true');
    document.addEventListener('keydown', onKey);
    document.addEventListener('click', onOutside, true);
  }

  function close(returnFocus) {
    box.classList.remove('open');
    btn.setAttribute('aria-expanded', 'false');
    document.removeEventListener('keydown', onKey);
    document.removeEventListener('click', onOutside, true);
    if (returnFocus) btn.focus();
  }

  function onKey(e) {
    if (e.key === 'Escape' || e.key === 'Esc') close(true);
  }

  function onOutside(e) {
    if (!box.contains(e.target)) close(false);
  }

  btn.addEventListener('click', function () {
    box.classList.contains('open') ? close(false) : open();
  });

  /* Перехід у месенджер має згорнути рейку: інакше, повернувшись
     у вкладку, користувач застане її розкритою поверх сторінки */
  list.addEventListener('click', function (e) {
    if (e.target.closest('a')) close(false);
  });

  /* На широкому екрані рейка розкрита завжди — знімаємо стан */
  function sync() { if (!mq.matches) close(false); }
  if (mq.addEventListener) mq.addEventListener('change', sync);
  else if (mq.addListener) mq.addListener(sync);
})();

/* Телефон на сторінці контактів.

   На телефоні посилання tel: відкриває набір — там усе гаразд. На
   компʼютері воно не робить нічого видимого, і картка зі стрілкою
   виглядає зламаною: натиснув — і тиша. Тому там, де є миша,
   перехоплюємо клік і кладемо номер у буфер: саме це з ним і хочуть
   зробити, щоб набрати з телефона чи переслати.

   Нічого не вийшло — лишаємо tel: як було: гірше точно не стане. */
(function () {
  'use strict';

  var card = document.querySelector('.qcon-card.is-tel');
  if (!card) return;

  var hint = card.querySelector('.qcon-copy');
  if (!hint || !navigator.clipboard) return;
  if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  var idle = hint.textContent;
  var timer = null;

  card.addEventListener('click', function (e) {
    e.preventDefault();
    navigator.clipboard.writeText(card.getAttribute('href').replace(/^tel:/, '')).then(function () {
      card.classList.add('is-done');
      hint.textContent = 'Скопійовано';
      clearTimeout(timer);
      timer = setTimeout(function () {
        card.classList.remove('is-done');
        hint.textContent = idle;
      }, 2000);
    });
  });
})();
