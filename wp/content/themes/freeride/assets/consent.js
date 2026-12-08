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

  /* ---- вбудовані віджети ----------------------------------------- */

  /* Elfsight вантажиться з чужого сервера й бачить адресу відвідувача.
     Англійською на його місці спершу стоїть заглушка з кнопкою:
     натиснули — вантажимо саме тут і саме зараз, не записуючи це як
     згоду на лічильники, бо людина погодилася подивитися відгуки, а
     не дозволила за собою стежити.

     Українською заглушки немає: сервер ставить data-emb-auto, і
     віджет вантажиться одразу. Чому так — у коментарі до fr_elfsight()
     в inc/template-tags.php. */
  function loadElfsight(node) {
    var app = node.getAttribute('data-emb-app');
    if (!app || node.classList.contains('is-on')) { return; }

    node.classList.add('is-on');
    node.innerHTML = '';

    var slot = document.createElement('div');
    slot.className = 'elfsight-app-' + app;
    slot.setAttribute('data-elfsight-app-lazy', '');
    node.appendChild(slot);

    if (!document.querySelector('script[data-elf]')) {
      var s = document.createElement('script');
      s.src = 'https://elfsightcdn.com/platform.js';
      s.async = true;
      s.setAttribute('data-elf', '1');
      document.body.appendChild(s);
    }
  }

  function embeds() {
    return Array.prototype.slice.call(document.querySelectorAll('[data-emb-app]'));
  }

  /* Одразу — те, що сервер позначив як таке, і все підряд, якщо
     згоду вже дали раніше. */
  embeds().filter(function (n) { return n.hasAttribute('data-emb-auto'); }).forEach(loadElfsight);

  if ('yes' === read()) {
    embeds().forEach(loadElfsight);
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-emb-go]');
    if (!b) { return; }
    var node = b.closest('[data-emb-app]');
    if (node) { loadElfsight(node); }
  });

  document.addEventListener('fr:consent', function (e) {
    if (e.detail && e.detail.analytics) { embeds().forEach(loadElfsight); }
  });
}());
