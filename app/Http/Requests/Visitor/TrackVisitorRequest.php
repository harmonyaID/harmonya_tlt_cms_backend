<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Validation\Rule;
use Logia\Core\Validation\Support\FormRequest;

class TrackVisitorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'contentType' => 'required|string|in:blog,property',
            'contentId' => 'required|integer',
            'acceptCookies' => 'nullable|boolean',
            'ipAddress' => 'nullable|ip',
            'countryCode' => 'nullable|string|max:10',
            'country' => 'nullable|string|max:100',
        ];
    }
}
