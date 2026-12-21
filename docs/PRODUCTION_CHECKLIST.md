# Production checklist – pokrivi-burgas.eu

Сървър: AlmaLinux (Webdock `pokrivi`), Apache + PHP, приложение в `/var/www/pokrivi`. Не се пипа нищо, докато не стигнете до съответната стъпка. Заменете `apache` с потребителя, под който работи PHP.

## 1. Код
```bash
cd /var/www/pokrivi
git pull origin master
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # или качете public/build от локален build
```

## 2. `.env` (само имената; стойностите ги въвеждате вие на сървъра)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pokrivi-burgas.eu

# База (MySQL или sqlite – трябва да съществува)
DB_CONNECTION=...  DB_HOST=...  DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...

# Формата – включва се ЧАК в стъпка 7
INQUIRY_FORM_ENABLED=false
INQUIRY_NOTIFY_TO=<имейл на собственика>
INQUIRY_PRIVACY_URL=<линк към политика за поверителност>

# Поща
MAIL_MAILER=smtp
MAIL_HOST=...  MAIL_PORT=587  MAIL_USERNAME=...  MAIL_PASSWORD=...  MAIL_SCHEME=smtp
MAIL_FROM_ADDRESS=zapitvania@pokrivi-burgas.eu
MAIL_FROM_NAME="Покриви Бургас"

# Аналитика: Google Analytics се управлява изцяло през GTM (виж docs/GTM_SETUP_BG.md)
GTM_ID=GTM-KTBCZ9KV
GA4_MEASUREMENT_ID=            # ОСТАВЕТЕ ПРАЗНО – GA4 (G-J9N9DSD24E) е вътре в GTM контейнера

# Непотвърдени твърдения – оставете false, докато собственикът не ги потвърди
CLAIM_FREE_INSPECTION=false
CLAIM_WARRANTY=false
CLAIM_EXPERIENCE=false
CLAIM_PROJECTS=false
```
Сесии/кеш: ако `SESSION_DRIVER`/`CACHE_STORE` са `database`, миграциите трябва да са минали; иначе ползвайте `file`. Queue worker **не е нужен** (писмата са синхронни).

## 3. База и права
```bash
php artisan migrate --force      # прави таблиците inquiries и inquiry_photos (не пипа други данни)
sudo chown -R apache:apache storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/pokrivi/storage(/.*)?"   # SELinux (AlmaLinux)
sudo semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/pokrivi/bootstrap/cache(/.*)?"
sudo restorecon -Rv /var/www/pokrivi/storage /var/www/pokrivi/bootstrap/cache
sudo setsebool -P httpd_can_sendmail 1 ; sudo setsebool -P httpd_can_network_connect 1   # ако SMTP/външни връзки се блокират
```
Не правете `public/storage` към `storage/app/private`.

## 4. PHP лимити (качване на 5 снимки × 5 MB)
В `/etc/php.d/99-pokrivi.ini` (или php-fpm pool):
```
upload_max_filesize = 6M
post_max_size = 32M
max_file_uploads = 20
memory_limit = 256M
```
Рестарт: `sudo systemctl restart php-fpm httpd` (или само `httpd` при mod_php).
Apache: `LimitRequestBody 33554432` е в `deploy/apache/pokrivi.conf.example`; ако ползвате nginx пред него – `client_max_body_size 32M;`.
Webdock API не показва реалните PHP настройки (сървърът няма управляван уеб сървър), затова проверката е на самия сървър: `php -i | grep -E "upload_max_filesize|post_max_size|max_file_uploads"` и стъпка 6.

## 5. Кеш и cron
```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo -u apache crontab -e
# * * * * * cd /var/www/pokrivi && php artisan schedule:run >> /dev/null 2>&1
```
При следваща промяна на `.env`: `php artisan config:clear && php artisan config:cache`.

## 6. Автоматична проверка (само четене, не печата пароли)
```bash
php artisan inquiries:check
```
Всички редове трябва да са `OK` (допустими са само `WARN`). Поща: пратете един тест само до собственика със съгласието му (`tinker` → `Mail::raw(...)` по `docs/INQUIRIES.md`); SPF/DKIM/DMARC за изпращащия сървър трябва да са валидни.

Ако „Благодарим“ се показва, а запитване няма: `php artisan inquiries:diagnose` и раздел „Диагностика“ в `docs/INQUIRIES.md`.

## 7. Включване на формата
1. Собственикът е потвърдил имейла и текста за поверителност.
2. В `.env`: `INQUIRY_FORM_ENABLED=true` → `php artisan config:clear && php artisan config:cache`.
3. Едно реално тестово запитване от собственика със снимка: проверете запис (`php artisan inquiries:list`), писмо, отваряне на снимката от връзката, и че при презареждане на `/blagodarim` няма втора благодарност.
Връщане назад: `INQUIRY_FORM_ENABLED=false` + `config:cache`.

## 8. Аналитика (по желание, след политика за поверителност)
Контейнерът се импортира и тества по `docs/GTM_SETUP_BG.md`; след това `GTM_ID=GTM-KTBCZ9KV` + `config:cache`. До публикуване на политиките (`/poveritelnost`, `/biskvitki`) и потвърждение от собственика не включвайте.

## 9. След деплой
```bash
python3 scripts/verify-domains.py      # редиректи и canonical (виж скрипта)
curl -sI https://pokrivi-burgas.eu/ | head -5
curl -s https://pokrivi-burgas.eu/sitemap.xml | head
```
Search Console: подайте отново sitemap. Lighthouse върху реалния сайт (с gzip/кеш) за истински цифри.
