<?php

namespace App\Parser\Blog;

use App\Parser\Acf\AcfParser;
use App\Parser\Property\PropertyParser;
use App\Services\Constant\Property\PropertyStatus;
use App\Parser\Seo\SeoParser;
use Logia\Core\Parser\BaseParser;

class BlogParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) {
            return null;
        }

        $categories = $data->categories->map(
            fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
            ]
        )->values();

        $tags = $data->tags->map(
            fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
            ]
        )->values();

        return [
            'id' => $data->id,
            'categories' => $categories,
            'title' => $data->title,
            'slug' => $data->slug,
            'thumbnail' => $data->thumbnailUrl(),
            'affiliates' => $data->allAffiliates()->map(fn ($affiliate) => BlogAffiliateParser::brief($affiliate))->values(),
            'excerpt' => $data->excerpt,
            'content' => $data->content,
            'additionalContent' => $data->additionalContent,
            'author' => $data->author,
            'tags' => $tags,
            'properties' => self::properties($data),
            'locale' => $data->locale,
            'visibility' => $data->visibility,
            'isActive' => $data->isActive,
            'publishedAt' => optional($data->publishedAt)
                ->format('d/m/Y H:i'),
            'createdAt' => optional($data->createdAt)
                ->format('d/m/Y H:i'),
            'seo' => SeoParser::first($data->seo),
            'acf' => AcfParser::forContent($data->acf),
            'uniqueVisitorCount' => $data->uniqueVisitorCount(),
        ];
    }

    public static function brief($data)
    {
        if (!$data) {
            return null;
        }

        $categories = $data->categories->map(
            fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
            ]
        )->values();

        $tags = $data->tags->map(
            fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
            ]
        )->values();

        return [
            'id' => $data->id,
            'categories' => $categories,
            'title' => $data->title,
            'slug' => $data->slug,
            'thumbnail' => $data->thumbnailUrl(),
            'affiliates' => $data->allAffiliates()->map(fn ($affiliate) => BlogAffiliateParser::brief($affiliate))->values(),
            'content' => $data->content,
            'additionalContent' => $data->additionalContent,
            'excerpt' => $data->excerpt,
            'author' => $data->author,
            'tags' => $tags,
            'properties' => $data->properties
                ->map(fn ($property) => [
                    'id' => $property->id,
                    'nickname' => $property->nickname,
                    'order' => $property->pivot->order,
                ])
                ->values(),
            'locale' => $data->locale,
            'visibility' => $data->visibility,
            'isActive' => $data->isActive,
            'publishedAt' => optional($data->publishedAt)
                ->format('d/m/Y H:i'),
            'createdAt' => optional($data->createdAt)
                ->format('d/m/Y H:i'),
            'uniqueVisitorCount' => $data->uniqueVisitorCount(),
        ];
    }

    /**
     * Admin: {id, nickname, order}. Public detail ($withCardData): the same brief
     * used by the property list + order + price, only active properties.
     */
    private static function properties($blog)
    {
        if ($blog->withCardData) {
            return $blog->properties
                ->where('statusId', PropertyStatus::ACTIVE_ID)
                ->map(fn ($property) => PropertyParser::brief($property) + [
                    'order' => $property->pivot->order,
                    'currency' => $property->currency,
                    'price' => $property->pricing ? [
                        'weekdayBasePrice' => $property->pricing->weekdayBasePrice,
                        'weekendBasePrice' => $property->pricing->weekendBasePrice,
                    ] : null,
                ])
                ->values();
        }

        return $blog->properties
            ->map(fn ($property) => [
                'id' => $property->id,
                'nickname' => $property->nickname,
                'order' => $property->pivot->order,
            ])
            ->values();
    }
}
