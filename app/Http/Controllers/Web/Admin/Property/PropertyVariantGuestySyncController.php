<?php

namespace App\Http\Controllers\Web\Admin\Property;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGuestyVariantsJob;
use App\Models\Property\PropertyVariant;
use App\Parser\Property\PropertyVariantParser;
use App\Services\Constant\Access\AccessPermissionName;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Guesty\GuestyClient;
use App\Services\Guesty\GuestyVariantSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PropertyVariantGuestySyncController extends Controller
{
    public function __construct()
    {
        if (config('auth.with-permission')) {
            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_VARIANT_VIEW);
                return $next($request);
            })->only(['status']);

            $this->middleware(function ($request, $next) {
                has_permission_staff(AccessPermissionName::STAFF_PROPERTY_VARIANT_UPDATE);
                return $next($request);
            })->only(['sync', 'syncAll']);
        }
    }

    /**
     * "Sync" button of one property variant: pull its Guesty data now.
     */
    public function sync($id, Request $request, GuestyVariantSyncService $service)
    {
        $variant = PropertyVariant::find($id);
        if (!$variant) {
            errPropertyVariantGet();
        }

        if (!$variant->guestyId) {
            error(422, 'Property variant ini belum terhubung ke Guesty (guestyId kosong)');
        }

        if (!app(GuestyClient::class)->isConfigured()) {
            error(503, 'Guesty belum dikonfigurasi');
        }

        set_time_limit(120);

        try {
            $service->syncVariant($variant, $request->boolean('photos'));
        } catch (\Throwable $e) {
            report($e);
            error(502, 'Gagal sync dari Guesty: ' . $e->getMessage());
        }

        activity()->setCausedBy()
            ->setReference($variant)
            ->setType(ActivityType::PROPERTY_VARIANT)
            ->setAction(ActivityAction::UPDATE)
            ->log("Sync property variant from Guesty: " . $variant->nickname);

        return success(PropertyVariantParser::first($variant->fresh()));
    }

    /**
     * "Sync All" button: sync every variant with a guestyId, in the background.
     */
    public function syncAll(Request $request)
    {
        if (!app(GuestyClient::class)->isConfigured()) {
            error(503, 'Guesty belum dikonfigurasi');
        }

        // A lock left behind by a finished sync must not block a new one
        if (!GuestyVariantSyncService::status()['running']) {
            Cache::forget(GuestyVariantSyncService::LOCK_KEY);
        }

        // one bulk sync at a time
        if (!Cache::add(GuestyVariantSyncService::LOCK_KEY, true, 3600)) {
            return success(['queued' => false] + GuestyVariantSyncService::status());
        }

        Cache::put(GuestyVariantSyncService::STATUS_KEY,
            ['running' => true, 'total' => 0, 'synced' => 0, 'failed' => 0, 'finishedAt' => null], 3600);

        SyncGuestyVariantsJob::dispatch($request->boolean('photos'));

        return success(['queued' => true] + GuestyVariantSyncService::status());
    }

    /**
     * Bulk sync progress (polled by the FE).
     */
    public function status()
    {
        $status = GuestyVariantSyncService::status();

        // the lock is released when the job is done
        if (!$status['running']) {
            Cache::forget(GuestyVariantSyncService::LOCK_KEY);
        }

        return success($status);
    }
}
