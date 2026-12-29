<?php

namespace App\Http\Requests\Property;

use Logia\Core\Validation\Support\FormRequest;

class PropertyPhotoBulkRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'photos' => 'required|array|min:1|max:50',
            'photos.*.photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'photos.*.caption' => 'nullable|string',
            'photos.*.order' => 'nullable|integer|min:0',
        ];
    }
}
