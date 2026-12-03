<?php

namespace App\Jobs;

use App\Services\Guesty\GuestyVariantSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

class SyncGuestyVariantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 3000;
    public int $tries = 1;

    public function __construct(public bool $withPhotos = false)
    {
    }

    public function handle(GuestyVariantSyncService $service): void
    {
        $result = $service->syncAll($this->withPhotos);

        Cache::put(GuestyVariantSyncService::STATUS_KEY,
            ['running' => false, 'finishedAt' => now()->toIso8601String()] + $result, 86400);
    }

    public function failed(\Throwable $e): void
    {
        Cache::put(GuestyVariantSyncService::STATUS_KEY,
            ['running' => false, 'total' => 0, 'synced' => 0, 'failed' => 0,
             'finishedAt' => now()->toIso8601String(), 'error' => $e->getMessage()], 86400);
    }
}
