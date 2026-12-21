# Форма за запитвания – настройка и експлоатация

Функцията е **изключена по подразбиране** (`INQUIRY_FORM_ENABLED=false`). Докато е изключена, страницата `/contact` показва само телефон и имейл, а `POST /zapitvane` и `/blagodarim` връщат 404.

## Какво прави
- `POST /zapitvane` валидира данните, **първо записва** запитването в базата (таблици `inquiries`, `inquiry_photos`), после праща имейл на собственика.
- Ако имейлът не успее, запитването остава запазено с `notification_status = failed`. В логовете влизат само номерът на запитването и класът на грешката – без телефон, име, съобщение или текст на SMTP грешката.
- Снимки (до 5, до 5 MB, JPG/PNG/WebP, 100–10000 px) се пазят в **частно** хранилище (`storage/app/private/inquiries/...`) със случайни имена. В имейла има **подписани връзки с изтичане** (по подразбиране 72 ч.), не прикачени файлове.
- Защити: CSRF, honeypot поле `hp_note` (извън екрана, с име, което браузърите не попълват автоматично – старото `company_website` се попълваше от autofill и тихо губеше запитвания), лимит по IP (3/мин., 10/час), токен за еднократно изпращане (повторно изпращане със същия токен не създава ново запитване и нов имейл), блокиране на бутона при клик.
- `/blagodarim` се отваря само веднага след успешно изпращане (еднократен flash), има `noindex` и не е в sitemap. Директно отваряне или презареждане препраща към `/contact`.

## Настройки (`.env` на сървъра)
```
INQUIRY_FORM_ENABLED=false          # true само след чеклиста по-долу
INQUIRY_NOTIFY_TO=                  # единственият получател (имейл на собственика)
INQUIRY_PRIVACY_URL=                # по желание: линк към политика за поверителност
INQUIRY_PHOTO_RETENTION_DAYS=30     # колко дни се пазят снимките
INQUIRY_PHOTO_LINK_TTL_HOURS=72     # валидност на връзките в имейла
INQUIRY_RATE_PER_MINUTE=3
INQUIRY_RATE_PER_HOUR=10

APP_ENV=production
APP_DEBUG=false
APP_URL=https://pokrivi-burgas.eu

DB_CONNECTION=mysql                  # или sqlite – базата трябва да съществува
DB_HOST=... DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
SESSION_DRIVER=file                  # 'database' изисква мигрираната таблица sessions
```
Няма копие към Creatium Lab и няма резервен получател: ако `INQUIRY_NOTIFY_TO` липсва, няма изпращане, а запитването се маркира като `failed` и остава в базата.

## SMTP (задължително)
Нужен е реален изпращач (SMTP на хостинга или Brevo/Postmark/Mailgun). Пример:
```
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_SCHEME=tls        # в Laravel 12: smtp за 587/STARTTLS, smtps за 465
MAIL_FROM_ADDRESS="zapitvania@pokrivi-burgas.eu"
MAIL_FROM_NAME="Покриви Бургас"
```
В DNS на домейна трябва да има **SPF, DKIM и DMARC** за изпращащия сървър, иначе писмата отиват в спам. `MAIL_MAILER=log` (стойност по подразбиране) **не праща нищо**.

## PHP настройки (иначе снимките няма да се качват)
`upload_max_filesize = 6M`, `post_max_size = 32M` (5 снимки × 5 MB = 25 MB + полетата), `max_file_uploads = 20`, `memory_limit >= 128M`. Проверка: `php artisan inquiries:check`. При надвишаване на `post_max_size` потребителят вижда страница с телефона (413).

## Повторно изпращане и възстановяване (без queue worker)
Queue worker **не е нужен**: писмото се праща синхронно след записа в базата (`QUEUE_CONNECTION` не се ползва от формата).

Изпращането е синхронно – не се иска worker. За повторни опити и поддръжка добавете **един** cron ред (като потребителя на приложението):
```
* * * * * cd /var/www/pokrivi && php artisan schedule:run >> /dev/null 2>&1
```
Планировчикът изпълнява `inquiries:notify` на всеки 15 мин. и `inquiries:prune-photos` всяка нощ в 03:30. Без cron (или за спешни случаи) ръчно:
```
php artisan inquiries:notify              # повтаря неуспешните/чакащите известия
php artisan inquiries:notify --id=12      # само едно запитване
php artisan inquiries:list --status=new   # таблица със запазените запитвания
php artisan inquiries:list --csv > zapitvania.csv
php artisan inquiries:prune-photos        # изтрива снимки по-стари от срока
```
Запитвания (с телефон) се запазват в базата и когато имейлът е недостъпен – възстановяват се с `inquiries:list`. Резервно копие на базата и на `storage/app/private/inquiries` е препоръчително.

