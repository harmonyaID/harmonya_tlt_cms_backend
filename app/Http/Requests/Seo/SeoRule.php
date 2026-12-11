<?php

namespace App\Http\Requests\Seo;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Models\SEO\ContentSeo;
use Illuminate\Validation\Rule;

class SeoRule
{
    /**
     * Features whose content shares one FE url path, so their slugs must not clash.
     * Every other feature is its own group: the same slug may be used once per feature.
     */
    private const SLUG_GROUPS = [
        [Property::class, PropertyVariant::class], // both live at /stay/{slug}
    ];

    /**
     * @param string|null $contentableType model class that owns the SEO; the slug only
     *                                     has to be unique within that feature group
     */
    public static function rules(
        string $prefix = 'seo.',
        ?ContentSeo $seo = null,
        ?string $contentableType = null
    ): array {
        $types = self::slugGroup($contentableType ?: $seo?->contentableType);

        return [
            "{$prefix}info" => 'nullable|string|max:255',
            "{$prefix}title" => 'nullable|string|max:255',
            "{$prefix}slug" => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('contentseo', 'slug')
                    ->ignore($seo?->id)
                    ->whereNull(ContentSeo::DELETED_AT)
                    ->where(fn ($query) => $types ? $query->whereIn('contentableType', $types) : $query),
            ],
            "{$prefix}description" => 'nullable|string',
            "{$prefix}metaKeyword" => 'nullable|string',
            "{$prefix}canonicalUrl" => 'nullable|url|max:255',

            "{$prefix}robotIndex" => 'nullable|boolean',
            "{$prefix}robotFollow" => 'nullable|boolean',

            "{$prefix}schemaMarkup" => 'nullable|array',

            "{$prefix}thumbnail" => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            "{$prefix}deleteThumbnail" => 'nullable|boolean',
        ];
    }

    /** @return string[] the feature types whose slugs must be unique together with $type */
    private static function slugGroup(?string $type): array
    {
        if (!$type) {
            return [];
        }

        foreach (self::SLUG_GROUPS as $group) {
            if (in_array($type, $group, true)) {
                return $group;
            }
        }

        return [$type];
    }
}
