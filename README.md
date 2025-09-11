
DriveBook

Система учета служебного транспорта компании,просмотр доступных автомобилей


Возможности

-Просмотр доступных автомобилей с фильтрацией по категориям
-Управление правами доступа на основе ролей
-Учет водителей и автомобилей

Требования

-PHP 8.1+
-Composer
-MySQL 8.0+

Установка

1.клонируйте репозиторий
bash
cd drivebook

2.установите зависимости PHP
bash
composer install

3.создайте файл .env
bash
cp .env.example .env
php artisan key:generate

4.настройте базу данных в .env
env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=drivebook
DB_USERNAME=root
DB_PASSWORD=

5.выполните миграции и сиды
bash
php artisan migrate --seed

6.запустите сервер
bash
php artisan serve

Получение доступных автомобилей

-GET /api/cars/available


Роли и доступы

-Менеджер: Эконом, Комфорт
-Руководитель отдела: Комфорт, Бизнес
-Директор: Бизнес, Премиум


