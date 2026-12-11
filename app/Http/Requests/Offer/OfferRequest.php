<?php

namespace App\Http\Requests\Offer;

use App\Http\Requests\Acf\AcfRule;
use App\Http\Requests\Seo\SeoRule;
use App\Models\Offer\Offer;
use Illuminate\Validation\Rule;
use Logia\Core\Validation\Support\FormRequest;

class OfferRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /** tagIds / categoryIds may come from form-data as text: "1,2" -> [1, 2]. */
    protected function prepareForValidation()
    {
        foreach (['tagIds', 'categoryIds'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && trim($value) !== '') {
                $this->merge([$field => array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'))]);
            }
        }
    }

    public function rules()
    {
        $offerId = $this->route('id');
        $offer = Offer::with('seo')->find($offerId);

        return array_merge([
            'categoryId' => 'nullable|integer|exists:offer_categories,id',
            'title' => 'required|string',

            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('offers', 'slug')->ignore($offerId),
            ],
            'excerpt' => 'nullable|string',
            'content' => 'nullable|string',
            'additionalContent' => 'nullable|string',
            'startDate' => 'nullable|date',
            'endDate' => 'nullable|date|after_or_equal:startDate',
            'publishedAt' => 'nullable|date',
            'isActive' => 'required|boolean',
            'locale' => 'nullable|string|exists:languages,code',

            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deleteThumbnail' => 'nullable|boolean',

            'propertyIds' => 'nullable|array',
            'propertyIds.*' => 'integer|exists:properties,id',

            'categoryIds' => 'nullable|array',
            'categoryIds.*' => 'integer|exists:offer_categories,id',
            'tagIds' => 'nullable|array',
            'tagIds.*' => 'integer|exists:offer_tags,id',

            'seo' => 'nullable|array',
        ], SeoRule::rules('seo.', $offer?->seo, Offer::class), AcfRule::rules());
    }
}
