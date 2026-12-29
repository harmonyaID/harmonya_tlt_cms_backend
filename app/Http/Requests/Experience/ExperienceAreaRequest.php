<?php

namespace App\Http\Requests\Experience;

use App\Http\Requests\Traits\NormalizesCommaSeparatedIds;
use Logia\Core\Validation\Support\FormRequest;

class ExperienceAreaRequest extends FormRequest
{
    use NormalizesCommaSeparatedIds;

    public function authorize()
    {
        return true;
    }

    /** form-data sends delete*Ids as "1,2" or as a single value */
    protected function prepareForValidation(): void
    {
        $this->normalizeCommaSeparatedIds([
            'deleteTagIds',
            'deleteExperienceSection1Ids',
            'deleteExperienceSection2Ids',
            'deletePropertyIds',
            'deleteBlogIds',
        ]);
    }

    public function rules()
    {
        return [
            'experienceTypeId' => 'required|integer|exists:experience_types,id',
            'name' => 'required|string',
            'description' => 'nullable|string',
            'additionalContent' => 'nullable|string',

            'featuredImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deleteFeaturedImage' => 'nullable|boolean',
            'mapImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'deleteMapImage' => 'nullable|boolean',

            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'deleteBanner' => 'nullable|boolean',

            'customInformations' => 'nullable|array',
            'customInformations.*.name' => 'required|string',
            'customInformations.*.customInformations' => 'required|array',
            'customInformations.*.customInformations.*.id' => 'nullable|integer',
            'customInformations.*.customInformations.*.name' => 'required|string',
            'customInformations.*.customInformations.*.value' => 'required|string',
            'customInformations.*.customInformations.*.order' => 'nullable|integer',
            // file baru, atau URL icon lama (hasil GET) agar dipertahankan
            'customInformations.*.customInformations.*.icon' => ['nullable', $this->iconRule()],

            'experienceSection1Ids' => 'nullable|array',
            'experienceSection1Ids.*' => 'integer|exists:experiences,id',

            'experienceSection2Ids' => 'nullable|array',
            'experienceSection2Ids.*' => 'integer|exists:experiences,id',

            'propertyIds' => 'nullable|array',
            'propertyIds.*' => 'integer|exists:properties,id',

            'blogIds' => 'nullable|array',
            'blogIds.*' => 'integer|exists:blogs,id',

            'tagIds' => 'nullable|array',
            'tagIds.*' => 'integer|exists:experience_tags,id',
            'deleteCustomInformations' => 'nullable|boolean',
            'deleteTagIds' => 'nullable|array',
            'deleteTagIds.*' => 'integer',
            'deleteExperienceSection1Ids' => 'nullable|array',
            'deleteExperienceSection1Ids.*' => 'integer',
            'deleteExperienceSection2Ids' => 'nullable|array',
            'deleteExperienceSection2Ids.*' => 'integer',
            'deletePropertyIds' => 'nullable|array',
            'deletePropertyIds.*' => 'integer',
            'deleteBlogIds' => 'nullable|array',
            'deleteBlogIds.*' => 'integer',
        ];
    }

    private function iconRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if ($value instanceof \Illuminate\Http\UploadedFile) {
                $validator = validator(['icon' => $value], ['icon' => 'file|mimes:jpg,jpeg,png,svg,webp|max:2048']);
                if ($validator->fails()) {
                    $fail($validator->errors()->first('icon'));
                }

                return;
            }

            if (!is_string($value)) {
                $fail('The ' . $attribute . ' must be an image file or an icon URL.');
            }
        };
    }
}
