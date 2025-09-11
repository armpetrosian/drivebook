<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvailableCarsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'start_time' => 'required|date|after_or_equal:now',
            'end_time' => 'required|date|after:start_time',
            'comfort_category_id' => 'nullable|exists:comfort_categories,id',
            'car_model' => 'nullable|string|max:255',
        ];
    }

    public function messages()
    {
        return [
            'start_time.required' => 'Необходимо указать время начала бронирования',
            'start_time.after_or_equal' => 'Время начала не может быть в прошлом',
            'end_time.required' => 'Необходимо указать время окончания бронирования',
            'end_time.after' => 'Время окончания должно быть позже времени начала',
            'comfort_category_id.exists' => 'Указана несуществующая категория комфорта',
        ];
    }
}
