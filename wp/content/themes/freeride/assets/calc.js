/* FreeRide — калькулятор курсу.
   Жодної ціни в коді: усе з data/pricing.json, який потім віддаватиме
   адмінка за тією самою схемою. Без залежностей. */
(function () {
  'use strict';

  var root = document.getElementById('calc');
  if (!root) return;

  /* Словник від PHP. Запасні значення лишаються нижче по коду: без
     словника калькулятор має говорити хоч якось, а не порожнечею. */
  var T = window.FR_CALC_I18N || {};
  function txt(key, fallback) {
    return typeof T[key] === 'string' && T[key] !== '' ? T[key] : fallback;
  }
  /* Підстановка %s / %1$s. Нумерація потрібна тому, що інші мови
     ставлять ті самі слова в іншому порядку. */
  function fmt(tpl) {
    var args = Array.prototype.slice.call(arguments, 1);
    return tpl.replace(/%(\d+\$)?s/g, function (m, n) {
      return String(n ? args[parseInt(n, 10) - 1] : args.shift());
    });
  }

  var nf = new Intl.NumberFormat(txt('locale', 'uk-UA'));
  var D = null;                 // дані
  var CUSTOM = null;            // псевдокурс «лише окремі заняття», якщо дозволений
  var state = { course: null, extras: {}, docs: {} };
  /* Підпис підсумку міняється на «До сплати», коли діє знижка, тож
     початковий треба запамʼятати — інакше після зняття знижки нічим
     його повернути. Беремо з розмітки: там він уже перекладений. */
  var TOTAL_CAP = (document.getElementById('total-cap') || {}).textContent || '';

  /* Варіанти кроку 1 — пакети плюс, за наявності, збірка без пакета.
     CUSTOM навмисне має форму курсу (price 0, порожні mix і docs),
     щоб решта коду не знала про цей випадок і не обростала гілками. */
  function options() { return CUSTOM ? D.courses.concat([CUSTOM]) : D.courses; }

  function money(n) { return nf.format(n) + ' ' + D.currency; }
  function hours(n) { return n + ' ' + D.unit; }
  function byId(list, id) { for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i]; return null; }
  function el(sel) { return root.querySelector(sel); }
  /* Іконки намальовані в різних сітках: та сама картинка в чужому viewBox
     виходить або крихітною, або зсунутою. Тут лише ті, що не 28. */
  var BOXES = {
    'i-check-sm': '0 0 16 16',
    'i-arrow':    '0 0 20 20',
    'i-chev':     '0 0 20 20',
    'i-clock':    '0 0 20 20',
    'i-ext':      '0 0 20 20',
    'i-check':    '0 0 22 22',
    'i-cal':      '0 0 24 24'
  };
  function svg(icon, size) {
    var box = BOXES[icon] || '0 0 28 28';
    var n = box.split(' ');
    var h = Math.round(size * (+n[3]) / (+n[2]));
    return '<svg width="' + size + '" height="' + h + '" viewBox="' + box +
           '" aria-hidden="true"><use href="#' + icon + '"/></svg>';
  }
  function courseHours(c) {
    var t = 0; for (var k in c.mix) t += c.mix[k]; return t;
  }

  /* ── Розрахунок ────────────────────────────────────────────
     Одна чиста функція: вхід — стан, вихід — усе, що показує
     правий стовпець. Жодного читання DOM. */
  function calc(st) {
    var c = byId(options(), st.course);
    var mix = {}, k;
    for (k in c.mix) mix[k] = c.mix[k];

    /* Два окремі списки: що входить у пакет і що людина додала руками.
       Поки вони були одним стовпчиком, базова ціна й добір зливалися.
       Без пакета базовий список порожній, і платить людина лише за крок 2. */
    var baseLines = [];
    var addLines = [];
    var baseSum = 0, addSum = 0;
    /* Те саме, що в рядках вище, але числами й з адресою позиції:
       акція може діяти лише на частину курсів чи занять, і тоді
       віднімати її від загальної суми не можна. */
    var parts = [];
    if (!c.custom) {
      baseLines.push({
        label: fmt(txt('pack', 'Пакет %1$s · %2$s'), c.name, hours(courseHours(c))),
        value: money(c.price)
      });
      baseSum = c.price;
      parts.push({ sum: c.price, course: c.id });
    }

    D.extras.forEach(function (x) {
      var h = st.extras[x.id] || 0;
      if (!h) return;
      mix[x.type] = (mix[x.type] || 0) + h;
      var sum = h * x.rate;
      addSum += sum;
      parts.push({ sum: sum, extra: x.id });
      addLines.push({ label: x.label + ' · ' + hours(h) + ' × ' + money(x.rate), value: money(sum) });
    });

    /* Документи йдуть у парі з курсом: школа оформлює категорію тому,
       хто в неї вчиться. Без пакета крок 3 ховається, тож і в розрахунок
       нічого не потрапляє, навіть якщо прапорець лишився від минулого вибору. */
    var docs = c.docs.slice();
    if (!c.custom) {
      D.documents.forEach(function (d) {
        if (c.docs.indexOf(d.id) >= 0) return;        // вже в курсі
        if (!st.docs[d.id]) return;
        docs.push(d.id);
        addSum += d.price;
        /* Документ — не курс і не заняття: його дістає лише знижка
           «на все». Вирішує прайс, тут просто адреса позиції. */
        parts.push({ sum: d.price, doc: d.id });
        addLines.push({ label: d.label, value: money(d.price) });
      });

      baseLines.push({
        label: fmt(txt('docs', 'Документи %s'), c.docs.map(function (id) {
          return D.docLabels[id] || id;
        }).join(txt('docsAnd', ' та '))),
        value: txt('included', 'включено'), ok: true
      });
    }

    var total = baseSum + addSum;
    return {
      course: c, mix: mix, docs: docs, custom: !!c.custom,
      empty: !!c.custom && total === 0,
      baseLines: baseLines, addLines: addLines,
      baseSum: baseSum, addSum: addSum, total: total, disc: discount(total, parts),
      compare: compare(c), upsell: upsell(c, total)
    };
  }

  /* Знижка, яку віднімають усім без перевірки.

     Рахуємо кінцеву суму й округлюємо її, а не саму знижку: округлити
     знижку означає отримати в чеку число, яке не дає рівної суми до
     сплати. Тут навпаки — до сплати завжди кругле, а знижка виходить
     різницею, тож рядки чека сходяться точно.

     47 200 −10% = 42 480 ділиться й так, а от 11 125 (SCOOTER A1) дає
     10 012,5 — саме заради таких випадків замовник і просив крок 10.

     Знижки за документом тут немає й бути не може: калькулятор не
     бачить посвідчення, а пообіцяти −20% кожному — гірше, ніж не
     обіцяти нічого. Про неї окремий рядок нижче. */
  /* Чи дістає акція цю позицію. Переліки прийшли з прайсу вже
     порахованими — тут лишилася звірка, а не правила. */
  function covers(item, part) {
    if (part.course) return (item.courses || []).indexOf(part.course) >= 0;
    if (part.extra) return (item.extras || []).indexOf(part.extra) >= 0;
    if (part.doc) return !!item.docs;
    return false;
  }

  /* Знижки, які віднімають усім без перевірки.

     Рахуємо порядково: кожна акція бере свою частину позицій, і від
     неї вже відсоток. Коли акція «на все», це те саме, що відняти від
     суми, — але тепер одне правило працює в обох випадках.

     Округлюємо кінцеву суму, а не знижку: округлена знижка дає до
     сплати число, яке не ділиться, і рядки чека перестають сходитися.
     47 200 −10% = 42 480 ділиться й так, а от 11 125 дає 10 012,5 —
     саме заради таких випадків замовник і просив крок 10. Останній
     рядок забирає залишок округлення, тож сума рядків завжди точно
     дорівнює різниці між «разом» і «до сплати».

     Знижки за документом тут немає й бути не може: калькулятор не
     бачить посвідчення, а пообіцяти −20% кожному гірше, ніж не
     обіцяти нічого. Про неї окремий рядок нижче. */
  function discount(total, parts) {
    var d = D.discount;
    if (!d || !d.items || !d.items.length || total <= 0) return null;

    var step = d.round > 0 ? d.round : 1;
    var rows = [];
    var raw = 0;

    d.items.forEach(function (item) {
      var base = 0;
      parts.forEach(function (p) { if (covers(item, p)) base += p.sum; });
      if (base <= 0) return;
      var off = base * item.percent / 100;
      raw += off;
      rows.push({ label: item.label, percent: item.percent, off: off });
    });

    if (!rows.length) return null;

    var due = Math.round((total - raw) / step) * step;
    if (due >= total || due < 0) return null;

    // Рядки, крім останнього, округлюємо; останній добирає залишок.
    var left = total - due;
    for (var i = 0; i < rows.length - 1; i++) {
      rows[i].off = Math.round(rows[i].off / step) * step;
      left -= rows[i].off;
    }
    rows[rows.length - 1].off = left;

    return { rows: rows, due: due, off: total - due };
  }



  /* Порівняння: ліворуч — обраний курс, добудований щонайменше
     до складу повного; праворуч — повний курс цілком.
     Години, які вже є в базовому курсі, другий раз не рахуємо —
     інакше економія виходить завищеною. */
  function compare(c) {
    /* Людина явно відмовилася від пакета — підсовувати їй порівняння
       пакетів було б торгом замість відповіді. Якщо збірка все-таки
       переросла повний курс, про це скаже upsell нижче. */
    if (c.custom) return null;
    if (!D.compare || !D.compare.enabled) return null;
    var target = byId(D.courses, D.compare.target);
    if (!target) return null;

    var base = c;
    if (c.id === target.id) {
      // Обрано повний курс — порівнюємо з найближчим нижчим
      base = D.courses.reduce(function (acc, x) {
        if (x.id === target.id || x.price >= target.price) return acc;
        return (!acc || x.price > acc.price) ? x : acc;
      }, null);
      if (!base) return null;
    }

    /* Добудувати можна лише тими заняттями, які є в прайсі додаткових.
       Якщо базовому курсу бракує годин типу, якого в додаткових немає
       (STARTER має 5 малокубатурних проти 13), то це вже інша програма —
       порівнювати нема чого. Додасться такий тип у прайс — порівняння
       зʼявиться саме, без правок коду. */
    var sellable = {};
    D.extras.forEach(function (x) { sellable[x.type] = true; });
    var comparable = true;
    D.lessonTypes.forEach(function (t) {
      if (sellable[t.id]) return;
      if ((base.mix[t.id] || 0) < (target.mix[t.id] || 0)) comparable = false;
    });
    if (!comparable) return null;

    var sum = base.price, added = [];
    D.extras.forEach(function (x) {
      var inBase = base.mix[x.type] || 0;
      var need = (target.mix[x.type] || 0) - inBase;
      if (need <= 0) return;
      sum += need * x.rate;
      added.push(x.label.toLowerCase() + ' \u2014 ' + hours(need));
    });
    D.documents.forEach(function (d) {
      if (base.docs.indexOf(d.id) >= 0) return;
      if (target.docs.indexOf(d.id) < 0) return;
      sum += d.price;
      added.push(d.label);   /* назву документа не чіпаємо: «категорія а1» виглядає як помилка */
    });

    return {
      base: base, target: target, altTotal: sum, added: added,
      save: sum - target.price
    };
  }

  /* Якщо ручні додатки вже перетягнули вартість за повний курс —
     кажемо про це прямо, на числах самої людини. Це окрема підказка,
     а не частина порівняння пакетів: інакше знову три ціни поруч. */
  function upsell(c, total) {
    if (!D.compare || !D.compare.enabled) return null;
    var target = byId(D.courses, D.compare.target);
    if (!target || c.id === target.id) return null;
    if (total <= target.price) return null;
    return { target: target, diff: total - target.price };
  }

  /* ── Малювання ─────────────────────────────────────────── */
  function renderInputs() {
    el('#courses').innerHTML = options().map(function (c) {
      /* Збірка без пакета не має ні годин, ні власної ціни, тож і картка
         в неї інша: рядком на всю ширину, щоб її не читали як пʼятий пакет. */
      var body = c.custom
        ? '<span class="course-ic">' + svg(c.icon, 26) + '</span>' +
          '<span class="custom-txt"><b>' + c.name + '</b><em>' + c.note + '</em></span>'
        : '<span class="course-ic">' + svg(c.icon, 28) + '</span>' +
          '<b>' + c.name + '</b>' +
          (c.legacy && c.legacy !== c.name ? '<s>' + c.legacy + '</s>' : '') +
          '<em>' + hours(courseHours(c)) + '</em>' +
          '<strong>' + money(c.price) + '</strong>';

      return '<label class="course-opt' + (c.custom ? ' is-custom' : '') + '">' +
        '<input class="sr" type="radio" name="course" value="' + c.id + '"' +
        (c.id === state.course ? ' checked' : '') + '>' +
        '<span class="course-in' + (c.custom ? ' custom' : '') + '">' + body +
          '<span class="course-tick" aria-hidden="true">' + svg('i-check-sm', 16) + '</span>' +
        '</span></label>';
    }).join('');

    el('#extras').innerHTML = D.extras.map(function (x) {
      var t = byId(D.lessonTypes, x.type);
      return '<div class="xrow">' +
        '<span class="xrow-ic">' + svg(t ? t.icon : 'i-moto', 24) + '</span>' +
        '<span class="xrow-txt"><b>' + x.label + '</b><span>' + money(x.rate) + '/' + D.unit + '</span></span>' +
        '<span class="stepper">' +
          '<button type="button" data-extra="' + x.id + '" data-d="-1" aria-label="' + fmt(txt('less', 'Менше: %s'), x.label) + '">−</button>' +
          '<output id="out-' + x.id + '">' + hours(0) + '</output>' +
          '<button type="button" data-extra="' + x.id + '" data-d="1" aria-label="' + fmt(txt('more', 'Більше: %s'), x.label) + '">+</button>' +
        '</span></div>';
    }).join('');

    el('#docs').innerHTML = D.documents.map(function (d) {
      return '<label class="doc-row" id="doc-' + d.id + '">' +
        '<input type="checkbox" data-doc="' + d.id + '">' +
        '<span><b>' + d.label + ' — ' + money(d.price) + '</b>' +
        '<span>' + d.note + '</span>' +
        '<span class="doc-note" hidden></span></span></label>';
    }).join('');

    el('#mix-hint').innerHTML = '<b>' + txt('mixHint', 'Розподіл годин у курсах:') + '</b><br>' + D.courses.map(function (c) {
      var parts = D.lessonTypes.filter(function (t) { return c.mix[t.id]; }).map(function (t) {
        return hours(c.mix[t.id]) + ' (' + t.label.toLowerCase() + ')';
      });
      return c.name + ' — ' + parts.join(' + ');
    }).join('<br>');
  }

  function render() {
    var r = calc(state);

    var isC = r.custom;
    el('#sum-badge').textContent = isC ? (r.course.badge || r.course.name) : r.course.name;
    el('#step-docs').hidden = isC;
    /* Без пакета ці заняття нічим не «додаткові» — вони і є вся програма */
    el('#step2-head').textContent = isC ? txt('pickLessons', 'Оберіть заняття') : txt('addLessons', 'Додайте додаткові заняття');
    el('#step2-note').textContent = isC ? txt('pickNote', 'з них складається програма') : txt('addNote', 'за потреби');

    el('#mix').innerHTML = D.lessonTypes.filter(function (t) { return r.mix[t.id]; }).map(function (t) {
      return '<div class="mix-row"><span>' + svg(t.icon, 22) + t.label + '</span><b>' + hours(r.mix[t.id]) + '</b></div>';
    }).join('');

    function rows(list, cls) {
      return list.map(function (l) {
        return '<div class="cost-row' + (cls ? ' ' + cls : '') + '"><span>' + l.label +
          '</span><b' + (l.ok ? ' class="ok"' : '') + '>' + l.value + '</b></div>';
      }).join('');
    }
    el('#cost-base').innerHTML = rows(r.baseLines, '');
    el('#cost-base-cap').hidden = isC;
    el('#cost-base').hidden = isC;
    /* Плюсик перед рядком означає «на додачу до пакета». Без пакета
       додавати нема до чого, тож і значка немає. */
    el('#cost-add').innerHTML = rows(r.addLines, isC ? '' : 'is-add');
    el('#cost-add-wrap').hidden = r.addLines.length === 0;
    var addCap = el('#cost-add-cap');
    addCap.textContent = isC ? txt('chosenCap', 'Обрані заняття') : txt('manualCap', 'Додано вручну');
    addCap.classList.toggle('is-add', !isC);

    /* Порівняння пакетів і підказка про перебір рахуються з повних
       цін — і лишаються правильними: знижка однакова для всіх, а
       множення на константу не міняє, що дорожче. */
    var d = r.disc;
    el('#total-sub').hidden = !d;
    el('#total-cap').textContent = d ? (D.discount.due || TOTAL_CAP) : TOTAL_CAP;
    el('#total-cuts').innerHTML = d ? d.rows.map(function (row) {
      return '<div class="total-sub is-cut"><span>' + row.label + ' −' + row.percent +
        '%</span><b>−' + money(row.off) + '</b></div>';
    }).join('') : '';
    if (d) el('#total-sub-val').textContent = money(r.total);
    el('#total').textContent = money(d ? d.due : r.total);
    var split = el('#total-split');
    if (r.empty) {
      split.hidden = false;
      split.textContent = txt('emptyHint', 'Оберіть години в кроці 2 — вартість зʼявиться тут.');
    } else if (isC) {
      split.hidden = true;
    } else {
      split.hidden = r.addSum === 0;
      if (r.addSum) {
        split.textContent = fmt(txt('split', 'пакет %1$s  +  додано вручну %2$s'), money(r.baseSum), money(r.addSum));
      }
    }

    /* Кнопка «записатися» на порожню програму нікуди не веде */
    var cta = el('#calc-cta');
    cta.classList.toggle('is-off', r.empty);
    cta.setAttribute('aria-disabled', r.empty ? 'true' : 'false');
    if (r.empty) cta.setAttribute('tabindex', '-1'); else cta.removeAttribute('tabindex');
    el('#cta-label').textContent = isC
      ? (r.course.cta || txt('bookLesson', 'Записатися на заняття'))
      : txt('bookCourse', 'Записатися на курс');

    /* Несемо обрану програму у форму запису. Для власної збірки курсу
       немає — тоді просто сторінка запису, там людина обере сама. */
    var base = cta.dataset.book || '';
    if (base) {
      cta.href = base + (!isC && r.course && r.course.id
        ? (base.indexOf('?') === -1 ? '?' : '&') + 'course=' + encodeURIComponent(r.course.id)
        : '');
    }

    var up = el('#upsell');
    up.hidden = !r.upsell;
    if (r.upsell) {
      up.innerHTML = fmt(
        txt('upsell', 'Ваша збірка вже дорожча за повний курс <b>%1$s</b> (%2$s) на %3$s.'),
        r.upsell.target.name, money(r.upsell.target.price), money(r.upsell.diff)
      );
    }

    var box = el('#vs');
    if (!r.compare) { box.hidden = true; } else {
      var cp = r.compare;
      box.hidden = false;
      el('#vs-a-name').textContent = cp.base.name;
      el('#vs-a-note').textContent = cp.added.length
        ? fmt(txt('needBuy', 'треба докупити: %s'), cp.added.join(', '))
        : txt('needNothing', 'докуповувати нічого');
      el('#vs-a-sum').textContent = money(cp.altTotal);
      el('#vs-b-name').textContent = cp.target.name;
      el('#vs-b-sum').textContent = money(cp.target.price);
      /* Економія буває і відʼємною — якщо прайс так складеться.
         Малювати «економію» на мінусі було б брехнею. */
      var save = el('#save'), eq = el('#vs-equal');
      save.hidden = cp.save <= 0;
      eq.hidden = cp.save > 0;
      if (cp.save > 0) el('#save-sum').textContent = money(cp.save);
      else if (cp.save === 0) eq.textContent = txt('noDiff', 'Різниці у вартості немає');
      else eq.textContent = fmt(txt('cheaperApart', 'Окремими заняттями вийде дешевше на %s'), money(-cp.save));
    }

    /* А1 всередині обраного курсу — чекбокс вимикаємо, а не ігноруємо мовчки */
    D.documents.forEach(function (d) {
      var row = el('#doc-' + d.id);
      if (!row) return;
      var inCourse = r.course.docs.indexOf(d.id) >= 0;
      var input = row.querySelector('input');
      input.disabled = inCourse;
      row.classList.toggle('is-off', inCourse);
      var note = row.querySelector('.doc-note');
      note.hidden = !inCourse;
      note.textContent = fmt(txt('inCourse', 'У курсі %s — вже включено'), r.course.name);
    });

    D.extras.forEach(function (x) {
      el('#out-' + x.id).textContent = hours(state.extras[x.id] || 0);
    });
  }

  /* ── Події ─────────────────────────────────────────────── */
  function bind() {
    el('#courses').addEventListener('change', function (e) {
      if (e.target.name !== 'course') return;
      state.course = e.target.value;
      render();
    });

    el('#extras').addEventListener('click', function (e) {
      var b = e.target.closest('button[data-extra]');
      if (!b) return;
      var id = b.getAttribute('data-extra');
      var x = byId(D.extras, id);
      var v = (state.extras[id] || 0) + Number(b.getAttribute('data-d'));
      state.extras[id] = Math.max(0, Math.min(x.max || 20, v));
      render();
    });

    el('#docs').addEventListener('change', function (e) {
      var i = e.target.closest('input[data-doc]');
      if (!i) return;
      state.docs[i.getAttribute('data-doc')] = i.checked;
      render();
    });
  }

  /* На статичних макетах прайс лежить файлом поруч; у WordPress тема
     підставляє адресу ендпоінта. Схема відповіді однакова, тож код
     нижче в обох випадках той самий. */
  var SRC = window.FR_PRICING_URL || 'data/pricing.json';

  fetch(SRC, { cache: 'no-cache' })
    .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
    .then(function (data) {
      D = data;
      if (D.custom && D.custom.enabled) {
        CUSTOM = {
          id: D.custom.id || 'custom', name: D.custom.name,
          badge: D.custom.badge, note: D.custom.note, cta: D.custom.cta,
          icon: D.custom.icon || 'i-layers',
          price: 0, mix: {}, docs: [], custom: true
        };
      }
      /* Знижки, яких калькулятор не рахує. Одного разу: від вибраного
         курсу вони не залежать, а перемальовувати нерухоме — зайве. */
      var more = document.getElementById('promo-more');
      if (more && D.promosManual && D.promosManual.length) {
        more.innerHTML = D.promosManual.map(function (p) {
          return '<b>' + p.title + ' ' + p.value + '</b> — ' + p.text;
        }).join('<br>');
        more.hidden = false;
      }

      state.course = (D.compare && D.compare.target) || D.courses[D.courses.length - 1].id;
      renderInputs();
      bind();
      render();
      root.classList.add('ready');
    })
    .catch(function (err) {
      root.classList.add('failed');
      var box = el('#calc-error');
      if (box) {
        box.hidden = false;
        box.textContent = fmt(txt('loadFailed', 'Не вдалося завантажити прайс (%s). Ціни — на сторінці курсів.'), err.message);
      }
    });
})();
