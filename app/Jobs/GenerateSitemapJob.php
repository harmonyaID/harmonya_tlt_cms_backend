<?php

namespace App\Jobs;

use App\Services\Sitemap\SitemapManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

class GenerateSitemapJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    // FE bisa lambat (~5-10 detik per halaman): crawl ±250 halaman butuh 15-20 menit.
    // Queue retry_after (DB_QUEUE_RETRY_AFTER) harus lebih besar dari nilai ini.
    public int $timeout = 1800;
    public int $tries = 1;

    public function handle(): void
    {
        // izinkan perubahan berikutnya memicu scan baru
        Cache::forget(SitemapManager::PENDING_KEY);

        if (SitemapManager::websiteUrl()) {
            SitemapManager::generate();
        }
    }

    public function failed(\Throwable $e): void
    {
        Cache::forget(SitemapManager::PENDING_KEY);
        Cache::forget(SitemapManager::GENERATING_KEY);
    }
}
