<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvailableCarsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start_time' => 'required|date|after_or_equal:now',
            'end_time' => 'required|date|after:start_time',
            'comfort_category_id' => 'nullable|integer|exists:comfort_categories,id',
            'car_model' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'start_time.required' => 'Необходимо указать время начала бронирования',
            'start_time.date' => 'Некорректный формат времени начала',
            'start_time.after_or_equal' => 'Время начала не может быть в прошлом',
            'end_time.required' => 'Необходимо указать время окончания бронирования',
            'end_time.date' => 'Некорректный формат времени окончания',
            'end_time.after' => 'Время окончания должно быть позже времени начала',
            'comfort_category_id.exists' => 'Указана несуществующая категория комфорта',
        ];
    }
}
