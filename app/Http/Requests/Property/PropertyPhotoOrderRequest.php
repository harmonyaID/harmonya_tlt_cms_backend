<?php

namespace App\Http\Requests\Property;

use Logia\Core\Validation\Support\FormRequest;

class PropertyPhotoOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'photos' => 'required|array|min:1',
            'photos.*.id' => 'required|integer|distinct',
            'photos.*.order' => 'required|integer|min:0',
        ];
    }
}
