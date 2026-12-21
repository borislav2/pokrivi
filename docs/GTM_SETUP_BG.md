# Google Tag Manager – импорт, тест и публикуване

Контейнер: **GTM-KTBCZ9KV** · GA4 Measurement ID: **G-J9N9DSD24E** · файл за импорт: `docs/gtm-container.json`

> **Важно:** файлът е генериран по документирания формат за експорт на GTM и е проверен автоматично (валиден JSON, връзки между тагове/тригери/променливи, имена на събития и параметри спрямо кода – `tests/Feature/GtmContainerTest.php`). **Импортът в GTM не е тестван** – няма достъп до вашия акаунт. Ако съветникът за импорт съобщи грешка, вижте раздел „Ако импортът не мине“.

## 0. Какво трябва да е вярно на сайта
- В `.env` на сървъра: `GTM_ID=GTM-KTBCZ9KV` и **`GA4_MEASUREMENT_ID` празно**. Google Analytics се управлява изцяло от GTM; кодът на сайта никога не зарежда GA4 директно, когато има `GTM_ID`.
- Сайтът зарежда GTM **само след „Приемам“** (или „Запази избора“ с включена категория). Преди това няма заявки към Google.
- Политиките за поверителност и бисквитки са прегледани и потвърдени (`LEGAL_PAGES_CONFIRMED=true` едва след това).
- GTM се тества върху реалния домейн, затова първо трябва да е направен деплой с `GTM_ID` (деплойът е ваша стъпка).

## 1. Подготовка в Google Analytics (GA4)
1. Admin → Data streams → уеб потокът за pokrivi-burgas.eu (ID `G-J9N9DSD24E`).
2. **Enhanced measurement → Form interactions: ИЗКЛЮЧЕТЕ.** GA4 сам праща събития `form_start`/`form_submit` – ще се слеят с нашето `form_start` и ще удвоят отчета.
3. Admin → Custom definitions → Create custom dimension (Scope: **Event**), по една за параметрите: `page`, `service`, `position`, `fields`.
4. Admin → Events → маркирайте **`generate_lead`** като Key event (след първото получено събитие).
5. По желание: Admin → Data filters – филтър за вътрешен трафик (вашия IP), за да не броите тестове.

## 2. Импорт в GTM
1. tagmanager.google.com → контейнер **GTM-KTBCZ9KV** → **Admin → Import Container**.
2. Choose container file → `docs/gtm-container.json`.
3. Workspace: **Existing → Default Workspace** (или New: „Import pokrivi“).
4. Import option: **Merge**; conflict: **Rename conflicting tags, triggers, variables** (празен контейнер – няма да има конфликти).
5. Confirm. Ще видите в Workspace changes: **8 тага, 8 тригера, 5 променливи**:

| Елемент | Съдържание |
|---|---|
| Таг `Google tag - GA4` | тип Google tag, ID от променливата `GA4 Measurement ID`, тригер „Initialization – All Pages“ |
| Тагове `GA4 Event - <събитие>` ×7 | по един за всяко събитие, измерване ID от същата променлива |
| Тригери `CE - <събитие>` ×7 | Custom Event, точно име на събитието |
| Променлива `GA4 Measurement ID` | Constant = `G-J9N9DSD24E` (единствено място за промяна) |
| Променливи `DLV - page / service / position / fields` | Data Layer Variables (версия 2) |

6. Проверете в Variables → Built-in: включена е променливата **Event** (нужна за тригерите).
7. Всички тагове имат **Consent Settings → Require additional consent: analytics_storage** (допълнителна защита към Consent Mode на сайта).

## 3. Параметри на събитията (реалните от кода)
| Събитие | Параметри |
|---|---|
| `phone_click`, `quote_click` | `page`, `service`, `position` (header, hero, mobile_bar, footer, …) |
| `form_start` | `page`, `service` |
| `form_error` | `page`, `service`, `fields` (само имена на полета, напр. `phone,consent`) |
| `gallery_open` | `page`, `service`, `position` (home / gallery / service) |
| `service_view` | `page`, `service` (slug на услугата) |
| `generate_lead` | `page` |

