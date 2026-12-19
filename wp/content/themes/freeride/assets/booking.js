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

  var courseS = root.querySelector('.bk-step-course');
  var courseB = root.querySelector('.bk-courses');
  var extraS  = root.querySelector('.bk-step-extra');
  var extraB  = root.querySelector('.bk-extras');

  // Курс, який записують. На сторінці курсу він заданий розміткою
  // і не міняється; на спільній сторінці запису людина обирає сама.
  var course = root.dataset.course || '';
  var fixed  = !!root.dataset.fixed;
  // Мова сторінки. Без неї ендпоінт віддає обидві мовні копії кожного
  // курсу — у формі зʼявляється десять програм замість пʼяти.
  var lang   = root.dataset.lang || '';

  function withQuery(base, params) {
    var q = [];
    for (var k in params) {
      if (params[k]) q.push(k + '=' + encodeURIComponent(params[k]));
    }
    if (!q.length) return base;
    return base + (base.indexOf('?') === -1 ? '?' : '&') + q.join('&');
  }

  var DATA = null;                                   // відповідь сервера
  var pick = { date: null, time: null, who: null };
  var want = null;      // день, на якому треба лишитися після оновлення
  var keep = false;     // не ховати форму: людина вже заповнила поля

  /* Людина могла прийти зі сторінки інструктора: ?instructor=29863.
     Тоді показуємо лише його вільні години — пропонувати час, коли
     саме його немає, означає привести її не туди, куди вона йшла. */
  var only = +((location.search.match(/[?&]instructor=(\d+)/) || [])[1] || 0);
  var note = null;

  /* Підписи приходять із PHP (wp_localize_script): вони двомовні, а
     мову сторінки знає тільно сервер. Запас українською — щоб форма
     працювала навіть якщо скрипт підключили без словника. */
  var T = window.FR_BOOKING_I18N || {};
  function t(key, fallback) {
    return typeof T[key] === 'string' && T[key] !== '' ? T[key] : fallback;
  }
  /* Підстановка %s / %1$s у готовий рядок: нумерація аргументів
     потрібна тому, що інші мови ставлять їх в іншому порядку. */
  function fmt(tpl) {
    var args = Array.prototype.slice.call(arguments, 1);
    return tpl.replace(/%(\d+\$)?s/g, function (m, n) {
      return String(n ? args[parseInt(n, 10) - 1] : args.shift());
    });
  }

  var locale = t('locale', 'uk-UA');
  var dayFmt = new Intl.DateTimeFormat(locale, { weekday: 'short' });
  var numFmt = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short' });
  var uahFmt = new Intl.NumberFormat(locale);

  function show(el, on) { if (el) el.hidden = !on; }

  // Аналітика. frTrack з'являється лише там, де підключені лічильники:
  // в адмінці й у залогіненого їх немає, тож перевіряємо щоразу.
  // Персональних даних у подіях немає — ні імені, ні телефону.
  var started = false, finished = false;

  function track(name, extra) {
    if (typeof window.frTrack !== 'function') return;
    var p = { service: DATA.service ? DATA.service.name : '', currency: 'UAH' };
    if (DATA.service && DATA.service.price) p.value = DATA.service.price;
    if (extra) Object.assign(p, extra);
    window.frTrack(name, p);
  }

  function fail() {
    show(wait, false);
    show(body, false);
    show(dead, true);
  }

  /* Сьогодні й завтра називаємо словами: «пт, 5 груд.» для найближчих
     двох днів читається гірше, ніж «Сьогодні». */
  function dayLabel(iso) {
    var now = new Date();
    // Не `t`: цим іменем вище названо переклад, і локальна змінна
    // перекрила б його саме там, де він потрібен, — у «Сьогодні».
    var midnight = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var p = iso.split('-');
    var d = new Date(+p[0], +p[1] - 1, +p[2]);
    var diff = Math.round((d - midnight) / 86400000);
    if (diff === 0) return t('today', 'Сьогодні');
    if (diff === 1) return t('tomorrow', 'Завтра');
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
    var url = withQuery(root.dataset.slots, { course: course, lang: lang });
    fetch(url, {
      cache: keep ? 'no-store' : 'default',
      headers: { Accept: 'application/json' }
    })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok || !d.days || !Object.keys(d.days).length) return fail();
        DATA = d;
        course = d.course || course;
        renderCourses();
        renderExtras();
        renderDays();
        show(wait, false);
        show(body, true);
      })
      // Помилка розмітки до цього місця теж приходила сюди й мовчки
      // гасила форму. Тепер вона принаймні видно в консолі.
      .catch(function (e) {
        if (window.console && console.error) { console.error('[booking]', e); }
        fail();
      });
  }

  /* Програма, яку записують, серед тих, що віддав сервер. Потрібна і
     для підписів, і для вибору: курс один і той самий об'єкт. */
  function current() {
    var list = DATA.courses || [];
    for (var i = 0; i < list.length; i++) {
      if (list[i].slug === course) return list[i];
    }
    // Окремі години підписані назвою заняття, а не кодом програми:
    // коду в них немає й бути не може.
    var ex = DATA.extras || [];
    for (var j = 0; j < ex.length; j++) {
      if (ex[j].slug === course) return { code: ex[j].label, title: '', hours: 1 };
    }
    return null;
  }

  /* Як курс називається в підписах. У каталозі й у заголовку сторінки
     курсу написано код — STARTER, ADVANCED. Форма пише те саме слово:
     людина приходить сюди з каталогу, і друге ім'я для тієї ж програми
     змусило б її здогадуватися, чи то взагалі той курс. */
  function courseName(c) {
    // Назва послуги в CRM лишається українською — вона для адміна,
    // не для відвідувача. Тому в запасі код програми, він мовний
    // нейтральний, а якщо й його немає — нічого не пишемо.
    if (!c) return DATA.service && DATA.service.code ? DATA.service.code : '';
    return c.code || c.title;
  }

  function hoursWord(n) {
    var one = t('hourOne', 'година');
    var few = t('hourFew', 'години');
    var many = t('hourMany', 'годин');
    // Три форми — українські. Решта мов обходиться двома.
    if (locale.indexOf('uk') !== 0) return n === 1 ? one : many;
    if (n % 10 === 1 && n % 100 !== 11) return one;
    if (n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 10 || n % 100 >= 20)) return few;
    return many;
  }

  /* Вибір програми. На сторінці курсу його немає: там курс один
     і заданий заздалегідь. На спільній сторінці запису показуємо
     все, що школа записує онлайн. */
  function renderCourses() {
    var list = DATA.courses || [];
    if (fixed || list.length < 2) return show(courseS, false);

    courseB.innerHTML = '';
    list.forEach(function (c) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-course' + (c.slug === course ? ' is-on' : '');
      b.dataset.course = c.slug;
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-selected', c.slug === course ? 'true' : 'false');
      // Код великим, українська назва підписом — так само, як у
      // картці курсу в каталозі. Через textContent, а не innerHTML:
      // назви приходять із CRM і бази, вставляти їх як розмітку не
      // можна навіть зі своєї адмінки.
      var code = document.createElement('b');
      code.textContent = c.code || c.title;
      b.appendChild(code);
      if (c.code && c.title) {
        var sub = document.createElement('s');
        sub.textContent = c.hours ? c.title + ', ' + c.hours + ' ' + hoursWord(c.hours) : c.title;
        b.appendChild(sub);
      }
      courseB.appendChild(b);
    });
    show(courseS, true);
  }

  /* Окремі заняття по годині. Поруч із програмами, але окремим
     кроком: це не «менший курс», а інша причина прийти — потренувати
     те, що вже вмієш. Ставку пишемо просто в кнопці, бо тут, на
     відміну від курсу, вся вартість і є ця одна година. */
  function renderExtras() {
    var list = DATA.extras || [];
    if (fixed || !list.length) return show(extraS, false);

    extraB.innerHTML = '';
    list.forEach(function (e) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-course bk-extra' + (e.slug === course ? ' is-on' : '');
      b.dataset.course = e.slug;
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-selected', e.slug === course ? 'true' : 'false');

      var name = document.createElement('b');
      name.textContent = e.label;
      b.appendChild(name);

      var sub = document.createElement('s');
      sub.textContent = fmt(t('extraRate', '1 година · %s грн'), uahFmt.format(e.rate));
      b.appendChild(sub);

      extraB.appendChild(b);
    });
    show(extraS, true);
  }

  /* Години обраного дня з урахуванням фільтра по інструктору. */
  function hoursOf(iso) {
    var all = DATA.days[iso] || {};
    if (!only) return all;
    var out = {};
    Object.keys(all).forEach(function (hh) {
      if (all[hh].map(Number).indexOf(only) !== -1) out[hh] = all[hh];
    });
    return out;
  }

  /* Рядок про фільтр і спосіб його зняти. Малюється скриптом, бо без
     ?instructor= його не має бути взагалі. */
  function renderNote(empty) {
    if (!only) { if (note) { note.remove(); note = null; } return; }
    if (!note) {
      note = document.createElement('p');
      note.className = 'bk-note';
      body.insertBefore(note, body.firstChild);
    }
    var who = DATA.instructors[only] || t('thatInstructor', 'обраного інструктора');
    note.innerHTML = (empty ? fmt(t('noneFree', 'У %s вільних годин поки немає. '), who)
                            : fmt(t('onlyFree', 'Показано вільні години: <b>%s</b>. '), who)) +
                     '<button type="button" class="bk-all">' +
                     t('showAll', 'показати всіх') + '</button>';
  }

  function renderDays() {
    var keys = Object.keys(DATA.days).filter(function (iso) {
      return Object.keys(hoursOf(iso)).length > 0;
    }).sort();
    daysB.innerHTML = '';
    renderNote(!keys.length);

    keys.forEach(function (iso) {
      var n = Object.keys(hoursOf(iso)).length;
      if (!n) return;
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-day';
      b.setAttribute('role', 'tab');
      b.dataset.date = iso;
      b.innerHTML = '<s>' + dayLabel(iso) + '</s><b>' + dayNum(iso) + '</b>' +
                    '<i>' + n + ' ' + hoursWord(n) + '</i>';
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

    var hours = hoursOf(iso);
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
    chosen.textContent = keep ? t('pickAnother', 'Виберіть, будь ласка, іншу годину.') : '';

    show(timeS, true);
    show(whoS, false);
    show(form, keep);
    show(done, false);
    keep = false;   // лише на одне оновлення
  }

  /* Підпис обраного. Нуль у pick.who означає «будь-хто вільний» —
     кого саме поставити, вирішить сервер у мить запису.

     Суми тут немає навмисно (рішення замовника 2026-12-01): у картці
     поряд із кнопкою «Записатися» вона читається як рахунок до
     оплати, і людина думає, що просить гроші саме ця форма. Ціна
     курсу стоїть на сторінці курсу й у каталозі, а оплата проходить
     на місці — про це нижче окремий рядок. */
  function describe() {
    var who = pick.who ? (DATA.instructors[pick.who] || t('instructor', 'інструктор'))
                       : t('anyInstructor', 'будь-хто з вільних інструкторів');
    var name = courseName(current());
    chosen.textContent = (name ? name + ': ' : '') +
                         fmt(
                           t('chosenLine', '%1$s, %2$s о %3$s — %4$s'),
                           dayLabel(pick.date).toLowerCase(), dayNum(pick.date), pick.time, who
                         );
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
      b.textContent = id ? (DATA.instructors[id] || t('instructorCap', 'Інструктор')) : t('anyone', 'Будь-хто');
      whoB.appendChild(b);
    });

    show(whoS, true);
  }

  function selectTime(hh) {
    var ids = (DATA.days[pick.date][hh] || []).map(Number);
    pick.time = hh;
    // Прийшли по конкретного — його й беремо. Інакше: вільний один —
    // він і є вибором; кілька — «будь-хто», бо нав'язувати першого
    // зі списку означає завантажувати його одного.
    pick.who = (only && ids.indexOf(only) !== -1) ? only : (ids.length === 1 ? ids[0] : 0);

    Array.prototype.forEach.call(timeB.children, function (b) {
      var on = b.dataset.time === hh;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
    });

    renderWho(only ? [] : ids);
    describe();

    if (!started) { started = true; track('booking_start'); }

    show(errBox, false);
    show(form, true);
    show(done, false);
    // Фокус у перше поле: людина щойно вибрала час і готова писати ім'я.
    var first = form.querySelector('input[name="name"]');
    if (first) first.focus({ preventScroll: true });
  }

  body.addEventListener('click', function (e) {
    if (!e.target.closest('.bk-all')) return;
    only = 0;
    load(pick.date, false);
  });

  /* Вибір програми — спільний для курсів і окремих годин: обране
     одне на обидва списки, тож і обробник один. */
  function onProgram(e) {
    var b = e.target.closest('.bk-course');
    if (!b || b.dataset.course === course) return;
    course = b.dataset.course;
    // Ціна й послуга приходять із сервера, тож беремо години наново:
    // підставляти чужу ціну на клієнті означало б показати не те,
    // що потім потрапить у CRM.
    pick = { date: null, time: null, who: null };
    show(timeS, false);
    show(whoS, false);
    show(form, false);
    show(done, false);
    show(errBox, false);
    load();
  }

  courseB.addEventListener('click', onProgram);
  if (extraB) extraB.addEventListener('click', onProgram);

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
      errBox.textContent = t('badPhone', 'Перевірте номер. Український — 067 123 45 67, закордонний — з кодом країни: +48 601 234 567.');
      return show(errBox, true);
    }

    btn.disabled = true;
    show(errBox, false);
    track('booking_submit', { chosen: pick.who ? 'інструктор' : 'будь-хто' });

    fetch(root.dataset.book, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        nonce: root.dataset.nonce,
        opened: root.dataset.opened,
        lang: lang,
        website: form.querySelector('[name="website"]').value,
        name: name,
        phone: phone,
        note: form.querySelector('[name="note"]').value.trim(),
        date: pick.date,
        time: pick.time,
        instructor: pick.who || 0,
        service: DATA.service.id,
        // Звідки людина прийшла на сайт. Запам'ятовує analytics.js;
        // якщо його немає, лишається порожнім і нічого не ламає.
        ref: (typeof window.frSource === 'function' ? window.frSource() : '')
      })
    })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (res.j && res.j.ok) {
          finished = true;
          track('booking_success');
          root.querySelector('.bk-done-t').textContent = fmt(
            t('doneLine', 'Чекаємо вас %1$s о %2$s. Інструктор — %3$s'),
            dayNum(pick.date), pick.time, res.j.who || ''
          );
          show(form, false);
          show(timeS, false);
          show(whoS, false);
          show(done, true);
          done.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return;
        }

        errBox.textContent = (res.j && res.j.error) || t('failed', 'Не вдалося записати. Спробуйте ще раз.');
        show(errBox, true);
        track('booking_error', { reason: (res.j && res.j.code) || 'unknown' });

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
        errBox.textContent = t('offline', 'Немає звʼязку. Спробуйте ще раз.');
        show(errBox, true);
        track('booking_error', { reason: 'network' });
      });
  });

  // «Незавершений запис» із ТЗ: людина вибрала годину й пішла.
  // pagehide, а не beforeunload: на мобільних Safari другий просто
  // не спрацьовує, а відправку подбає зробити сам тег у GTM.
  window.addEventListener('pagehide', function () {
    if (started && !finished) track('booking_abandon');
  });

  load();
})();