## Чеклист преди включване в продукция
0. `php artisan inquiries:check` – всички редове `OK` (само `WARN` е допустимо). Командата е само за четене и не печата пароли.
1. Базата съществува, `php artisan migrate --force` е минала (таблици `inquiries`, `inquiry_photos`).
2. `INQUIRY_NOTIFY_TO` е имейлът на собственика (потвърден от него).
3. SMTP е настроен; SPF/DKIM/DMARC са валидни. Пуснат е тест от сървъра: `php artisan tinker` → `Mail::raw('тест', fn($m) => $m->to('...')->subject('тест'))` (изпраща се само до собственика, със съгласието му).
4. PHP лимитите са зададени (по-горе), `storage/` е записваем, `storage/app/private` **не** е достъпен през уеб.
5. Политика за поверителност/уведомление за обработка на лични данни е публикувана и `INQUIRY_PRIVACY_URL` сочи към нея (Администратор на данни: данните трябва да ги дадете вие/собственикът – в кода няма измислени).
6. Cron редът е добавен.
7. `INQUIRY_FORM_ENABLED=true`, `php artisan config:clear` (или `config:cache`).
8. Едно реално тестово запитване от собственика: записано в базата, имейлът пристига, снимката се отваря от връзката, `/blagodarim` не се показва втори път при презареждане.

## Връщане назад
- Най-бързо: `INQUIRY_FORM_ENABLED=false` + `php artisan config:clear` – формата изчезва, страницата показва телефон/имейл; запазените данни остават.
- Пълно: `git revert`/връщане на предишния комит; миграцията е обратима (`php artisan migrate:rollback --step=1` изтрива таблиците `inquiries` и `inquiry_photos` – **първо експортирайте** с `inquiries:list --csv`).

## Диагностика: „Благодарим“, но няма запитване и няма имейл
Страницата „Благодарим“ се показва след **успешен запис** или след **фиктивен успех** при спам (honeypot) / повторен токен. Само при реален запис `generate_lead` се пуска (`data-lead="1"`).

Най-вероятна причина (поправена): honeypot полето се казваше `company_website`; браузърите (autofill) го попълваха като „фирма/уебсайт“ и запитването се отхвърляше тихо – без запис, без имейл, без лог. Сега полето е `hp_note`, а всяко отхвърляне като спам се записва в лога (`inquiry_spam_rejected`, без лични данни).

Други възможни причини: уеб процесът (PHP-FPM/Apache) чете друга конфигурация от CLI (друга база, друг получател, стар `config:cache`, друг `.env`), стар код/кеширана страница, лог без права за запис.

### Стъпки на VPS (само четене, докато не включите debug)
```bash
cd /var/www/pokrivi
git pull origin master && php artisan config:clear
php artisan inquiries:diagnose          # запишете реда FINGERPRINT и db_identity / notify_to_id / mailer
```
1. Включете временния лог: в `.env` `INQUIRY_DEBUG=true`, после `php artisan config:clear && php artisan config:cache`. Проверете права: `sudo -u apache test -w storage/logs && echo OK` (на AlmaLinux с SELinux: `restorecon -Rv storage`).
2. Изпратете **едно** тестово запитване от обикновен браузър (както го попълва собственикът, с autofill).
3. Прочетете етапите (не съдържат телефон, име, съобщение, токен, пароли, адреси):
```bash
grep -E "inquiry_" storage/logs/laravel.log | tail -20 | cut -c1-220
```
| Какво виждате | Значение / действие |
|---|---|
| `inquiry_spam_rejected reason=honeypot` | Запитването е отхвърлено като спам (autofill или бот). Със старата версия това е причината. Новият `hp_note` не се попълва от браузъра. |
| Няма **нито един** `inquiry_received` | Заявката не стига до този код: стар код/кеширана страница (`curl -s https://pokrivi-burgas.eu/contact \| grep -c hp_note` трябва да е ≥1), друг vhost/DocumentRoot, или процесът не може да пише в `storage/logs`. |
| `inquiry_received` с **друг** `fp` от CLI | PHP-FPM/Apache чете друга конфигурация. Сравнете `runtime.shared` в реда на лога с таблицата от `inquiries:diagnose` (db_identity, notify_to_id, mailer, form_enabled). Причини: `config:cache`, правен от друг потребител/стара версия; `env[...]`/`clear_env` в php-fpm pool; `SetEnv` в Apache; различен `.env` (симлинк на release). |
| `inquiry_database_saved`, но CLI брои 0 | Различна база между уеб и CLI (виж `fp`/`db_identity`). Относителен `DB_DATABASE` за sqlite се разрешава спрямо работната директория – ползвайте абсолютен път или MySQL. |
| `inquiry_notification_failed reason=no_recipient` | `INQUIRY_NOTIFY_TO` не се вижда от уеб процеса. |
| `inquiry_notification_failed reason=mail_exception` | SMTP грешка от уеб процеса (CLI тестът може да минава): сравнете `smtp_host`, `smtp_user_id`, порт/схема; SELinux `setsebool -P httpd_can_network_connect 1`. |
| `inquiry_exception` | Запис в базата не успя – клас на грешката е в реда; формата показва грешка, не „Благодарим“. |

### Сравнение CLI ↔ PHP-FPM
`FINGERPRINT` от `inquiries:diagnose` трябва да е **равен** на `fp` в реда `inquiry_received`. Всичко, което се сравнява, е без тайни (пароли и адреси са само кратки хешове). Допълнително: `php -i | grep -E "Loaded Configuration|upload_max|post_max"` (CLI) срещу `phpinfo()` на уеб – **не** оставяйте phpinfo страница; вместо това `runtime` в реда на лога показва `php_ini`, потребителя и лимитите на уеб процеса.

### След диагностиката
`INQUIRY_DEBUG=false` (или махнете реда) → `php artisan config:cache`. Не включвайте `APP_DEBUG`. Спам отхвърлянията остават записвани (без лични данни).
