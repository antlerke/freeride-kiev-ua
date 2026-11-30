/* FreeRide — запис на заняття.
   Дні й години приходять із /wp-json/freeride/v1/booking/slots — там їх
   рахує сервер, бо тільки він має право говорити з CRM. Браузер не знає
   ні ключа, ні цін: ціну теж підставляє сервер за номером послуги.
   Без залежностей. */
(function () {
  'use strict';

  var root = document.getElementById('booking');
  if (!root) return;

  var wait  = root.querySelector('.bk-wait');
  var body  = root.querySelector('.bk-body');
  var dead  = root.querySelector('.bk-dead');
  var daysB = root.querySelector('.bk-days');
  var timeS = root.querySelector('.bk-step-time');
  var timeB = root.querySelector('.bk-times');
  var whoS  = root.querySelector('.bk-step-who');
  var whoB  = root.querySelector('.bk-whos');
  var form  = root.querySelector('.bk-form');
  var done  = root.querySelector('.bk-done');
  var chosen = root.querySelector('.bk-chosen');
  var errBox = root.querySelector('.bk-err');

  var DATA = null;                                   // відповідь сервера
  var pick = { date: null, time: null, who: null };
  var want = null;      // день, на якому треба лишитися після оновлення
  var keep = false;     // не ховати форму: людина вже заповнила поля

  var dayFmt = new Intl.DateTimeFormat('uk-UA', { weekday: 'short' });
  var numFmt = new Intl.DateTimeFormat('uk-UA', { day: 'numeric', month: 'short' });

  function show(el, on) { if (el) el.hidden = !on; }

  function fail() {
    show(wait, false);
    show(body, false);
    show(dead, true);
  }

  /* Сьогодні й завтра називаємо словами: «пт, 5 груд.» для найближчих
     двох днів читається гірше, ніж «Сьогодні». */
  function dayLabel(iso) {
    var now = new Date();
    var t = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var p = iso.split('-');
    var d = new Date(+p[0], +p[1] - 1, +p[2]);
    var diff = Math.round((d - t) / 86400000);
    if (diff === 0) return 'Сьогодні';
    if (diff === 1) return 'Завтра';
    return dayFmt.format(d);
  }

  function dayNum(iso) {
    var p = iso.split('-');
    return numFmt.format(new Date(+p[0], +p[1] - 1, +p[2]));
  }

  /* Оновлення годин. З аргументами — коли слот забрали з-під рук:
     тоді лишаємося на тому самому дні й не ховаємо заповнену форму,
     інакше людина втрачає і введене, і пояснення, що сталося. */
  function load(stayOn, keepForm) {
    want = stayOn || null;
    keep = !!keepForm;
    // Відповідь про вільні години кешується на хвилину — і це правильно,
    // поки нічого не сталося. Але після «годину зайняли» саме кеш і
    // показав би ту саму зайняту годину, тож тут питаємо навпростець.
    fetch(root.dataset.slots, {
      cache: keep ? 'no-store' : 'default',
      headers: { Accept: 'application/json' }
    })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok || !d.days || !Object.keys(d.days).length) return fail();
        DATA = d;
        renderDays();
        show(wait, false);
        show(body, true);
      })
      .catch(fail);
  }

  function renderDays() {
    var keys = Object.keys(DATA.days).sort();
    daysB.innerHTML = '';

    keys.forEach(function (iso) {
      var n = Object.keys(DATA.days[iso]).length;
      if (!n) return;
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-day';
      b.setAttribute('role', 'tab');
      b.dataset.date = iso;
      b.innerHTML = '<s>' + dayLabel(iso) + '</s><b>' + dayNum(iso) + '</b>' +
                    '<i>' + n + ' ' + (n === 1 ? 'година' : (n < 5 ? 'години' : 'годин')) + '</i>';
      daysB.appendChild(b);
    });

    if (!keys.length) return;
    selectDay(want && DATA.days[want] ? want : keys[0]);
  }

  function selectDay(iso) {
    pick.date = iso;
    pick.time = null;
    pick.who = null;

    Array.prototype.forEach.call(daysB.children, function (b) {
      var on = b.dataset.date === iso;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
    });

    var hours = DATA.days[iso] || {};
    timeB.innerHTML = '';
    Object.keys(hours).sort().forEach(function (hh) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-time';
      b.setAttribute('role', 'tab');
      b.dataset.time = hh;
      b.textContent = hh;
      timeB.appendChild(b);
    });

    // Підпис обраного стосувався години, якої вже немає.
    chosen.textContent = keep ? 'Виберіть, будь ласка, іншу годину.' : '';

    show(timeS, true);
    show(whoS, false);
    show(form, keep);
    show(done, false);
    keep = false;   // лише на одне оновлення
  }

  /* Підпис обраного. Нуль у pick.who означає «будь-хто вільний» —
     кого саме поставити, вирішить сервер у мить запису. */
  function describe() {
    var who = pick.who ? (DATA.instructors[pick.who] || 'інструктор')
                       : 'будь-хто з вільних інструкторів';
    var price = DATA.service.price ? ', ' + DATA.service.price + ' грн' : '';
    chosen.textContent = dayLabel(pick.date).toLowerCase() + ', ' + dayNum(pick.date) +
                         ' о ' + pick.time + ' — ' + who + price;
  }

  /* Інструкторів показуємо лише тоді, коли на цю годину їх кілька.
     Один вільний — вибирати нема з чого, і зайвий крок тільки заважає. */
  function renderWho(ids) {
    whoB.innerHTML = '';
    if (ids.length < 2) {
      show(whoS, false);
      return;
    }

    [0].concat(ids).forEach(function (id) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-who' + (id === pick.who ? ' is-on' : '');
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-selected', id === pick.who ? 'true' : 'false');
      b.dataset.who = id;
      b.textContent = id ? (DATA.instructors[id] || 'Інструктор') : 'Будь-хто';
      whoB.appendChild(b);
    });

    show(whoS, true);
  }

  function selectTime(hh) {
    var ids = (DATA.days[pick.date][hh] || []).map(Number);
    pick.time = hh;
    // Коли вільний один — він і є вибором. Коли кілька — «будь-хто»,
    // бо нав'язувати першого зі списку означає завантажувати його одного.
    pick.who = ids.length === 1 ? ids[0] : 0;

    Array.prototype.forEach.call(timeB.children, function (b) {
      var on = b.dataset.time === hh;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
    });

    renderWho(ids);
    describe();

    show(errBox, false);
    show(form, true);
    show(done, false);
    // Фокус у перше поле: людина щойно вибрала час і готова писати ім'я.
    var first = form.querySelector('input[name="name"]');
    if (first) first.focus({ preventScroll: true });
  }

  daysB.addEventListener('click', function (e) {
    var b = e.target.closest('.bk-day');
    if (b) selectDay(b.dataset.date);
  });

  timeB.addEventListener('click', function (e) {
    var b = e.target.closest('.bk-time');
    if (b) selectTime(b.dataset.time);
  });

  whoB.addEventListener('click', function (e) {
    var b = e.target.closest('.bk-who');
    if (!b) return;
    pick.who = +b.dataset.who;
    Array.prototype.forEach.call(whoB.children, function (x) {
      var on = x === b;
      x.classList.toggle('is-on', on);
      x.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    describe();
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!pick.date || !pick.time) return;

    var btn = form.querySelector('button[type="submit"]');
    var name = form.querySelector('[name="name"]').value.trim();
    var phone = form.querySelector('[name="phone"]').value.trim();

    if (phone.replace(/\D/g, '').length < 9) {
      errBox.textContent = 'Перевірте номер: потрібен український, у вигляді 067 123 45 67.';
      return show(errBox, true);
    }

    btn.disabled = true;
    show(errBox, false);

    fetch(root.dataset.book, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        nonce: root.dataset.nonce,
        opened: root.dataset.opened,
        website: form.querySelector('[name="website"]').value,
        name: name,
        phone: phone,
        note: form.querySelector('[name="note"]').value.trim(),
        date: pick.date,
        time: pick.time,
        instructor: pick.who || 0,
        service: DATA.service.id
      })
    })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (res.j && res.j.ok) {
          root.querySelector('.bk-done-t').textContent =
            'Чекаємо вас ' + dayNum(pick.date) + ' о ' + pick.time + '. Інструктор — ' + (res.j.who || '');
          show(form, false);
          show(timeS, false);
          show(whoS, false);
          show(done, true);
          done.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return;
        }

        errBox.textContent = (res.j && res.j.error) || 'Не вдалося записати. Спробуйте ще раз.';
        show(errBox, true);

        // Слот зайняли в нас під руками. Перемальовуємо години, але
        // лишаємося на тому самому дні й лишаємо заповнені поля —
        // людині треба тільки вибрати іншу годину.
        if (res.j && res.j.code === 'taken') {
          load(pick.date, true);
          timeS.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      })
      .catch(function () {
        btn.disabled = false;
        errBox.textContent = 'Немає звʼязку. Спробуйте ще раз.';
        show(errBox, true);
      });
  });

  load();
})();
