<?php

namespace Database\Seeders;

use App\Models\ComfortCategory;
use App\Models\Role;
use App\Models\Driver;
use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // категории
        $comfortCategories = [
            ['name' => 'Эконом', 'level' => 1],
            ['name' => 'Комфорт', 'level' => 2],
            ['name' => 'Бизнес', 'level' => 3],
            ['name' => 'Премиум', 'level' => 4],
        ];

        foreach ($comfortCategories as $category) {
            ComfortCategory::create($category);
        }

        // роли
        $roles = [
            ['name' => 'Менеджер', 'description' => 'Менеджер среднего звена'],
            ['name' => 'Руководитель отдела', 'description' => 'Руководитель отдела'],
            ['name' => 'Директор', 'description' => 'Директор компании'],
        ];

        foreach ($roles as $role) {
            $createdRole = Role::create($role);

            // категории комфорта для ролей
            if ($role['name'] === 'Менеджер') {
                $createdRole->comfortCategories()->attach([1, 2]);
            } elseif ($role['name'] === 'Руководитель отдела') {
                $createdRole->comfortCategories()->attach([2, 3]);
            } elseif ($role['name'] === 'Директор') {
                $createdRole->comfortCategories()->attach([3, 4]);
            }
        }

        // пользователи
        $user = User::create([
            'name' => 'Тестовый Менеджер',
            'email' => 'manager@example.com',
            'password' => Hash::make('password'),
            'role_id' => Role::where('name', 'Менеджер')->first()->id,
        ]);

        // водители
        $drivers = [
            ['name' => 'Иванов Иван Иванович', 'phone' => '+79001234567', 'license_number' => 'АВ123456'],
            ['name' => 'Петров Петр Петрович', 'phone' => '+79007654321', 'license_number' => 'ВС654321'],
            ['name' => 'Сидоров Сидор Сидорович', 'phone' => '+79009876543', 'license_number' => 'ЕК789012'],
        ];

        foreach ($drivers as $driver) {
            Driver::create($driver);
        }

        // автомобили
        $cars = [
            [
                'make' => 'Lada',
                'model' => 'Granta',
                'license_plate' => 'А123АА777',
                'year' => 2022,
                'comfort_category_id' => 1, // эконом
                'driver_id' => 1,
            ],
            [
                'make' => 'Kia',
                'model' => 'Rio',
                'license_plate' => 'В456ВВ777',
                'year' => 2021,
                'comfort_category_id' => 2, // комфорт
                'driver_id' => 2,
            ],
            [
                'make' => 'Toyota',
                'model' => 'Camry',
                'license_plate' => 'Е789ЕЕ777',
                'year' => 2023,
                'comfort_category_id' => 3, // бизнес
                'driver_id' => 3,
            ],
        ];

        foreach ($cars as $car) {
            Car::create($car);
        }
    }
}
