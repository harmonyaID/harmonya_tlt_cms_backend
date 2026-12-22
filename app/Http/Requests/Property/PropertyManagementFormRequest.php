<?php

namespace App\Http\Requests\Property;

use Logia\Core\Validation\Support\FormRequest;

class PropertyManagementFormRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phoneNumber' => $this->input('phoneNumber', $this->input('phone')),
            'numberOfRooms' => $this->input('numberOfRooms', $this->input('propertyNumberOfRooms')),
            'propertyLocation' => $this->input('propertyLocation', $this->input('location')),
            'description' => $this->input('description', $this->input('message')),
        ]);
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'phoneNumber' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'propertyName' => 'required|string|max:255',
            'propertyTypeId' => 'nullable|integer|exists:property_types,id',
            'propertyType' => 'required_without:propertyTypeId|nullable|string|max:255',
            'numberOfRooms' => 'required|max:50',
            'propertyLocation' => 'required|string|max:255',
            'serviceOfInterest' => 'required|string|max:255',
            'description' => 'nullable|string',
        ];
    }
}
