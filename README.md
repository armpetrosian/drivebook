# DriveBook

Система учёта служебного транспорта компании. REST API на Laravel 10, которое позволяет сотруднику получить список автомобилей, свободных на нужный период, с учётом его должности.

## Возможности

- Список автомобилей, свободных на заданный интервал времени
- Доступ к категориям комфорта по роли пользователя
- Фильтрация по категории комфорта и модели автомобиля
- Учёт занятости водителя: автомобиль не показывается, если водитель недоступен или уже занят в это время
- Авторизация по токену (Laravel Sanctum)

## Требования

- PHP 8.1+
- Composer
- MySQL 8.0+ (для тестов достаточно расширения `pdo_sqlite`)

## Установка

```bash
git clone git@github.com:armpetrosian/drivebook.git
cd drivebook

composer install

cp .env.example .env
php artisan key:generate
```

Укажите параметры базы данных в `.env` (базу `drivebook` нужно создать заранее):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=drivebook
DB_USERNAME=root
DB_PASSWORD=
```

Выполните миграции с тестовыми данными и запустите сервер:

```bash
php artisan migrate --seed
php artisan serve
```

## Роли и доступ

| Роль                | Категории комфорта | Тестовый пользователь  |
|---------------------|--------------------|------------------------|
| Менеджер            | Эконом, Комфорт    | `manager@example.com`  |
| Руководитель отдела | Комфорт, Бизнес    | `head@example.com`     |
| Директор            | Бизнес, Премиум    | `director@example.com` |

Пароль у всех тестовых пользователей: `password`.

## API

Все ответы приходят в JSON. Защищённые методы требуют заголовок `Authorization: Bearer <token>`.

### Получение токена

`POST /api/login`

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -d email=manager@example.com -d password=password
```

```json
{ "token": "1|AbCdEf...", "token_type": "Bearer" }
```

Также есть `POST /api/logout` (отзыв текущего токена) и `GET /api/user` (текущий пользователь).

### Доступные автомобили

`GET /api/cars/available`

| Параметр              | Обязательный | Описание                                                  |
|-----------------------|--------------|-----------------------------------------------------------|
| `start_time`          | да           | Начало поездки, например `2026-12-10 10:00`. Не в прошлом |
| `end_time`            | да           | Окончание поездки, позже `start_time`                     |
| `comfort_category_id` | нет          | Фильтр по категории комфорта (должна быть доступна роли)  |
| `car_model`           | нет          | Фильтр по модели (поиск по подстроке)                     |

```bash
curl "http://localhost:8000/api/cars/available?start_time=2026-12-10%2010:00&end_time=2026-12-10%2012:00" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

```json
{
  "data": [
    {
      "id": 2,
      "make": "Kia",
      "model": "Rio",
      "license_plate": "В456ВВ777",
      "year": 2021,
      "comfort_category": { "id": 2, "name": "Комфорт", "level": 2 },
      "driver": { "id": 2, "name": "Петров Петр Петрович", "phone": "+79007654321" }
    }
  ],
  "meta": { "total": 1, "start_time": "2026-12-10 10:00:00", "end_time": "2026-12-10 12:00:00" }
}
```

Автомобиль считается доступным, если одновременно выполняются условия:

- он относится к категории, разрешённой роли пользователя;
- он помечен как доступный (`is_available`);
- у него есть водитель, и этот водитель помечен как доступный;
- ни у автомобиля, ни у водителя нет активных броней (`pending`/`approved`), пересекающихся с запрошенным интервалом. Брони «встык» (одна заканчивается, когда начинается другая) пересечением не считаются.

Коды ответов:

- `200`: успешно;
- `401`: нет токена или он неверный;
- `403`: запрошена категория, недоступная роли пользователя;
- `422`: ошибка валидации параметров.

## Тесты

Тесты используют SQLite в памяти, MySQL для них не нужен:

```bash
php artisan test
```

## Структура

- `app/Http/Controllers/Api/CarController.php`: поиск доступных автомобилей
- `app/Http/Controllers/Api/AuthController.php`: выдача и отзыв токенов
- `app/Http/Requests/AvailableCarsRequest.php`: валидация параметров
- `app/Models/Booking.php`: scope `active()` и `overlapping()` (логика пересечения броней)
- `app/Models/Car.php`, `app/Models/Driver.php`: scope `availableForPeriod()`
- `tests/Feature`: feature-тесты API
