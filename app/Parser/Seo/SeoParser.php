<?php

namespace App\Parser\Seo;

use App\Services\Sitemap\SitemapManager;
use Logia\Core\Parser\BaseParser;

class SeoParser extends BaseParser
{
    /**
     * @param string|null $pagePath FE path of the content's detail page (e.g. "/stay").
     *                              When given and no canonical URL is set, it is built as
     *                              FRONTEND_URL + pagePath + "/" + slug.
     */
    public static function first($data, ?string $pagePath = null)
    {
        if (!$data) {
            return null;
        }

        return [
            'info' => $data->info,
            'title' => $data->title,
            'slug' => $data->slug,
            'description' => $data->description,
            'metaKeyword' => $data->metaKeyword,
            'canonicalUrl' => $data->canonicalUrl ?: self::canonicalUrl($data->slug, $pagePath),
            'thumbnail' => $data->thumbnailUrl(),
            'robotIndex' => $data->robotIndex,
            'robotFollow' => $data->robotFollow,
            'schemaMarkup' => $data->schemaMarkup,
        ];
    }

    public static function canonicalUrl(?string $slug, ?string $pagePath): ?string
    {
        if (!$slug || $pagePath === null) {
            return null;
        }

        $base = self::frontendUrl();

        if ($base === '') {
            return null;
        }

        $path = trim($pagePath, '/');

        return $base . ($path !== '' ? '/' . $path : '') . '/' . ltrim($slug, '/');
    }

    /**
     * FRONTEND_URL from .env, falling back to Website Information > websiteUrl
     * (admin). Resolved once per request.
     */
    private static function frontendUrl(): string
    {
        $attributes = request()->attributes;

        if (!$attributes->has('seoFrontendUrl')) {
            $attributes->set('seoFrontendUrl', rtrim(
                (string) (config('app.frontend_url') ?: SitemapManager::websiteUrl()),
                '/'
            ));
        }

        return $attributes->get('seoFrontendUrl');
    }
}
