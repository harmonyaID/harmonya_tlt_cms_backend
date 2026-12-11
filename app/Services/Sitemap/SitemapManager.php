<?php

namespace App\Services\Sitemap;

use App\Jobs\GenerateSitemapJob;
use App\Models\Blog\Blog;
use App\Models\Configuration\WebsiteInformation;
use App\Models\Experience\ExperienceArea;
use App\Models\Offer\Offer;
use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Services\Constant\Property\PropertyStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SitemapManager
{
    const GENERATING_KEY = 'sitemap:generating';
    const PENDING_KEY = 'sitemap:pending';

    public static function websiteUrl(): ?string
    {
        return optional(WebsiteInformation::first())->websiteUrl ?: null;
    }

    /**
     * Link sitemap.xml di BE (ikut route publik).
     */
    public static function link(): string
    {
        return url('/api/public/sitemap.xml');
    }

    public static function info(): array
    {
        $disk = Storage::disk(SitemapCrawler::DISK);
        $exists = $disk->exists(SitemapCrawler::FILE_PATH);

        return [
            'websiteUrl' => self::websiteUrl(),
            'link' => self::link(),
            'generated' => $exists,
            'generating' => Cache::has(self::GENERATING_KEY),
            'generatedAt' => $exists ? date('c', $disk->lastModified(SitemapCrawler::FILE_PATH)) : null,
            'urlCount' => $exists ? substr_count($disk->get(SitemapCrawler::FILE_PATH), '<url>') : 0,
        ];
    }

    /**
     * Scan sekarang (sinkron). Dipakai oleh job dan command.
     */
    public static function generate(?string $url = null, ?int $maxPages = null): array
    {
        $url = $url ?: self::websiteUrl();
        if (!$url) {
            throw new \InvalidArgumentException('Website url belum diisi');
        }

        $maxPages = $maxPages ?: (int)config('services.sitemap.max_pages', 600);

        Cache::put(self::GENERATING_KEY, true, 1800);
        try {
            return (new SitemapCrawler(
                $url,
                $maxPages,
                batchSize: (int)config('services.sitemap.batch_size', 4),
                seedPaths: self::seedPaths()
            ))->run();
        } finally {
            Cache::forget(self::GENERATING_KEY);
        }
    }

    /**
     * Path halaman yang tidak ditemukan lewat link (card di FE dimuat lewat JavaScript),
     * diambil dari database + daftar halaman statis di config. Kandidat saja: crawler
     * memverifikasi ke situs, jadi yang 404 / noindex di FE tidak masuk sitemap.
     */
    public static function seedPaths(): array
    {
        $paths = [];

        $add = function (string $configKey, string $default, ?string $slug) use (&$paths) {
            if ($slug) {
                $base = '/' . trim((string)config("services.sitemap.$configKey", $default), '/');
                $paths[$base . '/' . ltrim($slug, '/')] = true;
            }
        };

        // /stay/{slug}: property & property variant aktif (sub-unit Guesty tidak tampil di website)
        $variants = PropertyVariant::publiclyVisible()->with('seo')->get();
        $properties = Property::where('statusId', PropertyStatus::ACTIVE_ID)->with('seo')->get();

        $variants->concat($properties)
            ->each(fn ($item) => $add('property_path', '/stay', optional($item->seo)->slug));

        // /offers/{slug}: offer aktif yang sedang berjalan
        Offer::where('isActive', true)->running()->get(['id', 'slug'])
            ->each(fn ($offer) => $add('offer_path', '/offers', $offer->slug));

        // /neighbourhood/{slug}: experience area
        ExperienceArea::with('seo')->get()
            ->each(fn ($area) => $add('neighbourhood_path', '/neighbourhood', optional($area->seo)->slug));

        // /blog/{slug}: blog yang tampil di website
        Blog::publiclyListed()->get(['blogs.id', 'blogs.slug'])
            ->each(fn ($blog) => $add('blog_path', '/blog', $blog->slug));

        foreach ((array)config('services.sitemap.static_paths', []) as $path) {
            $paths['/' . ltrim($path, '/')] = true;
        }

        return array_keys($paths);
    }

    /**
     * Antrekan scan di background. Return false kalau sudah ada yang menunggu / berjalan.
     */
    public static function queue(int $delaySeconds = 0): bool
    {
        if (!self::websiteUrl()) {
            return false;
        }

        // debounce: banyak perubahan beruntun cukup memicu satu scan
        if (!Cache::add(self::PENDING_KEY, true, $delaySeconds + 600)) {
            return false;
        }

        $job = GenerateSitemapJob::dispatch();
        if ($delaySeconds > 0) {
            $job->delay(now()->addSeconds($delaySeconds));
        }

        return true;
    }
}
