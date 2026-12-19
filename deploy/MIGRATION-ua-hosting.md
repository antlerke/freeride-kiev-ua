# Переїзд на «Хостинг Україна» (ukraine.com.ua)

Сайт зараз живе на VPS у Hetzner у трьох контейнерах (`wp`, `db`, `cli`),
назовні його пускає nginx хоста. На шаред-хостингу так не буде: **Docker
у них у списку непідтримуваних технологій**. Тому WordPress переїжджає
просто в теку сайту, а тема й плагін приїжджають у неї з git.

Усе, що для цього потрібно з боку коду, вже зроблено (`wp/lib.sh`,
`FR_MODE=host`, `wp/shared/`, `deploy/redirects/redirects.htaccess`).
Нижче — порядок дій на самому хостингу.

## Що в них є, а чого немає

Перевірено в їхній документації 09.12.2026:

| | |
|---|---|
| wp-cli | **є з коробки**, команда `wp` ([wiki](https://www.ukraine.com.ua/wiki/hosting/cms/wordpress/plugins/wp-cli/)) |
| SSH | є, плюс WebSSH у браузері ([wiki](https://www.ukraine.com.ua/wiki/hosting/cli/ssh/connect/)) |
| PHP | 5.2–8.6, версія для сайту й **окремо для консолі** ([сайт](https://www.ukraine.com.ua/wiki/hosting/php/version/), [консоль](https://www.ukraine.com.ua/wiki/hosting/cli/php-version-change/)) |
| MySQL | 5.7 і 8.4 ([wiki](https://www.ukraine.com.ua/wiki/hosting/general/supported-technologies/)) |
| Apache | за замовчуванням, `.htaccess` працює; є `mod_expires`, `mod_deflate`, `mod_headers`, `mod_rewrite` ([модулі](https://www.ukraine.com.ua/wiki/hosting/web-servers/apache/modules/)) |
| HTTP/2 | **увімкнено за замовчуванням** ([wiki](https://www.ukraine.com.ua/wiki/hosting/web-servers/http-2/)) |
| gzip / brotli | є ([wiki](https://www.ukraine.com.ua/wiki/hosting/web-servers/compression/)) |
| Let's Encrypt | у панелі ([wiki](https://www.ukraine.com.ua/wiki/hosting/security/ssl/install/lets-encrypt/)) |
| cron | у панелі ([wiki](https://www.ukraine.com.ua/wiki/hosting/cron/add/)) |
| git, rsync | є в консолі ([git](https://www.ukraine.com.ua/wiki/hosting/cli/own-git-server/), [rsync](https://www.ukraine.com.ua/wiki/hosting/cli/rsync/)) |
| **Docker** | **немає** — тому й увесь цей документ |
| PHP-FPM, Node.js-застосунки | тільки на бізнес-хостингу; нам не потрібні |

Віртуального тарифу досить: сайту потрібні лише PHP і MySQL.

У `.htaccess` там не можна: `Options +FollowSymLinks` (замінюється на
`+SymLinksIfOwnerMatch`), `AllowOverride`, блоки `IfVersion`,
`RewriteMap` ([wiki](https://www.ukraine.com.ua/wiki/hosting/web-servers/apache/htaccess/unsupported-options/)).
У наших файлах нічого з цього немає — перевірено.

## Розкладка на хостингу

```
~/freeride.kiev.ua/
    www/                     ← корінь сайту: WordPress + wp-content
    fr-config.php            ← налаштування (з git, wp/shared/)
    fr-secrets.php           ← ключі, права 600, у git НЕ потрапляє
~/src/freeride-kiev-ua/      ← клон репозиторію, поза коренем сайту
```

Тема й плагін лежать у двох місцях: майстер-копія в клоні, робоча —
в `www/wp-content/`. `deploy.sh` переносить першу в другу через
`rsync --delete`. Симлінками не робимо: WordPress із симлінкованими
плагінами подекуди губить шляхи, а `open_basedir` на шаред-хостингу
додає своїх сюрпризів.

## Порядок дій

### 1. У панелі хостингу

1. Створити сайт `freeride.kiev.ua`. Поки DNS не переведено, працюємо
   за **сервісною адресою** хостингу — вона видається одразу.
2. PHP **8.3** для сайту і **та сама версія для консолі** (це два різні
   перемикачі; якщо їх розвести, `wp` і сайт побачать різні PHP).
3. Створити базу й користувача. Записати назву, логін, пароль.
4. SSH-доступ: додати свій ключ.

### 2. Перенести код

```bash
ssh user@хостинг
mkdir -p ~/src && cd ~/src
git clone https://github.com/antlerke/freeride-kiev-ua.git
cd ~/freeride.kiev.ua
wp core download --locale=uk --path=www
```

### 3. wp-config і секрети

```bash
cd ~/freeride.kiev.ua/www
wp config create --dbname=НАЗВА --dbuser=ЛОГІН --dbpass=ПАРОЛЬ \
  --dbhost=localhost --dbcharset=utf8mb4 --dbcollate=utf8mb4_unicode_520_ci \
  --locale=uk
cp ~/src/freeride-kiev-ua/wp/shared/fr-config.php ..
cp ~/src/freeride-kiev-ua/wp/shared/fr-secrets.example.php ../fr-secrets.php
chmod 600 ../fr-secrets.php
# вписати в ../fr-secrets.php чотири значення (їх джерело — wp/.env на VPS)
```

Збірка `utf8mb4_unicode_520_ci` — не випадкова: саме така на тестовій
базі, і MySQL 8.4 її розуміє. Якби база була на свіжій MariaDB із
збіркою `utf8mb4_uca1400_*`, дамп у MySQL просто не заліз би.

Далі додати в `wp-config.php` один рядок **перед**
`require_once ABSPATH . 'wp-settings.php';`:

```php
require_once dirname( __DIR__ ) . '/fr-config.php';
```

### 4. Налаштування скриптів

```bash
cd ~/src/freeride-kiev-ua/wp
cp .env.example .env && chmod 600 .env
```

У `.env`:

```
FR_MODE=host
WP_PATH=/home/ВАШ_ЛОГІН/freeride.kiev.ua/www
SITE_URL=https://сервісна-адреса-хостингу
```

Ключі Appointer і бота в цьому `.env` не потрібні — на шаред-хостингу
їх читає `fr-secrets.php` (і веб, і `wp` однаково).

### 5. Контент

Сід створює сторінки й курси з нуля, але **відгуки, медіатека й правки
контент-менеджера живуть лише в базі**. Тому переносимо базу й
завантаження з тестового сервера, а сід проганяємо вже після.

На VPS:

```bash
cd /opt/freeride/wp
docker compose -f docker-compose.yml -f docker-compose.prod.yml \
  exec -T cli wp db export - > /tmp/fr.sql
```

Забрати `/tmp/fr.sql` і `/opt/freeride/wp/content/uploads/` на хостинг
(`rsync -az`), далі на хостингу:

```bash
cd ~/freeride.kiev.ua/www
wp db import /path/to/fr.sql
wp search-replace 'https://freeride.78-46-233-40.nip.io' 'https://СЕРВІСНА_АДРЕСА' --all-tables-with-prefix --precise
rsync -a /path/to/uploads/ wp-content/uploads/
```

### 6. Деплой

```bash
cd ~/src/freeride-kiev-ua/wp
./deploy.sh
```

Він сам перенесе тему й плагін у корінь сайту, доставить сторонні
плагіни (SCF, Polylang, Yoast) і проженe сіди. Далі кожне оновлення —
`git pull && ./deploy.sh`, як і на VPS.

> **Перший прогін сіду на новій базі** нічого не зіпсує: засувка
> (`inc/seed-guard.php`) бачить відбитки, які приїхали разом із базою,
> і правки контент-менеджера не чіпає.

### 7. `.htaccess` кореня

WordPress пише свій блок сам (`wp rewrite flush --hard`). Наші правила
кладемо **перед** ним — усе поза блоком `# BEGIN WordPress` WordPress
не чіпає:

```bash
cd ~/freeride.kiev.ua/www
cat ~/src/freeride-kiev-ua/deploy/redirects/redirects.htaccess .htaccess > /tmp/ht && mv /tmp/ht .htaccess
```

Це 34 правила `301` зі старих адрес і 101 `410` на видалені розділи.
Перевірено на живому Apache: редіректи йдуть із фрагментом
(`/motopark/` → `/pro-nas/#motopark`), `410` ловить і префікси
(`/blog/щось/`), а живі сторінки лишаються недоторканими.

Строки кешування для `wp-content` (`mod_expires`) приїжджають разом із
деплоєм — це `wp/content/.htaccess`.

### 8. cron

У `fr-config.php` вбудований `wp-cron` вимкнено (`DISABLE_WP_CRON`), бо
на шаред-хостингу він смикається на кожному відкритті сторінки й це
окрема відома причина перевантаження. Замість нього завдання в панелі,
раз на 15 хвилин:

```
/usr/local/php82/bin/php /home/freerid/freeride.kiev.ua/www/wp-cron.php
```

(точний шлях до PHP покаже `wp --info` у консолі)

**Команда має бути однією програмою з аргументами, без оболонки.** Панель
не віддає рядок `sh`, а запускає його як одну програму, тож `cd … && …`,
конвеєри й перенаправлення `>/dev/null` не працюють: виконавець шукає
програму на ім'я `cd`, не знаходить і виходить з кодом 127. У списку
завдань при цьому стоїть «Completed», бо запуск формально завершився.
Тому шлях до `wp-cron.php` пишемо повністю, а в формі вмикаємо галочку
**«Do not try to find the right handler for specified command and run it
as is»**. Ознака, що команда правильна: панель відносить завдання до
групи з назвою сайту, а не до «Other».

Перевірка, що cron справді працює (а не просто «Completed»):

```
wp cron event list
```

Якщо серед подій є прострочені й після чергової чверті години час
наступного запуску не зрушив — cron не виконується.

### 9. Перемикання домену

Коли сайт за сервісною адресою перевірено:

1. Перевести DNS `freeride.kiev.ua` на хостинг.
2. У панелі — Let's Encrypt і редірект на HTTPS.
3. У `fr-config.php` повернути `WP_HOME` на `https://freeride.kiev.ua`
   (там уже так і написано — правити треба лише якщо тимчасово міняли).
4. `wp search-replace` зі сервісної адреси на справжній домен.
5. Індексацію вмикає `init.sh` на кожному деплої, окремо робити нічого
   не треба. Варто лише переконатися: `wp option get blog_public` → `1`.
6. Прибрати базову авторизацію — вона лишається тільки на VPS.
7. **В Appointer оновити адресу вебхука** на новий домен, інакше записи
   з CRM перестануть доходити.

## Що перевірити після переїзду

- [ ] PageSpeed Insights: мобільний і десктоп у зеленому (на VPS було 100/100)
- [ ] HTTP/2 віддається (їхній сервер має сам)
- [ ] Шрифти віддаються з `wp-content` зі строком кешування
- [ ] Обидві мови: `/` і `/en/`, перемикач, hreflang
- [ ] Форма заявки → лист у Telegram-чат школи
- [ ] Запис через Appointer → і сторінка, і вебхук
- [ ] Десяток адрес зі старого сайту з карти редіректів
- [ ] `wp fr` команди працюють у консолі хостингу

## Як це пройшло насправді, 10.12.2026

Переїзд зроблено. Нижче — розбіжності з планом вище; план лишаю як є,
бо він писався наосліп, а це — те, що з'ясувалося руками.

**DNS міняти не довелося.** Домен уже дивився на цей хостинг: старий
сайт жив тут же, у `~/freeride.kiev.ua/www`. Тому замість пункту 9 було
просто перейменування тек:

```
mv ~/freeride.kiev.ua/www ~/freeride.kiev.ua/www-old
mv ~/freeride.kiev.ua/www-new ~/freeride.kiev.ua/www
```

Простій — частки секунди. Стара тека лишається поруч, відкат — той
самий `mv` назад.

**PHP перемикається не з першого разу.** Версія для сайту одна, у
«PHP settings (php.ini)»; окремого перемикача для консолі немає, вона
й так віддавала 8.2. Після першого збереження панель перегенерувала
`~/.system/php/<сайт>.ini` із першим рядком `; @php_version=php82`,
але веб ще десять хвилин віддавав 7.4.33 — не кеш, не `.htaccess`, не
застряглі `lsphp`. Повторне збереження тієї ж форми застосувало зміну
за секунди. Якщо версія «не їде» — просто збережіть ще раз.

Поки веб на 7.4, новий сайт не підніметься: у коді є `str_starts_with`
і `str_ends_with` (PHP 8.0+), зокрема в `template-tags.php`, який
виконується на кожній сторінці.

**Шлях до PHP** — `/usr/local/php82/bin/php` (вище в розділі про cron
написано `php83`; орієнтуйтеся на `which php`).

**`open_basedir` за замовчуванням вимкнено**, тож `fr-config.php` над
коренем сайту читається. Якщо колись увімкнуть — вибирати
`/home/freerid/freeride.kiev.ua`, а не `.../www`, інакше PHP не дістане
ні конфіг, ні секрети.

**Кешування статики `.htaccess` не керує.** Файли з розширень у полі
«Static files» (там є `css`, `js`, `woff2`, `webp`) віддає nginx, і для
них `.htaccess` не обробляється — ні `mod_expires`, ні `mod_rewrite`.
Наш `wp-content/.htaccess` на них не діє взагалі. Строк задається в
«Site settings → Caching»; виставлено рік.

**cron.** Завдання в планувальнику акаунта, `*/15 * * * *`. У формі
треба увімкнути прапорець «виконувати команду як є», інакше панель
намагається сама добрати обробник.

### Результат перевірки

- [x] 22 адреси в обох мовах — усі 200; `www` і `http` зводяться на канонічну
- [x] Редіректи зі старого сайту працюють, `/blog/` віддає 410
- [x] SEO-аудит: 43 сторінки з 44 чисті (зауваження — довжина тайтла головної)
- [x] Appointer: ключ `site-prod` читає всі 8 послуг із бойового сайту
- [x] Вебхук переставлено на бойовий домен, Health OK, підпис перевіряється
- [x] Telegram: тестове повідомлення дійшло
- [x] `wp fr` працює в консолі хостингу
- [ ] PageSpeed — міряти після того, як застосується кешування
