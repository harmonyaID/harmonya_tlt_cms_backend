<?php

namespace App\Http\Requests\Experience;

use App\Http\Requests\Traits\NormalizesCommaSeparatedIds;
use Logia\Core\Validation\Support\FormRequest;

class ExperienceTypeRequest extends FormRequest
{
    use NormalizesCommaSeparatedIds;

    public function authorize() { return true; }

    /** form-data sends delete*Ids as "1,2" or as a single value */
    protected function prepareForValidation(): void
    {
        $this->normalizeCommaSeparatedIds(['deleteBlogIds']);
    }

    public function rules()
    {
        return [
            'name' => 'required|string',
            'order' => 'nullable|integer|min:0',
            'excerpt' => 'nullable|string',
            'description' => 'nullable|string',
            'additionalContent' => 'nullable|string',

            'blogIds' => 'nullable|array|max:2',
            'blogIds.*' => 'integer|distinct|exists:blogs,id',
            'deleteBlogIds' => 'nullable|array',
            'deleteBlogIds.*' => 'integer',

            'featuredImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deleteFeaturedImage' => 'nullable|boolean',

            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'deleteBanner' => 'nullable|boolean',
        ];
    }
}
