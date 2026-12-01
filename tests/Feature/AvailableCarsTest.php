<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Driver;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvailableCarsTest extends TestCase
{
    use RefreshDatabase;

    private Carbon $start;

    private Carbon $end;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->start = now()->addDay()->setTime(10, 0);
        $this->end = now()->addDay()->setTime(12, 0);
    }

    private function actingAsRole(string $email): User
    {
        $user = User::where('email', $email)->firstOrFail();
        Sanctum::actingAs($user);

        return $user;
    }

    private function getAvailable(array $params = [])
    {
        return $this->getJson('/api/cars/available?'.http_build_query($params + [
            'start_time' => $this->start->toDateTimeString(),
            'end_time' => $this->end->toDateTimeString(),
        ]));
    }

    private function book(Car $car, Carbon $start, Carbon $end, string $status = 'approved', ?Driver $driver = null): void
    {
        Booking::create([
            'user_id' => User::first()->id,
            'car_id' => $car->id,
            'driver_id' => ($driver ?? $car->driver)->id,
            'start_time' => $start,
            'end_time' => $end,
            'purpose' => 'Тест',
            'status' => $status,
        ]);
    }

    private function plates($response): array
    {
        return collect($response->json('data'))->pluck('license_plate')->sort()->values()->all();
    }

    public function test_requires_authentication(): void
    {
        $this->getAvailable()->assertUnauthorized();
    }

    public function test_user_sees_only_categories_allowed_for_role(): void
    {
        $this->actingAsRole('manager@example.com');
        $this->assertSame(['А123АА777', 'В456ВВ777'], $this->plates($this->getAvailable()->assertOk()));

        $this->actingAsRole('director@example.com');
        $this->assertSame(['Е789ЕЕ777', 'К001КК777'], $this->plates($this->getAvailable()->assertOk()));
    }

    public function test_filters_by_allowed_category(): void
    {
        $this->actingAsRole('manager@example.com');

        $response = $this->getAvailable(['comfort_category_id' => 2])->assertOk();

        $this->assertSame(['В456ВВ777'], $this->plates($response));
        $response->assertJsonPath('meta.total', 1);
    }

    public function test_forbidden_category_returns_403(): void
    {
        $this->actingAsRole('manager@example.com');

        $this->getAvailable(['comfort_category_id' => 4])->assertForbidden();
    }

    public function test_empty_filters_are_ignored(): void
    {
        $this->actingAsRole('manager@example.com');

        $response = $this->getAvailable(['comfort_category_id' => '', 'car_model' => ''])->assertOk();

        $this->assertCount(2, $response->json('data'));
    }

    public function test_filters_by_model(): void
    {
        $this->actingAsRole('manager@example.com');

        $this->assertSame(['А123АА777'], $this->plates($this->getAvailable(['car_model' => 'gran'])));
        $this->assertSame([], $this->plates($this->getAvailable(['car_model' => '%'])));
    }

    public function test_car_with_overlapping_booking_is_excluded(): void
    {
        $this->actingAsRole('manager@example.com');
        $car = Car::where('license_plate', 'А123АА777')->first();

        $this->book($car, $this->start->copy()->addMinutes(30), $this->end->copy()->addHour());

        $this->assertSame(['В456ВВ777'], $this->plates($this->getAvailable()));
    }

    public function test_back_to_back_bookings_do_not_conflict(): void
    {
        $this->actingAsRole('manager@example.com');
        $car = Car::where('license_plate', 'А123АА777')->first();

        $this->book($car, $this->start->copy()->subHours(2), $this->start);
        $this->book($car, $this->end, $this->end->copy()->addHours(2));

        $this->assertContains('А123АА777', $this->plates($this->getAvailable()));
    }

    public function test_cancelled_and_rejected_bookings_do_not_block_car(): void
    {
        $this->actingAsRole('manager@example.com');
        $car = Car::where('license_plate', 'А123АА777')->first();

        $this->book($car, $this->start, $this->end, 'cancelled');
        $this->book($car, $this->start, $this->end, 'rejected');

        $this->assertContains('А123АА777', $this->plates($this->getAvailable()));
    }

    public function test_car_is_excluded_when_driver_is_unavailable_or_busy(): void
    {
        $this->actingAsRole('manager@example.com');
        $granta = Car::where('license_plate', 'А123АА777')->first();
        $rio = Car::where('license_plate', 'В456ВВ777')->first();

        $granta->driver->update(['is_available' => false]);
        // Водитель Rio занят в это время на другой машине
        $this->book($granta, $this->start, $this->end, 'pending', $rio->driver);

        $this->assertSame([], $this->plates($this->getAvailable()));
    }

    public function test_car_marked_unavailable_or_without_driver_is_excluded(): void
    {
        $this->actingAsRole('manager@example.com');

        Car::where('license_plate', 'А123АА777')->update(['is_available' => false]);
        Car::where('license_plate', 'В456ВВ777')->update(['driver_id' => null]);

        $this->assertSame([], $this->plates($this->getAvailable()));
    }

    public function test_validation_errors(): void
    {
        $this->actingAsRole('manager@example.com');

        $this->getJson('/api/cars/available')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time', 'end_time']);

        $this->getAvailable(['start_time' => now()->subDay()->toDateTimeString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time']);

        $this->getAvailable(['end_time' => $this->start->copy()->subHour()->toDateTimeString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time']);

        $this->getAvailable(['comfort_category_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comfort_category_id']);
    }

    public function test_response_structure(): void
    {
        $this->actingAsRole('manager@example.com');

        $this->getAvailable()->assertOk()->assertJsonStructure([
            'data' => [['id', 'make', 'model', 'license_plate', 'year',
                'comfort_category' => ['id', 'name', 'level'],
                'driver' => ['id', 'name', 'phone']]],
            'meta' => ['total', 'start_time', 'end_time'],
        ]);
    }
}
