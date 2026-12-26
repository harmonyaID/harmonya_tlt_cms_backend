<?php

namespace App\Parser\Experience;

use App\Parser\Seo\SeoParser;
use Logia\Core\Parser\BaseParser;

class ExperienceTypeParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) return null;

        return [
            'id' => $data->id,
            'name' => $data->name,
            'order' => $data->order,
            'excerpt' => $data->excerpt,
            'description' => $data->description,
            'additionalContent' => $data->additionalContent,
            'blogs' => $data->blogs->map(fn($blog) => ['id' => $blog->id, 'title' => $blog->title])->values(),
            'featuredImage' => $data->featuredImageUrl(),
            'banner' => $data->bannerUrl(),
            'seo' => SeoParser::first($data->seo),
            'createdAt' => optional($data->createdAt)->format('d/m/Y H:i'),
        ];
    }

    public static function brief($data)
    {
        if (!$data) return null;

        return [
            'id' => $data->id,
            'name' => $data->name,
            'order' => $data->order,
            'excerpt' => $data->excerpt,
            'description' => $data->description,
            'additionalContent' => $data->additionalContent,
            'blogs' => $data->blogs->map(fn($blog) => ['id' => $blog->id, 'title' => $blog->title])->values(),
            'featuredImage' => $data->featuredImageUrl(),
            'banner' => $data->bannerUrl(),
            'seo' => SeoParser::first($data->seo),

        ];
    }
}
