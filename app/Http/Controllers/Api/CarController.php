<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailableCarsRequest;
use App\Http\Resources\CarResource;
use App\Models\Car;
use Illuminate\Http\JsonResponse;

class CarController extends Controller
{
    /**
     * Список автомобилей, доступных текущему пользователю на указанный период.
     */
    public function available(AvailableCarsRequest $request): JsonResponse
    {
        $user = $request->user();
        $startTime = $request->date('start_time');
        $endTime = $request->date('end_time');

        $allowedCategoryIds = $user->role?->comfortCategories()->pluck('comfort_categories.id') ?? collect();

        if ($request->filled('comfort_category_id')) {
            $comfortCategoryId = (int) $request->input('comfort_category_id');

            if (! $allowedCategoryIds->contains($comfortCategoryId)) {
                return $this->json([
                    'message' => 'У вас нет доступа к указанной категории комфорта',
                ], 403);
            }

            $allowedCategoryIds = collect([$comfortCategoryId]);
        }

        $query = Car::query()
            ->with(['comfortCategory', 'driver'])
            ->whereIn('comfort_category_id', $allowedCategoryIds)
            ->availableForPeriod($startTime, $endTime)
            ->orderBy('id');

        if ($request->filled('car_model')) {
            $carModel = addcslashes($request->input('car_model'), '\\%_');
            $query->where('model', 'like', "%{$carModel}%");
        }

        $cars = $query->get();

        return $this->json([
            'data' => CarResource::collection($cars),
            'meta' => [
                'total' => $cars->count(),
                'start_time' => $startTime->toDateTimeString(),
                'end_time' => $endTime->toDateTimeString(),
            ],
        ]);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, [], JSON_UNESCAPED_UNICODE);
    }
}
