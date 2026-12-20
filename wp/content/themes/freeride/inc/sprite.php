<?php
/**
 * Спрайт іконок.
 *
 * Один <svg> з усіма піктограмами виводиться раз на сторінку, далі
 * розмітка посилається на них через <use href="#i-...">. Так браузер
 * не вантажить десятки окремих файлів, а колір задається звичайним
 * currentColor.
 *
 * Разом з іконками тут лежить карта систем координат — див. tools/build-sprite.py.
 *
 * ЗГЕНЕРОВАНО, руками не правити: python3 wp/tools/build-sprite.py
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @return array<string,string> id іконки → viewBox */
function fr_icon_boxes(): array {
	return [
		'i-arrow' => '0 0 20 20',
		'i-barshield' => '0 0 585 468',
		'i-bolt' => '0 0 28 28',
		'i-cal' => '0 0 24 24',
		'i-calc' => '0 0 28 28',
		'i-cap' => '0 0 28 28',
		'i-cert' => '0 0 28 28',
		'i-chart' => '0 0 28 28',
		'i-check' => '0 0 22 22',
		'i-check-sm' => '0 0 16 16',
		'i-chev' => '0 0 20 20',
		'i-city' => '0 0 28 28',
		'i-clock' => '0 0 20 20',
		'i-cone' => '0 0 28 28',
		'i-doc' => '0 0 28 28',
		'i-ext' => '0 0 20 20',
		'i-fb' => '0 0 22 22',
		'i-gauge' => '0 0 28 28',
		'i-google' => '0 0 22 22',
		'i-headset' => '0 0 28 28',
		'i-helmet' => '0 0 28 28',
		'i-id' => '0 0 28 28',
		'i-ig' => '0 0 22 22',
		'i-jacket' => '0 0 28 28',
		'i-layers' => '0 0 28 28',
		'i-mail' => '0 0 22 22',
		'i-medal' => '0 0 28 28',
		'i-moto' => '0 0 28 28',
		'i-people' => '0 0 28 28',
		'i-phone' => '0 0 22 22',
		'i-piggy' => '0 0 28 28',
		'i-pin' => '0 0 28 28',
		'i-play' => '0 0 20 20',
		'i-quote' => '0 0 22 22',
		'i-road' => '0 0 28 28',
		'i-scooter' => '0 0 28 28',
		'i-shield' => '0 0 28 28',
		'i-star' => '0 0 18 18',
		'i-target' => '0 0 28 28',
		'i-tg' => '0 0 22 22',
		'i-viber' => '0 0 22 22',
		'i-wa' => '0 0 22 22',
		'i-wrench' => '0 0 28 28',
		'i-x' => '0 0 22 22',
		'i-yt' => '0 0 22 22',
	];
}

