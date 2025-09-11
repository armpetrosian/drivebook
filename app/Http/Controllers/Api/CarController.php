<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailableCarsRequest;
use App\Http\Resources\CarResource;
use App\Models\Car;
use App\Models\ComfortCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CarController extends Controller
{
    public function available(AvailableCarsRequest $request): JsonResponse
    {
        $user = Auth::user();
        $startTime = $request->input('start_time');
        $endTime = $request->input('end_time');

        $availableCategoryIds = $user->role->comfortCategories->pluck('id');

        $query = Car::query()
            ->with(['comfortCategory', 'driver'])
            ->where('is_available', true)
            ->whereIn('comfort_category_id', $availableCategoryIds);

        if ($request->has('comfort_category_id')) {
            $comfortCategoryId = $request->input('comfort_category_id');

            if (!$user->hasAccessToComfortCategory($comfortCategoryId)) {
                return response()->json([
                    'message' => 'У вас нет доступа к указанной категории комфорта'
                ], 403);
            }

            $query->where('comfort_category_id', $comfortCategoryId);
        }

        if ($request->has('car_model')) {
            $carModel = $request->input('car_model');
            $query->where('model', 'like', "%{$carModel}%");
        }

        $cars = $query->get();

        $availableCars = $cars->filter(function ($car) use ($startTime, $endTime) {
            return $car->isAvailableForPeriod($startTime, $endTime);
        });

        return response()->json([
            'data' => CarResource::collection($availableCars),
            'meta' => [
                'total' => $availableCars->count(),
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]
        ]);
    }
}
