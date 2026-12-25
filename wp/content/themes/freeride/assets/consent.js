/* Згода на сторонні сервіси.

   Рішення людини живе в кукі `fr_consent` — не в localStorage: кукі
   читає і сервер, і скрипт лічильників, який стоїть у <head> раніше
   за цей файл.

   Тут три роботи: показати смужку тому, хто ще не вирішив; запамʼятати
   відповідь; сказати решті сторінки, що рішення змінилося. Самі
   лічильники вмикає не цей файл, а той, що їх і друкує: так рішення
   діє одразу, без перезавантаження. */
(function () {
  'use strict';

  var NAME = 'fr_consent';
  var DAYS = 180;   // пів року, далі питаємо знову

  function read() {
    var m = document.cookie.match(/(?:^|;\s*)fr_consent=(yes|no)(?:;|$)/);
    return m ? m[1] : '';
  }

  function write(v) {
    var d = new Date();
    d.setTime(d.getTime() + DAYS * 864e5);
    document.cookie = NAME + '=' + v + ';expires=' + d.toUTCString() +
      ';path=/;SameSite=Lax' + ('https:' === location.protocol ? ';Secure' : '');
  }

  /* Решта сторінки питає про згоду через це, а не лізе в кукі сама. */
  window.frConsent = read;

  function announce(v) {
    document.dispatchEvent(new CustomEvent('fr:consent', {
      detail: { analytics: 'yes' === v }
    }));
  }

  /* ---- смужка ---------------------------------------------------- */

  var box = document.getElementById('cc');

  function open() {
    if (box) { box.hidden = false; }
  }

  function decide(v) {
    write(v);
    if (box) { box.hidden = true; }
    announce(v);
  }

  if (box) {
    if (!read()) { open(); }

    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cc]');
      if (b) { decide(b.dataset.cc); }
    });
  }

  /* Посилання «налаштування кукі» в підвалі: показує смужку знову,
     щоб рішення можна було змінити, не шукаючи його в браузері. */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-cc-open]');
    if (!a) { return; }
    e.preventDefault();
    open();
    if (box) { box.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  });
}());