function fr_sprite(): void {
	?>
	<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
		<g id="i-arrow"><path d="M3 10h14m-5.5-5.5L17 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-barshield"><path d="M287 0L296 0L311 16L313 16L325 27L341 36L342 38L346 39L347 41L377 55L403 64L412 65L427 70L457 75L489 77L489 131L474 139L466 147L461 157L461 163L585 163L585 320L462 320L461 322L463 328L473 340L475 340L483 347L486 347L494 352L504 354L505 356L471 389L469 389L459 399L457 399L454 403L452 403L449 407L432 418L426 424L422 425L412 433L408 434L394 444L386 447L385 449L355 464L347 466L346 468L238 468L200 450L199 448L191 445L169 430L165 429L150 417L142 413L135 406L133 406L119 393L117 393L78 356L79 354L92 351L108 342L119 330L122 323L121 320L0 320L0 163L123 163L122 156L118 148L108 138L95 132L95 77L127 75L156 70L184 63L186 61L209 54L240 39L244 35L257 28L268 18L270 18L278 9L280 9ZM290 52L295 53L297 56L299 56L312 66L316 67L320 71L328 74L329 76L332 76L333 78L344 82L345 84L360 89L364 92L376 95L378 97L422 107L449 108L449 110L441 118L441 120L437 123L437 125L431 132L422 152L421 163L163 163L162 155L154 135L152 134L150 128L147 126L144 120L134 110L134 108L152 108L178 104L222 91L263 71L264 69L282 59ZM29 199L555 199L556 284L28 284L27 200ZM164 320L420 320L427 338L441 353L447 356L449 360L446 361L437 370L435 370L432 374L427 376L420 383L406 391L404 394L398 396L396 399L369 413L368 415L320 436L290 444L250 431L224 418L221 418L220 416L206 410L205 408L181 395L179 392L175 391L173 388L165 384L163 381L161 381L147 369L145 369L142 365L140 365L134 358L141 354L144 350L146 350L155 340Z" fill="currentColor" fill-rule="evenodd"/></g>
		<g id="i-bolt"><path d="M15.8 2.5 6 15.6h6.4L12.2 25.5 22 12.4h-6.4l.2-9.9Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></g>
		<g id="i-cal"><rect x="2.5" y="4.5" width="19" height="17" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="M2.5 9.5h19M7.5 2v5M16.5 2v5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-calc"><rect x="4" y="2.5" width="20" height="23" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><rect x="8" y="6.5" width="12" height="5" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9 16h.01M14 16h.01M19 16h.01M9 21h.01M14 21h.01M19 21h.01" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></g>
		<g id="i-cap"><path d="M14 4 2.5 9.5 14 15l11.5-5.5L14 4Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M7.5 12v6c0 1.9 2.9 3.4 6.5 3.4s6.5-1.5 6.5-3.4v-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M25.5 9.5v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-cert"><rect x="4.5" y="3" width="15" height="19" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8.5 9h7M8.5 13h7M8.5 17h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="20.5" cy="19" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M18.4 22.4 17.6 26l2.9-1.6 2.9 1.6-.8-3.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></g>
		<g id="i-chart"><path d="M4 23v-7M11 23V8M18 23v-11M25 23V5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></g>
		<g id="i-check"><circle cx="11" cy="11" r="10" fill="currentColor"/><path d="m6.4 11.2 3.2 3.2 5.9-6.1" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-check-sm"><path d="m3.4 8.6 3.2 3.2 6.2-6.4" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-chev"><path d="m5 8 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-city"><path d="M3 24V11h8v13M11 24V5h11v19M3 24h22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/><path d="M6 15h2M6 19h2M15 9h3M15 13h3M15 17h3" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></g>
		<g id="i-clock"><circle cx="10" cy="10" r="8.6" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10 5.2V10l3.4 2.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></g>
		<g id="i-cone"><path d="M14 4 20.8 22H7.2L14 4Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M10.6 13h6.8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M4.5 24h19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-doc"><rect x="5.5" y="3" width="17" height="22" rx="2.6" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9.5 9.5h9M9.5 14h9M9.5 18.5h5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-ext"><path d="M8.5 4.5H4.5V16H16v-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M11.5 4.5H16V9M16 4.5 9.6 10.9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-fb"><circle cx="11" cy="11" r="8.4" fill="none" stroke="currentColor" stroke-width="1.8"/><path transform="translate(7.71 5.5) scale(.0214844)" d="M80 299.3V512h116V299.3h86.5l18-97.8H196v-34.6c0-51.7 20.3-71.5 72.7-71.5c16.3 0 29.4.4 37 1.2V7.9C291.4 4 256.4 0 236.2 0C129.3 0 80 50.5 80 159.4v42.1H6v97.8h74z" fill="currentColor"/></g>
		<g id="i-gauge"><path d="M4 21a11 11 0 1 1 20 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="m14 15 5.2-5.2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="14" cy="16.6" r="2" fill="currentColor"/></g>
		<g id="i-google"><path d="M11 9.1V13h5.5c-.25 1.45-1.8 4.2-5.5 4.2a6.2 6.2 0 1 1 0-12.4c1.78 0 2.97.76 3.65 1.42l2.48-2.4A9.65 9.65 0 0 0 11 1.2a9.8 9.8 0 1 0 0 19.6c5.66 0 9.4-3.98 9.4-9.58 0-.65-.07-1.14-.16-1.62L11 9.1Z" fill="currentColor"/></g>
		<g id="i-headset"><path d="M5 17v-3a9 9 0 0 1 18 0v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><rect x="2.6" y="15.4" width="5.4" height="8" rx="2.4" fill="none" stroke="currentColor" stroke-width="2"/><rect x="20" y="15.4" width="5.4" height="8" rx="2.4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M23 23.4v.6a2.6 2.6 0 0 1-2.6 2.6H15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-helmet"><path d="M3.5 16.5a10.5 10.5 0 1 1 21 0c0 1.5-.4 2.6-1.6 3l-7.6 2.4a4 4 0 0 1-4.6-1.7L9 17.5H5a1.5 1.5 0 0 1-1.5-1Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 16.5c0-4 2.6-7 6.5-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-id"><rect x="2.5" y="5.5" width="23" height="17" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="9.5" cy="12.5" r="2.8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M5.5 19c.6-2 2-3 4-3s3.4 1 4 3M16.5 11h6M16.5 15h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-ig"><rect x="2.6" y="2.6" width="16.8" height="16.8" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="11" cy="11" r="4.1" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="15.7" cy="6.3" r="1.15" fill="currentColor"/></g>
		<g id="i-jacket"><path d="M10.5 4 5 6.8V23h18V6.8L17.5 4 14 7l-3.5-3Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M14 7.4V23M9.6 10.6v4.2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-layers"><path d="M14 3 2.5 9 14 15l11.5-6L14 3Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m2.5 15 11.5 6 11.5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m2.5 20.5 11.5 6 11.5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></g>
		<g id="i-mail"><rect x="2.3" y="4.4" width="17.4" height="13.2" rx="2.6" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="m3.4 6.4 7.6 5.3 7.6-5.3" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-medal"><circle cx="14" cy="11" r="7.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m14 7.2 1.3 2.6 2.9.4-2.1 2 .5 2.9-2.6-1.4-2.6 1.4.5-2.9-2.1-2 2.9-.4L14 7.2Z" fill="currentColor"/><path d="m9.5 18-2 8 6.5-3 6.5 3-2-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></g>
		<g id="i-moto"><circle cx="6" cy="18" r="4.4" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="22" cy="18" r="4.4" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M6 18h5l5.5-7h4M14 11h-4M19 11l3 7M17.5 7.5h3" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-people"><circle cx="10.5" cy="9" r="4.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="20" cy="10.5" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M2.5 23c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M21 16.5c2.8.5 4.5 2.9 4.5 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-phone"><path d="M19.4 15.7v2.6a1.75 1.75 0 0 1-1.9 1.75 17 17 0 0 1-7.4-2.63 16.7 16.7 0 0 1-5.1-5.1A17 17 0 0 1 2.35 4.9 1.75 1.75 0 0 1 4.1 3h2.6a1.75 1.75 0 0 1 1.75 1.5c.11.84.31 1.66.6 2.45a1.75 1.75 0 0 1-.39 1.84l-1.1 1.1a14 14 0 0 0 5.25 5.25l1.1-1.1a1.75 1.75 0 0 1 1.84-.39c.79.29 1.61.49 2.45.6a1.75 1.75 0 0 1 1.5 1.78Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-piggy"><path d="M24 13.4c0-4.3-4.5-7.4-10-7.4-1.4 0-2.7.2-3.9.6L7.4 4.6c-.6-.4-1.4 0-1.4.8v3.3A7.7 7.7 0 0 0 4 13.4c0 2.5 1.3 4.7 3.4 6.1V23c0 .6.4 1 1 1h2.2c.6 0 1-.4 1-1v-1.2c.8.1 1.6.2 2.4.2s1.6-.1 2.4-.2V23c0 .6.4 1 1 1h2.2c.6 0 1-.4 1-1v-3.5c2.1-1.4 3.4-3.6 3.4-6.1Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="19" cy="12.4" r="1.3" fill="currentColor"/><path d="M24 11.8h2.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-pin"><path d="M14 25.5s8.4-7.4 8.4-13.6a8.4 8.4 0 1 0-16.8 0C5.6 18.1 14 25.5 14 25.5Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="14" cy="11.7" r="3.2" fill="none" stroke="currentColor" stroke-width="2"/></g>
		<g id="i-play"><path d="M6.8 3.6 16.4 10l-9.6 6.4V3.6Z" fill="currentColor"/></g>
		<g id="i-quote"><path d="M3 15.6c0-5.1 2.4-8.8 6.9-10.8l1 2.2c-2.9 1.4-4.3 3.1-4.6 5.1h3.2V19H3v-3.4Zm10 0c0-5.1 2.4-8.8 6.9-10.8l1 2.2c-2.9 1.4-4.3 3.1-4.6 5.1H19V19h-6v-3.4Z" fill="currentColor"/></g>
		<g id="i-road"><path d="M9 25 12 3M19 25 16 3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M14 7v3M14 13v3M14 19v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g>
		<g id="i-scooter"><circle cx="6" cy="19" r="3.6" fill="none" stroke="currentColor" stroke-width="1.9"/><circle cx="22" cy="19" r="3.6" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M6 19h9l3-11h-3M18 8l4 11M12 13h5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-shield"><path d="M14 2 3 6v9c0 7 5 10.5 11 12 6-1.5 11-5 11-12V6L14 2Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m9 14 3.6 3.6L19.5 11" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/></g>
		<g id="i-star"><path d="M9 1.2l2.4 4.9 5.4.8-3.9 3.8.9 5.4L9 13.5l-4.8 2.6.9-5.4L1.2 6.9l5.4-.8L9 1.2Z" fill="currentColor"/></g>
		<g id="i-target"><circle cx="14" cy="14" r="11" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="14" cy="14" r="5.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="14" cy="14" r="1.6" fill="currentColor"/></g>
		<g id="i-tg"><path d="M19.9 3.1 2.8 9.7c-.9.35-.86 1.64.05 1.93l4.26 1.35 1.65 4.94c.26.78 1.26.98 1.78.34l2.25-2.78 4.33 3.19c.63.46 1.53.1 1.68-.67l2.78-13.6c.17-.82-.64-1.47-1.68-1.29Zm-3.9 3.4-7.3 5.1-.5 3.5-1.1-3.4 8.9-5.2Z" fill="currentColor"/></g>
		<g id="i-viber"><path d="M11 2.2C6.8 2.2 3.4 5.6 3.4 10.1c0 2.7 1.25 5 3.2 6.5l-.25 2.4c-.06.62.67.99 1.13.56l2.1-2c.46.06.93.09 1.42.09 4.2 0 7.6-3.4 7.6-7.55C18.6 5.6 15.2 2.2 11 2.2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.67 6.17c.23-.13.54-.07.68.15l.79 1.38c.13.23.09.52-.1.69l-.52.51c-.19.18-.23.45-.12.68a6.6 6.6 0 0 0 2.97 2.97c.23.11.51.07.68-.12l.51-.52c.18-.19.46-.23.69-.1l1.38.79c.22.14.29.45.15.68-.48.84-1.43 1.29-2.37 1.1a7.92 7.92 0 0 1-5.75-5.75c-.19-.94.26-1.88 1.1-2.37Z" fill="currentColor"/></g>
		<g id="i-wa"><path d="M11 2.6a8.4 8.4 0 0 0-7.2 12.7l-1.15 4.1 4.2-1.1A8.4 8.4 0 1 0 11 2.6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.5 7.1c.22-.12.52-.07.65.15l.78 1.35c.13.22.09.5-.09.67l-.52.5c-.18.17-.23.44-.12.66a6.6 6.6 0 0 0 2.97 2.97c.22.11.49.06.66-.12l.5-.52c.17-.18.45-.22.67-.09l1.35.78c.22.13.27.43.15.65-.47.84-1.42 1.3-2.35 1.1a7.9 7.9 0 0 1-5.75-5.75c-.2-.93.26-1.88 1.1-2.35Z" fill="currentColor"/></g>
		<g id="i-wrench"><path d="M19.8 4.2a6.6 6.6 0 0 0-8.6 8.6L4 20l4 4 7.2-7.2a6.6 6.6 0 0 0 8.6-8.6l-3.7 3.7-3.9-3.9 3.6-3.8Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></g>
		<g id="i-x"><path transform="translate(3.44 3.27) scale(.0126)" d="M714.163 519.284 1160.89 0h-105.86L667.137 450.887 357.328 0H0l468.492 681.821L0 1227h105.866l409.625-476.782L842.672 1227H1200L714.137 519.284h.026ZM569.165 687.828l-47.468-67.894L144.011 79.694h162.604l292.626 418.667 47.468 67.894L1055.08 1150.3H892.476L569.165 687.854v-.026Z" fill="currentColor"/></g>
		<g id="i-yt"><rect x="1.8" y="4.7" width="18.4" height="12.6" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M9.3 8.3v5.4l4.7-2.7-4.7-2.7Z" fill="currentColor"/></g>
	</defs></svg>
	<?php
}
