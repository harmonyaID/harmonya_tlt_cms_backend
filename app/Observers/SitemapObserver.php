<?php

namespace App\Observers;

use App\Services\Sitemap\SitemapManager;
use Illuminate\Database\Eloquent\Model;

/**
 * Triggers a new sitemap scan when content shown in the sitemap changes:
 * created, deleted, restored, or its publish status (draft/active), slug or noindex changes.
 */
class SitemapObserver
{
    /** columns that decide whether / where a page is published */
    private const WATCHED = [
        'isActive', 'statusId', 'status', 'visibility', 'slug', 'startDate', 'endDate',
        'robotIndex', 'websiteUrl',
    ];

    public function saved(Model $model): void
    {
        if ($model->wasRecentlyCreated || $model->wasChanged(self::WATCHED)) {
            $this->trigger();
        }
    }

    public function deleted(Model $model): void
    {
        $this->trigger();
    }

    public function restored(Model $model): void
    {
        $this->trigger();
    }

    private function trigger(): void
    {
        try {
            SitemapManager::queue((int)config('services.sitemap.auto_delay', 60));
        } catch (\Throwable $e) {
            // the sitemap must never make saving content fail
            report($e);
        }
    }
}
