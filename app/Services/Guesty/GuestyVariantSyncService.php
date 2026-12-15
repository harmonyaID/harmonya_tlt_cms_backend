<?php

namespace App\Services\Guesty;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use Illuminate\Support\Facades\Cache;

/**
 * Pulls Guesty data again for existing PropertyVariants (by guestyId).
 * New variants from Guesty are still created by `properties:import-guesty`.
 */
class GuestyVariantSyncService
{
    const STATUS_KEY = 'guesty:variant-sync';

    /** Held while a bulk sync runs, so only one runs at a time. */
    const LOCK_KEY = 'guesty:variant-sync:lock';

    public function __construct(
        protected GuestyClient $client,
        protected GuestyPropertyImporter $importer
    ) {}

    /**
     * Sync one variant.
     *
     * @throws \InvalidArgumentException when the variant is not linked to Guesty
     * @throws \Exception when Guesty cannot be reached / the listing is not found
     */
    public function syncVariant(PropertyVariant $variant, bool $withPhotos = false): PropertyVariant|Property
    {
        if (!$variant->guestyId) {
            throw new \InvalidArgumentException('Property variant ini belum terhubung ke Guesty (guestyId kosong).');
        }

        if (!$this->client->isConfigured()) {
            throw new \RuntimeException('Guesty belum dikonfigurasi.');
        }

        $listing = $this->client->getListing($variant->guestyId);

        $this->importer->withPhotos = $withPhotos;

        return $this->importer->import($listing);
    }

    /**
     * Sync one parent Property from its Guesty Multi-Unit (MTL) listing: capacity,
     * currency and pricing. A Property whose guestyId is not an MTL listing is skipped
     * (returns null), so no new variant is created.
     */
    public function syncParent(Property $property): ?Property
    {
        if (!$property->guestyId || !$this->client->isConfigured()) {
            return null;
        }

        $listing = $this->client->getListing($property->guestyId);

        if (($listing['type'] ?? null) !== 'MTL') {
            return null;
        }

        return $this->importer->import($listing);
    }

    /**
     * Sync every variant with a guestyId, then the Multi-Unit parent Properties.
     *
     * @param callable|null $progress fn(PropertyVariant|Property $item, bool $ok, ?string $error)
     *
     * @return array{total:int, synced:int, failed:int}
     */
    public function syncAll(bool $withPhotos = false, ?callable $progress = null, ?array $ids = null): array
    {
        $query = PropertyVariant::query()
            ->whereNotNull('guestyId')
            ->where('guestyId', '!=', '')
            ->when($ids, fn($q) => $q->whereIn('id', $ids))
            ->orderBy('id');

        // Multi-Unit (MTL) parent Properties are only synced by a full sync (no $ids)
        $parents = $ids ? null : Property::query()
            ->whereNotNull('guestyId')
            ->where('guestyId', '!=', '')
            ->orderBy('id');

        $result = [
            'total' => (clone $query)->count() + ($parents ? (clone $parents)->count() : 0),
            'synced' => 0,
            'failed' => 0,
        ];

        $query->each(function (PropertyVariant $variant) use (&$result, $withPhotos, $progress) {
            try {
                $this->syncVariant($variant, $withPhotos);
                $result['synced']++;
                $progress && $progress($variant, true, null);
            } catch (\Throwable $e) {
                $result['failed']++;
                report($e);
                $progress && $progress($variant, false, $e->getMessage());
            }

            Cache::put(self::STATUS_KEY, ['running' => true] + $result, 3600);
        });

        $parents?->each(function (Property $property) use (&$result, $progress) {
            try {
                if ($this->syncParent($property)) {
                    $result['synced']++;
                    $progress && $progress($property, true, null);
                } else {
                    // guestyId is not a Multi-Unit listing: nothing synced, not counted
                    $result['total']--;
                }
            } catch (\Throwable $e) {
                $result['failed']++;
                report($e);
                $progress && $progress($property, false, $e->getMessage());
            }

            Cache::put(self::STATUS_KEY, ['running' => true] + $result, 3600);
        });

        return $result;
    }

    public static function status(): array
    {
        return Cache::get(self::STATUS_KEY, [
            'running' => false, 'total' => 0, 'synced' => 0, 'failed' => 0, 'finishedAt' => null,
        ]);
    }
}
