<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\ComfortCategory;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Сидер идемпотентен: повторный запуск обновляет записи, а не создаёт дубли.
     */
    public function run(): void
    {
        // Категории комфорта
        $categories = collect([
            ['name' => 'Эконом', 'level' => 1],
            ['name' => 'Комфорт', 'level' => 2],
            ['name' => 'Бизнес', 'level' => 3],
            ['name' => 'Премиум', 'level' => 4],
        ])->mapWithKeys(fn (array $data) => [$data['name'] => ComfortCategory::updateOrCreate(['name' => $data['name']], $data)]);

        // Роли и доступные им категории
        $roles = [
            'Менеджер' => ['description' => 'Менеджер среднего звена', 'categories' => ['Эконом', 'Комфорт'], 'email' => 'manager@example.com'],
            'Руководитель отдела' => ['description' => 'Руководитель отдела', 'categories' => ['Комфорт', 'Бизнес'], 'email' => 'head@example.com'],
            'Директор' => ['description' => 'Директор компании', 'categories' => ['Бизнес', 'Премиум'], 'email' => 'director@example.com'],
        ];

        foreach ($roles as $name => $data) {
            $role = Role::updateOrCreate(['name' => $name], ['description' => $data['description']]);

            $role->comfortCategories()->sync(
                collect($data['categories'])->map(fn (string $category) => $categories[$category]->id)
            );

            // По одному тестовому пользователю на роль (пароль: password)
            User::updateOrCreate(['email' => $data['email']], [
                'name' => "Тестовый пользователь ({$name})",
                'password' => Hash::make('password'),
                'role_id' => $role->id,
            ]);
        }

        // Водители и автомобили
        $cars = [
            ['make' => 'Lada', 'model' => 'Granta', 'license_plate' => 'А123АА777', 'year' => 2022, 'category' => 'Эконом',
                'driver' => ['name' => 'Иванов Иван Иванович', 'phone' => '+79001234567', 'license_number' => 'АВ123456']],
            ['make' => 'Kia', 'model' => 'Rio', 'license_plate' => 'В456ВВ777', 'year' => 2021, 'category' => 'Комфорт',
                'driver' => ['name' => 'Петров Петр Петрович', 'phone' => '+79007654321', 'license_number' => 'ВС654321']],
            ['make' => 'Toyota', 'model' => 'Camry', 'license_plate' => 'Е789ЕЕ777', 'year' => 2023, 'category' => 'Бизнес',
                'driver' => ['name' => 'Сидоров Сидор Сидорович', 'phone' => '+79009876543', 'license_number' => 'ЕК789012']],
            ['make' => 'Mercedes-Benz', 'model' => 'S-Class', 'license_plate' => 'К001КК777', 'year' => 2024, 'category' => 'Премиум',
                'driver' => ['name' => 'Кузнецов Алексей Сергеевич', 'phone' => '+79005553535', 'license_number' => 'МН345678']],
        ];

        foreach ($cars as $data) {
            $driver = Driver::updateOrCreate(
                ['license_number' => $data['driver']['license_number']],
                $data['driver']
            );

            Car::updateOrCreate(['license_plate' => $data['license_plate']], [
                'make' => $data['make'],
                'model' => $data['model'],
                'year' => $data['year'],
                'comfort_category_id' => $categories[$data['category']]->id,
                'driver_id' => $driver->id,
            ]);
        }
    }
}
