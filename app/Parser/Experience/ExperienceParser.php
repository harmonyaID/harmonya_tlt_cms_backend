<?php

namespace App\Parser\Experience;

use App\Parser\Acf\AcfParser;
use App\Parser\Seo\SeoParser;
use Logia\Core\Parser\BaseParser;

class ExperienceParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) {
            return null;
        }

        $photos = [];

        foreach ($data->photos as $photo) {
            $photos[] = [
                'id' => $photo->id,
                'photo' => $photo->photoUrl(),
                'order' => $photo->order,
            ];
        }

        return [
            'id' => $data->id,
            'type' => optional($data->type)->only('id', 'name'),
            'area' => self::formatArea($data->area),
            'name' => $data->name,
            'excerpt' => $data->excerpt,
            'description' => $data->description,
            'additionalContent' => $data->additionalContent,
            'address' => $data->address,
            'openHours' => $data->openHours,
            'thumbnail' => $data->thumbnailUrl(),
            'mapImage' => $data->mapImageUrl(),
            'mapLocationUrl' => $data->mapLocationUrl,
            'contactInfo' => $data->contactInfo,
            'whatsapp' => $data->contactInfo['whatsapp'] ?? null,
            'instagram' => $data->instagram,
            'website' => $data->website,
            'catalogs' => $data->catalogsWithUrl(),
            'locale' => $data->locale,
            'isActive' => $data->isActive,
            'showInquiry' => $data->showInquiry,
            'photos' => $photos,
            'tags' => $data->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ];
            }),
            'seo' => SeoParser::first($data->seo),
            'acf' => AcfParser::forContent($data->acf),
            'createdAt' => optional($data->createdAt)->format('d/m/Y H:i'),
        ];
    }

    public static function brief($data)
    {
        if (!$data) {
            return null;
        }

        return [
            'id' => $data->id,
            'type' => optional($data->type)->only('id', 'name'),
            'area' => self::formatArea($data->area),
            'name' => $data->name,
            'excerpt' => $data->excerpt,
            'address' => $data->address,
            'openHours' => $data->openHours,
            'thumbnail' => $data->thumbnailUrl(),
            'contactInfo' => $data->contactInfo,
            'whatsapp' => $data->contactInfo['whatsapp'] ?? null,
            'instagram' => $data->instagram,
            'locale' => $data->locale,
            'isActive' => $data->isActive,
            'showInquiry' => $data->showInquiry,
            'tags' => $data->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ];
            }),
            'createdAt' => optional($data->createdAt)->format('d/m/Y H:i'),
            'seo' => SeoParser::first($data->seo),
        ];
    }

    private static function formatArea($area): ?array
    {
        if (!$area) {
            return null;
        }

        return [
            'id' => $area->id,
            'name' => $area->name,
            'seo' => $area->seo ? ['slug' => $area->seo->slug] : null,
        ];
    }
}