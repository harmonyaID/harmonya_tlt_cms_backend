<?php

namespace App\Console\Commands\Migration;

use App\Services\WordPress\WordPressCsvReader;
use App\Services\WordPress\WordPressStayImporter;
use App\Console\Concerns\CleansPathArgument;
use Illuminate\Console\Command;

/**
 * Completes the photos of the Bookeasy Properties imported by wp-import:stays:
 * the Master Slider gallery of each WordPress Stay page was not in the export,
 * so only a few photos were imported. The slides are read from the live page.
 *
 * Only Properties imported from the same WordPress row (same SEO slug) are
 * touched; photos already there are kept, missing ones are added after them.
 * Safe to re-run.
 */
class ImportStayGalleryFromWordPressCommand extends Command
{
    use CleansPathArgument;

    protected $signature = 'wp-import:stay-gallery
        {csv? : Path of the "Select Portfolio Export" CSV with the Type column (default: public/migration/wordpress/select-portfolio-export.csv)}
        {--images= : Folder with photo files to use before downloading (default: public/migration/wordpress/images)}
        {--only= : Only the WordPress post with this ID}
        {--dry-run : Only list how many photos each Property would get, write nothing}';

    protected $description = 'Add the WordPress gallery (Master Slider) photos to the Bookeasy Properties imported by wp-import:stays.';

    public function handle(WordPressCsvReader $reader, WordPressStayImporter $importer)
    {
        $path = $this->cleanPath($this->argument('csv')) ?: public_path('migration/wordpress/select-portfolio-export.csv');

        if (!is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $imageDir = $this->cleanPath($this->option('images')) ?: public_path('migration/wordpress/images');
        $only = $this->option('only');
        $dryRun = (bool) $this->option('dry-run');

        $this->info(($dryRun ? '[dry run] ' : '') . 'Adding WordPress gallery photos to Bookeasy Properties ...');

        $total = 0;
        $failed = 0;

        foreach ($reader->read($path) as $row) {
            if (!$importer->resolve($row) || ($only && (string) ($row['ID'] ?? '') !== (string) $only)) {
                continue;
            }

            $label = 'WP ' . ($row['ID'] ?? '?') . ' ' . $importer->name($row);
            $property = $importer->importedProperty($row);

            if (!$property) {
                continue; // not imported as Bookeasy Property (e.g. it is a Guesty variant)
            }

            try {
                if ($dryRun) {
                    $slides = count($importer->sliderImageUrls($row));
                    $this->line("  • {$label} -> Property #{$property->id}: {$property->photos()->count()} photo(s), slider has {$slides}");
                    continue;
                }

                $added = $importer->syncPhotos($property, $row, $imageDir, true);
                $total += $added;
                $this->line("  ✓ {$label} -> Property #{$property->id}: +{$added} photo(s)");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  ✗ {$label} - " . $e->getMessage());
            }
        }

        if ($importer->missingPhotos) {
            $this->newLine();
            $this->warn(count($importer->missingPhotos) . ' photo(s) could not be downloaded: ' . implode(', ', array_slice($importer->missingPhotos, 0, 20)));
        }

        $this->newLine();
        $this->info(($dryRun ? 'Dry run done.' : "Done. Added: {$total}") . ", Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
