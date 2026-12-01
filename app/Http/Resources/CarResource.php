<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make' => $this->make,
            'model' => $this->model,
            'license_plate' => $this->license_plate,
            'year' => $this->year,
            'comfort_category' => $this->whenLoaded('comfortCategory', fn () => [
                'id' => $this->comfortCategory->id,
                'name' => $this->comfortCategory->name,
                'level' => $this->comfortCategory->level,
            ]),
            'driver' => $this->whenLoaded('driver', fn () => $this->driver ? [
                'id' => $this->driver->id,
                'name' => $this->driver->name,
                'phone' => $this->driver->phone,
            ] : null),
        ];
    }
}