Никакви телефони, имена, текстове от формата или снимки не се изпращат (проверено с тест и в браузър).

## 4. Тестване (Preview + DebugView) – преди публикуване
1. В GTM → **Preview** → URL `https://pokrivi-burgas.eu` → Connect. (Tag Assistant работи само ако контейнерът е зареден, т.е. след приемане на съгласие.)
2. **Без съгласие:** появява се банерът; в Tag Assistant няма заредени тагове. Натиснете телефон – няма събитие.
3. Натиснете **Приемам** → в Tag Assistant: `Consent update (analytics_storage: granted)`, после `Google tag - GA4` се изпълнява на Initialization.
4. Проверете по ред: клик на телефон (`phone_click`), „Заяви оглед“ (`quote_click`), отваряне на снимка (`gallery_open`), страница на услуга (`service_view`), фокус във формата (`form_start`), грешна форма (`form_error`). Всяко действие = **едно** събитие.
5. Реално запитване прави само собственикът (изпраща имейл!). След успех трябва да видите **един** `generate_lead`; презареждане на „Благодарим“ не дава второ.
6. GA4 → Admin → **DebugView**: събитията и параметрите се виждат; `page_view` е един на страница.
7. **Оттегляне:** футър → „Настройки за бисквитки“ → махнете всичко → „Запази избора“. Страницата се презарежда без таг на Google; нови клик събития не се изпращат.
8. Изчакайте 24–48 ч. за стандартните справки (Realtime е веднага).

## 5. Публикуване (ваша стъпка – не е направена)
Когато тестът мине: GTM → **Submit** → Version name: „GA4 + 7 събития (импорт)“ → **Publish**. Не публикувайте, ако Preview показва повече от едно събитие на действие.
Връщане назад: махнете `GTM_ID` от `.env` + `php artisan config:cache` (сайтът спира да зарежда GTM) и/или Pause на тага в GTM.

## 6. Риск от двойно отчитане – какво проверих и какво остава за вас
| Риск | Състояние |
|---|---|
| Сайтът зарежда и GTM, и директен GA4 | **Няма.** При `GTM_ID` кодът ползва само GTM; `GA4_MEASUREMENT_ID` е празно. Покрито с тест. |
| Google tag се изпълнява повече от веднъж | Не – един таг, `Once per event`, тригер Initialization. Няма ръчен `page_view` таг. |
| Едно действие → два тага | Не – всяко събитие има свой тригер с точно съвпадение; `phone_click` и `quote_click` са различни елементи. |
| Повторно пускане на събития при нов контейнер/превключване | Събития преди съгласие се **изхвърлят**, не се пускат по-късно (проверено в браузър). |
| `generate_lead` при презареждане/директно отваряне/грешка/honeypot/дубликат | Не се пуска (еднократно flash + `sessionStorage` защита; тестове). |
| GA4 Enhanced measurement `form_start` | **Остава за вас** – изключете „Form interactions“ (стъпка 1.2). |
| Друг GTM/gtag код, добавен от плъгин или ръчно | Не добавяйте втори код. Старият домейн pokrivi.online пренасочва с 301, не е нужен cross-domain. |
| Вътрешен трафик (тестове) | Остава за вас – филтър за вътрешен трафик в GA4. |

## 7. Ако импортът не мине
GTM може да отхвърли непознат ключ (форматът на тагове се променя). Тогава създайте ръчно (5 минути):
1. Variable (Constant) `GA4 Measurement ID` = `G-J9N9DSD24E`; 4 × Data Layer Variable (`page`, `service`, `position`, `fields`, версия 2).
2. Tag **Google tag** с `{{GA4 Measurement ID}}`, тригер Initialization – All Pages.
3. За всяко събитие: Trigger „Custom Event“ с точното име; Tag **GA4 Event** (Measurement ID `{{GA4 Measurement ID}}`, Event name = името, параметри по таблицата в раздел 3, Consent: Require analytics_storage).
Изпратете ми текста на грешката и ще коригирам файла.
