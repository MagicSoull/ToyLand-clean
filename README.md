# ToyLand — интернет-магазин игрушек

Учебное приложение на Laravel 13, Livewire 4, Flux и SQLite. Интерфейс на русском языке, стандартные компоненты Flux. Каталог из 8 игрушек; оформление и автоматический расчёт суммы; свои заказы покупателя; администратор меняет статусы.

## Запуск локально

PHP 8.5 с pdo_sqlite, SQLite и mbstring; Composer; Node.js 22+.
```bash
composer install
npm ci
npm run build
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Перейдите по адресу http://localhost:8000. На Windows вместо `cp` и `touch` используйте `Copy-Item .env.example .env` и `New-Item database/database.sqlite -ItemType File`.
Учебная локальная учётная запись: **administrator / administrator**. При производственном запуске задайте `TOYLAND_ADMIN_PASSWORD` до выполнения сидера и используйте отдельное защищённое окружение с `APP_DEBUG=false`. Не вводите реальные персональные данные в учебное демо.

## Проверка
```bash
php artisan test tests/Feature/ToyLandTest.php
php artisan test
```

Все бизнес-операции проверяются на SQLite в памяти. Пользовательские данные и .env не хранятся в Git. Пункт «Онлайн на сайте» фиксирует выбранный способ оплаты; платёжный сервис не интегрирован.

## Развёртывание

Установите зависимости, соберите фронтенд (npm ci && npm run build), создайте .env из .env.example, задайте APP_ENV=production, APP_DEBUG=false, APP_URL, TOYLAND_ADMIN_PASSWORD, постоянный путь DB_DATABASE. Выполните php artisan key:generate и php artisan migrate --seed --force. Document root веб-сервера — public/. Папки storage, bootstrap/cache и файл SQLite должны быть доступны на запись только сервисному пользователю.

Основа: официальный MIT [Laravel Livewire Starter Kit](https://github.com/laravel/livewire-starter-kit).
