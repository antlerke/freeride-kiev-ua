<?php
/**
 * ЗРАЗОК. Справжній файл називається fr-secrets.php, лежить на рівень
 * вище кореня сайту (поряд із fr-config.php), має права 600 і в git
 * не потрапляє НІКОЛИ.
 *
 *     cp fr-secrets.example.php ~/freeride.kiev.ua/fr-secrets.php
 *     chmod 600 ~/freeride.kiev.ua/fr-secrets.php
 *     # і вписати значення
 *
 * Значення ті самі, що в wp/.env на VPS. Де їх узяти — написано
 * в wp/.env.example.
 *
 * putenv(), а не define(): плагін читає ці змінні через getenv()
 * (inc/appointer.php, inc/notify.php), однаково в вебі й у wp-cli.
 */

putenv( 'FR_APPOINTER_KEY=' );
putenv( 'FR_APPOINTER_WEBHOOK_SECRET=' );
putenv( 'FR_TG_BOT_TOKEN=' );
putenv( 'FR_TG_CHAT_ID=' );
