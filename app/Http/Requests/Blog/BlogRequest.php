<?php

namespace App\Http\Requests\Blog;

use App\Http\Requests\Acf\AcfRule;
use App\Http\Requests\Seo\SeoRequest;
use App\Http\Requests\Seo\SeoRule;
use App\Http\Requests\Traits\NormalizesCommaSeparatedIds;
use App\Models\Blog\Blog;
use App\Models\Blog\BlogAffiliate;
use Illuminate\Validation\Rule;
use Logia\Core\Validation\Support\FormRequest;

class BlogRequest extends FormRequest
{
    use NormalizesCommaSeparatedIds;

    public function authorize()
    {
        return true;
    }

    /** affiliateIds and delete*Ids may come from form-data as text: "1,2" -> [1, 2]. */
    protected function prepareForValidation()
    {
        $this->normalizeCommaSeparatedIds([
            'affiliateIds',
            'deleteCategoryIds',
            'deleteTagIds',
            'deletePropertyIds',
            'deleteAffiliateIds',
        ]);

        $value = $this->input('affiliateIds');

        // The blog detail returns assigned + "applied to all" affiliates, and the
        // admin form sends them all back. Applied-to-all ones show on every blog
        // anyway, so drop them instead of failing validation.
        if (is_array($value) && $value) {
            $appliedToAll = BlogAffiliate::appliedToAll()->pluck('id')->map(fn ($id) => (string) $id)->all();

            $this->merge([
                'affiliateIds' => array_values(array_filter(
                    $value,
                    fn ($id) => !in_array((string) $id, $appliedToAll, true)
                )),
            ]);
        }
    }

    public function rules()
    {
        $blogId = $this->route('id');

        $blog = Blog::with('seo')->find($blogId);

        return array_merge([
            'categoryId' => 'nullable|integer|exists:blog_categories,id',
            'categoryIds' => 'nullable|array',
            'categoryIds.*' => 'integer|exists:blog_categories,id',

            'title' => 'required|string',

            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('blogs', 'slug')->ignore($blogId),
            ],
            'excerpt' => 'nullable|string',
            'content' => 'nullable|string',
            'additionalContent' => 'nullable|string',
            'author' => 'nullable|string',
            'publishedAt' => 'nullable|date',
            'visibility' => 'nullable|boolean',
            'isActive' => 'required|boolean',
            'locale' => 'nullable|string|exists:languages,code',

            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'deleteThumbnail' => 'nullable|boolean',

            // replaces promoBanner: only affiliates that are not applied to every blog can be assigned
            'affiliateIds' => 'nullable|array',
            'affiliateIds.*' => [
                'integer',
                'distinct',
                Rule::exists('blog_affiliates', 'id')->where('isAppliedToAll', false)->whereNull('deletedAt'),
            ],

            'propertyIds' => 'nullable|array|max:9',
            'propertyIds.*' => 'integer|distinct|exists:properties,id',

            'tagIds' => 'nullable|array',
            'tagIds.*' => 'integer|exists:blog_tags,id',

            'deleteCategoryIds' => 'nullable|array',
            'deleteCategoryIds.*' => 'integer',
            'deleteTagIds' => 'nullable|array',
            'deleteTagIds.*' => 'integer',
            'deletePropertyIds' => 'nullable|array',
            'deletePropertyIds.*' => 'integer',
            'deleteAffiliateIds' => 'nullable|array',
            'deleteAffiliateIds.*' => 'integer',

            'seo' => 'nullable|array',
        ], SeoRule::rules('seo.', $blog?->seo, Blog::class), AcfRule::rules());
    }
}
