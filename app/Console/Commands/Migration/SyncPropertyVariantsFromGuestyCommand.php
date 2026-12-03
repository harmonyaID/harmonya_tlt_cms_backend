<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\PropertyVariant;
use App\Services\Guesty\GuestyVariantSyncService;
use Illuminate\Console\Command;

class SyncPropertyVariantsFromGuestyCommand extends Command
{
    protected $signature = 'property-variants:sync-guesty
        {--id= : Hanya sync property variant dengan id ini}
        {--photos : Ikut unduh foto (hanya jika variant belum punya foto)}';

    protected $description = 'Tarik ulang data Guesty untuk property variant yang sudah ada (berdasarkan guestyId). Untuk variant baru pakai properties:import-guesty';

    public function handle(GuestyVariantSyncService $service)
    {
        $withPhotos = (bool)$this->option('photos');

        if ($id = $this->option('id')) {
            $variant = PropertyVariant::find($id);
            if (!$variant) {
                $this->error("Property variant #{$id} tidak ditemukan.");
                return self::FAILURE;
            }

            try {
                $service->syncVariant($variant, $withPhotos);
                $this->info("✓ Synced: {$variant->nickname}");
                return self::SUCCESS;
            } catch (\Throwable $e) {
                $this->error('✗ ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        $this->info('Syncing property variants from Guesty...');

        $result = $service->syncAll($withPhotos, function ($variant, $ok, $error) {
            $ok
                ? $this->line("  ✓ {$variant->nickname}")
                : $this->error("  ✗ {$variant->nickname} - {$error}");
        });

        $this->newLine();
        $this->info("Done. Total: {$result['total']}, Synced: {$result['synced']}, Failed: {$result['failed']}");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
