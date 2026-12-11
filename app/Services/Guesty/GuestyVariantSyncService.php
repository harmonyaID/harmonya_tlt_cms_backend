<?php

namespace App\Services\Guesty;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use Illuminate\Support\Facades\Cache;

/**
 * Menarik ulang data Guesty untuk PropertyVariant yang sudah ada (berdasarkan guestyId).
 * Pembuatan variant baru dari Guesty tetap lewat `properties:import-guesty`.
 */
class GuestyVariantSyncService
{
    const STATUS_KEY = 'guesty:variant-sync';

    public function __construct(
        protected GuestyClient $client,
        protected GuestyPropertyImporter $importer
    ) {}

    /**
     * Sync satu variant.
     *
     * @throws \InvalidArgumentException jika variant belum terhubung ke Guesty
     * @throws \Exception jika Guesty tidak bisa dihubungi / listing tidak ditemukan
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
     * Sync satu Property induk dari listing Multi-Unit (MTL) Guesty: kapasitas,
     * currency dan harga. Property yang guestyId-nya bukan listing MTL dilewati
     * (return null), supaya tidak membuat variant baru.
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
     * Sync semua variant yang punya guestyId, lalu Property induk Multi-Unit.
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

        // Property induk Multi-Unit (MTL) hanya ikut ketika sync semua (tanpa $ids)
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
                    // guestyId bukan listing Multi-Unit: tidak ada yang di-sync, tidak dihitung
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
