# Что посмотреть

REST API на Laravel 13. Локальное окружение: Sail, PHP 8.5, MySQL 8.4.

## Запуск

Нужны Docker и Docker Compose. Команды выполняются из корня проекта.

```bash
cp .env.example .env
```

Заполните `.env`, указав параметры БД и ключ [OMDb](https://www.omdbapi.com/apikey.aspx):

```dotenv
DB_DATABASE=what_to_watch
DB_USERNAME=sail
DB_PASSWORD=password
OMDB_API_KEY=ваш_ключ
```

Если `vendor/` отсутствует, установите зависимости через Docker, чтобы появился Sail:

```bash
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 install --ignore-platform-reqs --no-scripts
```

```bash
vendor/bin/sail up -d
vendor/bin/sail composer install
vendor/bin/sail artisan key:generate --no-interaction
vendor/bin/sail artisan migrate --no-interaction
vendor/bin/sail artisan storage:link --no-interaction
```

API: `http://localhost/api`. Отправляйте `Accept: application/json`, для закрытых методов — `Authorization: Bearer <token>`.

`APP_URL` должен совпадать с адресом приложения для корректных ссылок на аватары.

Для фонового импорта запустите worker в отдельном терминале:

```bash
vendor/bin/sail artisan queue:work --tries=3
```

Остановка: `vendor/bin/sail stop`.

## Тесты

Тесты используют отдельную БД `testing`, которую Sail создаёт при первом запуске MySQL.

```bash
vendor/bin/sail artisan test --compact
```

## Production

Используйте PHP 8.5, MySQL 8.4 и Composer без Sail. В `.env` задайте `APP_ENV=production`, `APP_DEBUG=false`, адрес приложения, параметры БД и OMDb. Сохраните `QUEUE_CONNECTION=database` и `CACHE_STORE=database`.

При первой установке после установки зависимостей создайте `APP_KEY` командой `php artisan key:generate --no-interaction`. При обновлениях сохраняйте прежний ключ.

```bash
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force --no-interaction
php artisan storage:link --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan queue:restart --no-interaction
```

Корень сайта — `public/`. PHP нужны права записи в `storage/` и `bootstrap/cache/`. Поддерживайте `php artisan queue:work --tries=3` через Supervisor или systemd.
