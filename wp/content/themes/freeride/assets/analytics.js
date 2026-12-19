/**
 * Шар подій.
 *
 * Сторінка кличе frTrack('booking_success', {...}) і більше ні про що
 * не знає. Події завжди йдуть у dataLayer — звідти їх розбирає GTM.
 * Коли GTM не підключений, дублюємо в gtag і fbq напряму, інакше
 * події просто нікуди не потраплять.
 *
 * У параметрах немає й не повинно бути імені, телефону, пошти чи
 * коментаря: рекламні системи таке забороняють, і ТЗ теж (розділ 21).
 */
(function () {
	'use strict';

	var on = window.FR_AN || {};

	/**
	 * Джерело переходу — звідки людина прийшла на сайт.
	 *
	 * Запам'ятовуємо найперший крок у цій сесії: далі вона ходить по
	 * сторінках, і адреса з мітками вже нічого не скаже. Потрібне це
	 * не для звітів, а для заявки: менеджер бачить у чаті рядок
	 * «instagram · bio» поруч із телефоном.
	 *
	 * Лежить у sessionStorage, а не в кукі. Нічого не переживає
	 * закриття вкладки, нікуди не надсилається саме по собі й згоди
	 * не потребує — на відміну від лічильників, які чекають на
	 * «Дозволити». Ціна цього чесна: хто прийшов сьогодні, а написав
	 * за три дні, порахується як прямий захід.
	 */
	var SRC = 'fr_src';

	function source() {
		try {
			return window.sessionStorage.getItem(SRC) || '';
		} catch (e) {
			return '';
		}
	}

	window.frSource = source;

	(function remember() {
		var store;
		try {
			store = window.sessionStorage;
			if (store.getItem(SRC)) return;   // перший крок уже записано
		} catch (e) {
			return;   // приватний режим чи заборонене сховище — просто мовчимо
		}

		var q = new URLSearchParams(window.location.search);
		var from = (q.get('utm_source') || '').trim();
		var how = (q.get('utm_medium') || '').trim();
		var what = (q.get('utm_campaign') || '').trim();

		// Переходи часто приходять без міток, зате зі своїм номером кліку.
		// gclid буває лише в Google Ads, тож це напевно реклама. А от
		// fbclid Meta дописує до будь-якого вихідного посилання — і до
		// звичайного допису теж, — тому рекламою його звати не можна.
		if (!from && q.get('gclid')) { from = 'google'; how = how || 'реклама'; }
		if (!from && q.get('fbclid')) { from = 'facebook'; how = how || 'перехід'; }
		if (!from && q.get('igshid')) { from = 'instagram'; how = how || 'перехід'; }

		if (!from && document.referrer) {
			try {
				var host = new URL(document.referrer).hostname.replace(/^www\./, '');
				if (host && host !== window.location.hostname) {
					from = host;
					how = how || 'перехід';
				}
			} catch (e) { /* кривий referrer — не біда */ }
		}

		if (!from) { from = 'прямий захід'; }

		store.setItem(SRC, [from, how, what].filter(Boolean).join(' · ').slice(0, 120));
	}());

	// Кладемо джерело у форму заявки: так воно доїде разом із нею і
	// стане видно в адмінці та в чаті. Форм на сторінці буває кілька.
	document.addEventListener('DOMContentLoaded', function () {
		var v = source();
		if (!v) return;
		Array.prototype.forEach.call(
			document.querySelectorAll('input[name="fr_ref"]'),
			function (i) { i.value = v; }
		);
	});

	// Назви подій Meta відрізняються від наших — зіставляємо лише ті,
	// для яких у Meta є стандартна подія. Решта піде як custom.
	var META = {
		booking_start: 'InitiateCheckout',
		booking_success: 'Lead',
		lead_submit: 'Lead',
		view_course: 'ViewContent'
	};

	function track(name, params) {
		params = params || {};

		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(Object.assign({ event: name }, params));

		if (!on.gtm && on.ga4 && typeof window.gtag === 'function') {
			window.gtag('event', name, params);
		}
		// Clarity: подія лишає мітку на записі сесії, і потім у їхньому
		// інтерфейсі можна подивитися саме ті візити, де людина почала
		// запис і не завершила. Воно не залежить від GTM.
		if (on.clarity && typeof window.clarity === 'function') {
			window.clarity('event', name);
		}

		if (!on.gtm && on.pixel && typeof window.fbq === 'function') {
			if (META[name]) {
				window.fbq('track', META[name], params);
			} else {
				window.fbq('trackCustom', name, params);
			}
		}
	}

	window.frTrack = track;

	// Перегляд курсу: дані приходять із сервера, бо ціна й код курсу
	// живуть у полях, а не в розмітці.
	if (window.FR_AN_VIEW) {
		track('view_course', window.FR_AN_VIEW);
	}

	// Заявка з форми зв'язку. Сигнал беремо не з натискання кнопки,
	// а з ?fr=ok після перезавантаження: лише тоді сервер справді
	// прийняв заявку, а не відхилив за телефоном чи приманкою.
	if (/[?&]fr=ok(&|$)/.test(window.location.search)) {
		track('lead_submit', { page: window.location.pathname });
	}

	// Дзвінок і месенджер — звернення до адміністратора, їх вимагає ТЗ.
	// Слухаємо на документі: кнопки зв'язку з'являються й зникають
	// разом із віджетом, вішати обробник на кожну було б марно.
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a) return;

		var href = a.getAttribute('href') || '';

		if (href.indexOf('#booking') > -1 || href.indexOf('#final') > -1) {
			// «Натискання Записатися» з ТЗ. Сама форма далі повідомить
			// про booking_start, коли людина вибере годину.
			track('cta_booking', { place: place(a), label: (a.textContent || '').trim().slice(0, 40) });
		}

		if (href.indexOf('tel:') === 0) {
			track('call_click', { place: place(a) });
		} else if (/^(https?:)?\/\/(t\.me|wa\.me|api\.whatsapp\.com|m\.me)\//.test(href)) {
			track('messenger_click', { place: place(a), channel: channel(href) });
		}
	}, true);

	function place(a) {
		if (a.closest('header')) return 'шапка';
		if (a.closest('footer')) return 'підвал';
		if (a.closest('.contact-rail, .contact-widget')) return 'віджет';
		return 'сторінка';
	}

	function channel(href) {
		if (href.indexOf('t.me') > -1) return 'telegram';
		if (href.indexOf('m.me') > -1) return 'messenger';
		return 'whatsapp';
	}
})();
