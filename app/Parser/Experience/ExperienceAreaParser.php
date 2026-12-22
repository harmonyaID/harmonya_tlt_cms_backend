<?php

namespace App\Parser\Experience;

use App\Parser\Blog\BlogParser;
use App\Parser\Property\PropertyParser;
use App\Parser\Seo\SeoParser;
use Logia\Core\Parser\BaseParser;

class ExperienceAreaParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) {
            return null;
        }

        return [
            'id' => $data->id,

            'type' => optional($data->type)->only(
                'id',
                'name'
            ),

            'name' => $data->name,
            'description' => $data->description,
            'additionalContent' => $data->additionalContent,

            'featuredImage' => $data->featuredImageUrl(),
            'mapImage' => $data->mapImageUrl(),
            'banner' => $data->bannerUrl(),

            'customInformations' => $data->customInformationsWithIconUrl(),

            'tags' => self::tags($data),

            'experienceSection1Ids' =>
            $data->experienceSection1Ids,

            'experienceSection2Ids' =>
            $data->experienceSection2Ids,

            'propertyIds' =>
            $data->propertyIds,

            'blogIds' =>
            $data->blogIds,

            'experienceSection1' =>
            self::experiences($data, $data->getExperienceSection1Data()),

            'experienceSection2' =>
            self::experiences($data, $data->getExperienceSection2Data()),

            'properties' =>
            self::properties($data),

            'blogs' =>
            BlogParser::briefs(
                $data->getBlogData()
            ),

            'seo' =>
            SeoParser::first($data->seo),

            'createdAt' =>
            optional($data->createdAt)
                ->format('d/m/Y H:i'),
        ];
    }

    public static function brief($data)
    {
        if (!$data) {
            return null;
        }

        return [
            'id' => $data->id,

            'type' => optional($data->type)->only(
                'id',
                'name'
            ),

            'name' => $data->name,
            'description' => $data->description,
            'additionalContent' => $data->additionalContent,

            'featuredImage' => $data->featuredImageUrl(),
            'mapImage' => $data->mapImageUrl(),
            'banner' => $data->bannerUrl(),

            'customInformations' => $data->customInformationsWithIconUrl(),

            'tags' => self::tags($data),

            'experienceSection1' =>
            $data->getExperienceSection1Data()
                ->map(fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => self::typeWithSlug($item->type),
                    'seo' => $item->seo ? ['slug' => $item->seo->slug] : null,
                ])
                ->values(),

            'experienceSection2' =>
            $data->getExperienceSection2Data()
                ->map(fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => self::typeWithSlug($item->type),
                    'seo' => $item->seo ? ['slug' => $item->seo->slug] : null,
                ])
                ->values(),

            'properties' =>
            $data->getPropertyData()
                ->map(fn($item) => [
                    'id' => $item->id,
                    'nickname' => $item->nickname,
                ])
                ->values(),

            'blogs' =>
            BlogParser::briefs(
                $data->getBlogData()
            ),

            'seo' =>
            SeoParser::first($data->seo),
        ];
    }

    /**
     * Admin: {id, name}. Public detail ($withCardData): plus the data of an experience card.
     */
    private static function experiences($area, $experiences)
    {
        return $experiences
            ->map(function ($item) use ($area) {
                $row = ['id' => $item->id, 'name' => $item->name];

                if ($area->withCardData) {
                    $row += [
                        'type' => self::typeWithSlug($item->type),
                        'thumbnail' => $item->thumbnailUrl(),
                        'excerpt' => $item->excerpt,
                        'description' => $item->description,
                        'tags' => $item->tags->map(fn($tag) => [
                            'id' => $tag->id,
                            'name' => $tag->name,
                        ])->values(),
                        'seo' => SeoParser::first($item->seo),
                    ];
                }

                return $row;
            })
            ->values();
    }

    /**
     * Admin: {id, nickname}. Public detail ($withCardData): the same brief used by the property list.
     */
    private static function properties($area)
    {
        $properties = $area->getPropertyData();

        if ($area->withCardData) {
            return PropertyParser::briefs($properties);
        }

        return $properties
            ->map(fn($item) => ['id' => $item->id, 'nickname' => $item->nickname])
            ->values();
    }

    private static function typeWithSlug($type): ?array
    {
        if (!$type) {
            return null;
        }

        return [
            'id' => $type->id,
            'name' => $type->name,
            'seo' => [
                'slug' => optional($type->seo)->slug,
            ],
        ];
    }

    private static function tags($data): array
    {
        return $data->tags
            ->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name])
            ->values()
            ->all();
    }
}
