<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Parser\Seo\SeoParser;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class FillPropertyCanonicalUrlCommand extends Command
{
    protected $signature = 'properties:fill-canonical-url
        {--force : Timpa juga canonical yang sebelumnya dibuat otomatis (pola .../stay/{slug}) dengan domain FRONTEND_URL sekarang}
        {--dry-run : Tampilkan perubahan tanpa menyimpan}';

    protected $description = 'Isi SEO canonicalUrl property & property variant yang kosong dengan FRONTEND_URL/stay/{slug}';

    public function handle()
    {
        $path = (string) config('services.sitemap.property_path', '/stay');

        if (!SeoParser::canonicalUrl('test', $path)) {
            $this->error('FRONTEND_URL belum di-set (dan Website Information > websiteUrl kosong).');
            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');
        $suffix = '/' . trim($path, '/') . '/';

        $updated = 0;
        $skipped = 0;

        foreach ([Property::class, PropertyVariant::class] as $model) {
            $label = class_basename($model);

            $model::with('seo')->chunkById(100, function ($items) use ($label, $path, $suffix, $force, $dryRun, &$updated, &$skipped) {
                foreach ($items as $item) {
                    $seo = $item->seo;

                    if (!$seo || !$seo->slug) {
                        $skipped++;
                        continue;
                    }

                    $current = $seo->canonicalUrl;

                    // canonical diisi manual (bukan pola .../stay/{slug}) tidak pernah disentuh
                    $isAuto = $current && Str::endsWith(rtrim($current, '/'), $suffix . ltrim($seo->slug, '/'));

                    if ($current && !($force && $isAuto)) {
                        $skipped++;
                        continue;
                    }

                    $url = SeoParser::canonicalUrl($seo->slug, $path);

                    if ($current === $url) {
                        $skipped++;
                        continue;
                    }

                    $this->line("  {$label} #{$item->id} {$item->nickname}: " . ($current ?: '(kosong)') . " -> {$url}");

                    if (!$dryRun) {
                        $seo->canonicalUrl = $url;
                        $seo->save();
                    }

                    $updated++;
                }
            });
        }

        $this->newLine();
        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Done. Updated: {$updated}, Skipped: {$skipped}");

        return self::SUCCESS;
    }
}
