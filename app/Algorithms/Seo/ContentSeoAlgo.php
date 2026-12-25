<?php

namespace App\Algorithms\Seo;

use App\Http\Requests\Seo\SeoRule;
use App\Models\Configuration\WebsiteInformation;
use App\Models\Homepage\Homepage;
use App\Models\SEO\ContentSeo;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContentSeoAlgo
{
    public function __construct(
        protected mixed $contentable
    ) {
    }

    public function save(Request $request): ContentSeo
    {
        $seo = $request->input('seo', []);
        $contentSeo = $this->contentable->seo()->firstOrNew([]);

        $title = trim((string) ($seo['title'] ?? ''));
        if ($title === '') {
            $title = self::defaultTitle($this->contentable);
        }

        $slug = trim((string) ($seo['slug'] ?? ''));
        if ($slug === '' && !($this->contentable instanceof Homepage)) {
            $slug = self::defaultSlug($this->contentable, $contentSeo->id);
        }

        $contentSeo->fill([
            'info' => $seo['info'] ?? null,
            'title' => $title !== '' ? Str::limit($title, 255, '') : null,
            'slug' => $slug !== '' ? $slug : null,
            'description' => $seo['description'] ?? null,
            'metaKeyword' => $seo['metaKeyword'] ?? null,
            'canonicalUrl' => $seo['canonicalUrl'] ?? null,
            'robotIndex' => $seo['robotIndex'] ?? true,
            'robotFollow' => $seo['robotFollow'] ?? true,
            'schemaMarkup' => $seo['schemaMarkup'] ?? null,
        ]);

        if ($request->boolean('seo.deleteThumbnail')) {
            $this->deleteThumbnail($contentSeo);
            $contentSeo->thumbnail = null;
        }

        if ($request->hasFile('seo.thumbnail') && $request->file('seo.thumbnail')->isValid()) {
            $contentSeo->thumbnail = $this->uploadThumbnail($request, $contentSeo);
        }

        $this->contentable->seo()->save($contentSeo);

        return $contentSeo->refresh();
    }

    public static function defaultTitle(mixed $contentable): string
    {
        $siteTitle = trim((string) WebsiteInformation::query()->value('title'));
        $itemTitle = self::itemTitle($contentable);

        if ($contentable instanceof Homepage) {
            return $siteTitle;
        }

        if ($siteTitle !== '' && $itemTitle !== '') {
            return Str::limit("{$siteTitle} - {$itemTitle}", 255, '');
        }

        return Str::limit($itemTitle !== '' ? $itemTitle : $siteTitle, 255, '');
    }

    public static function defaultSlug(mixed $contentable, ?int $ignoreSeoId = null): string
    {
        if ($contentable instanceof Homepage) {
            return '';
        }

        $base = Str::slug(self::itemTitle($contentable));
        if ($base === '') {
            $base = Str::slug(class_basename($contentable) . '-' . ($contentable->id ?? Str::random(6)));
        }

        $base = Str::limit($base, 240, '');
        $types = SeoRule::slugGroup(get_class($contentable));

        $slug = $base;
        $suffix = 2;

        while (
            ContentSeo::query()
                ->where('slug', $slug)
                ->when($ignoreSeoId, fn ($q) => $q->where('id', '!=', $ignoreSeoId))
                ->when($types, fn ($q) => $q->whereIn('contentableType', $types))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public static function itemTitle(mixed $contentable): string
    {
        foreach (['title', 'nickname', 'name'] as $field) {
            $val = trim((string) ($contentable->{$field} ?? ''));
            if ($val !== '') {
                return $val;
            }
        }

        return '';
    }

    /*
    |--------------------------------------------------------------------------
    | Functions
    |--------------------------------------------------------------------------
    */

    private function uploadThumbnail(Request $request, ContentSeo $contentSeo): string
    {
        $image = $request->file('seo.thumbnail');

        $dirPath = PathConstant::IMAGES_SEO_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        if ($contentSeo->thumbnail && file_exists($dirPath . $contentSeo->thumbnail)) {
            unlink($dirPath . $contentSeo->thumbnail);
        }

        $filename = filename(
            $image,
            $request->input('seo.title')
                ?: $request->input('seo.slug')
                ?: class_basename($this->contentable)
        );

        $image->move($dirPath, $filename);

        return $filename;
    }

    private function deleteThumbnail(ContentSeo $contentSeo): void
    {
        if ($contentSeo->thumbnail) {
            $dirPath = PathConstant::IMAGES_SEO_STORAGE_PUBLIC_PATH();
            if (file_exists($dirPath . $contentSeo->thumbnail)) {
                unlink($dirPath . $contentSeo->thumbnail);
            }
        }
    }
}
