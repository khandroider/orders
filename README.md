# Orders — Filament admin panel

Управление **клиентами** и **заказами** на Laravel 13 + Filament v5, с ролями и правами доступа
(spatie/laravel-permission). Запускается локально в Docker одной командой.

## Что внутри

- **Клиенты** — список с поиском и фильтрами, форма редактирования, мягкое удаление. Каждый клиент
  привязан к учётной записи (`User`), сегмент-роль клиента (Обычный / VIP / Партнёр) хранится как
  spatie-роль пользователя. Slug генерируется автоматически из имени + id.
- **Заказы** — фильтры по статусу, типу и клиенту; статус показывается цветным бейджем
  (новый / в работе / выполнен / отменён). Заказы клиента доступны вкладкой на его странице.
- **Роли** — управление ролями и правами CRUD по клиентам и заказам прямо в панели.
- **Доступы** — вход в панель и все действия разграничены политиками; клиентские аккаунты в админку
  не пускаются.

Стек контейнеров: **nginx** + **PHP-FPM 8.5** + **PostgreSQL 17**.

## Требования

- [Docker](https://docs.docker.com/get-docker/) c Docker Compose
- `make`
- `git`

Ничего больше ставить не нужно — PHP, Composer и Postgres живут в контейнерах.

## Запуск с нуля

```bash
# 1. Клонировать и зайти в папку
git clone <repo-url> orders
cd orders

# 2. Создать .env (уже настроен на Postgres из docker-compose)
cp .env.example .env

# 3. Собрать стек и поднять приложение
#    (docker compose up -d --build, composer install, key:generate, migrate)
make install

# 4а. Заполнить демо-данными: роли, 3 пользователя, 10 клиентов и ~40 заказов
make exec cmd="php artisan db:seed"

#     ── или ──

# 4б. Если демо-данные не нужны — создать только администратора
make exec cmd="php artisan make:filament-admin"
```

После этого приложение доступно:

| Что | Адрес |
| --- | --- |
| Приложение | http://localhost:8085 |
| Админ-панель (Filament) | http://localhost:8085/admin |
| PostgreSQL | `localhost:5435` (db `orders`, user `orders`, пароль `secret`) |

### Demo-учётки (после `db:seed`)

| Роль | Email | Пароль | Доступ |
| --- | --- | --- | --- |
| admin | `admin@example.com` | `secret` | всё, включая управление ролями |
| manager | `manager@example.com` | `password` | CRUD клиентов/заказов, без удаления клиентов |
| viewer | `viewer@example.com` | `password` | только просмотр |

> Созданные сидером **клиентские** аккаунты в панель не входят — у них нет прав, только сегмент-роль.

## Создание администратора

```bash
# интерактивно (спросит имя / email / пароль)
make exec cmd="php artisan make:filament-admin"

# или сразу с параметрами
make exec cmd='php artisan make:filament-admin --name="Имя" --email=admin@site.com --password=secret123'
```

Команда создаёт пользователя, выдаёт ему роль `admin` и при необходимости досевает роли/права.

## Тесты

```bash
make exec cmd="php artisan test"
```

Тесты идут на отдельной in-memory SQLite (см. `phpunit.xml`) и **не трогают** рабочую базу Postgres.

## Полезные команды

```bash
# Любая команда внутри контейнера app
make exec cmd="php artisan migrate"
make exec cmd="php artisan db:seed"
make exec cmd="composer require some/package"

# Shell внутри контейнера
make exec

# Сборка фронтенд-ассетов (на хосте)
npm install
npm run dev
```

## Структура

| Путь | Назначение |
| --- | --- |
| `app/Models/{Client,Order,User}.php` | модели |
| `app/Filament/Resources/` | ресурсы панели (Clients, Orders, Roles) |
| `app/Policies/` | политики доступа |
| `app/Enums/` | `OrderStatus`, `OrderType`, `ClientRole` |
| `database/seeders/` | `DatabaseSeeder`, `RolePermissionSeeder` |
| `tests/Feature/` | интеграционные тесты (панель, доступы) |
| `docker/` | конфиги nginx и php |

## Лицензия

[MIT](https://opensource.org/licenses/MIT).
