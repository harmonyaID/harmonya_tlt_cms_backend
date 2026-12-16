<?php

namespace App\Console\Commands\Migration;

use App\Models\Experience\Experience;
use App\Models\Experience\ExperienceArea;
use App\Models\Experience\ExperiencePhoto;
use App\Models\Experience\ExperienceType;
use App\Models\IslandGuide\IslandGuide;
use App\Models\IslandGuide\IslandGuideType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Moves the Island Guides of one type to Experience, by default
 * "Island Shop" to Play - Shopping:
 *
 *   php artisan island-guide:move-to-experience --dry-run
 *   php artisan island-guide:move-to-experience
 *
 * The content goes along as it is now in the admin, with its photos, catalogs,
 * SEO (same slug), ACF and visitor counts. The Island Guide itself is soft
 * deleted and its files are copied, not removed. Safe to re-run.
 */
class MoveIslandGuidesToExperienceCommand extends Command
{
    protected $signature = 'island-guide:move-to-experience
        {--from=Island Shop : Island Guide Type to move}
        {--type=Play : Experience Type to move to}
        {--area=Shopping : Experience Area to move to (created when missing)}
        {--dry-run : Only show what would be moved, write nothing}';

    protected $description = 'Move the Island Guides of one type (default: Island Shop) to Experience (default: Play - Shopping), including photos, catalogs, SEO and ACF.';

    /** Columns that are the same in both tables. */
    private const COLUMNS = [
        'locale', 'name', 'description', 'thumbnail', 'openHours', 'mapLocationUrl', 'instagram', 'website',
        'isActive', 'showInquiry', 'catalogs', 'additionalContent', 'createdAt', 'updatedAt',
    ];

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $key = fn (?string $name) => rtrim(mb_strtolower(trim((string) $name)), 's'); // "Island Shops" = "Island Shop"

        $guideTypes = IslandGuideType::all()->filter(fn ($type) => $key($type->name) === $key($this->option('from')));

        if ($guideTypes->isEmpty()) {
            $this->error("There is no Island Guide Type \"{$this->option('from')}\". Available: " . (IslandGuideType::pluck('name')->implode(', ') ?: 'none'));
            return self::FAILURE;
        }

        $type = ExperienceType::where('name', $this->option('type'))->first();

        if (!$type) {
            $this->error("There is no Experience Type \"{$this->option('type')}\".");
            return self::FAILURE;
        }

        $areaName = $this->option('area');
        $area = ExperienceArea::where('experienceTypeId', $type->id)->where('name', $areaName)->first();

        $this->info(($dryRun ? '[dry run] ' : '') . "Island Guide {$guideTypes->pluck('name')->implode(', ')} -> Experience {$type->name} - " . ($area?->name ?? "{$areaName} (new area)"));

        $guides = IslandGuide::with(['photos', 'seo', 'acf'])->whereIn('islandGuideTypeId', $guideTypes->pluck('id'))->orderBy('id')->get();
        $moved = $skipped = $failed = 0;

        foreach ($guides as $guide) {
            if ($existing = Experience::where('experienceTypeId', $type->id)->where('name', $guide->name)->first()) {
                $skipped++;
                $this->warn("  • #{$guide->id} {$guide->name}: skipped, Experience #{$existing->id} already has this name");
                continue;
            }

            $details = "{$guide->photos->count()} photo(s), " . count($guide->catalogs ?? []) . ' catalog(s), slug ' . ($guide->seo?->slug ?? '-');

            try {
                if ($dryRun) {
                    $this->line("  • #{$guide->id} {$guide->name} ({$details})");
                } else {
                    $area ??= ExperienceArea::create(['experienceTypeId' => $type->id, 'name' => $areaName]);
                    $experience = DB::transaction(fn () => $this->move($guide, $type, $area));
                    $this->line("  ✓ #{$guide->id} {$guide->name} -> Experience #{$experience->id} ({$details})");
                }
                $moved++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  ✗ #{$guide->id} {$guide->name}: {$e->getMessage()}");
                continue;
            }

            foreach ($this->notes($guide) as $note) {
                $this->warn("      ! {$note}");
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Would move: ' : 'Moved: ') . "{$moved}, Skipped: {$skipped}, Failed: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function move(IslandGuide $guide, ExperienceType $type, ExperienceArea $area): Experience
    {
        $experience = new Experience($guide->only(self::COLUMNS) + [
            'experienceTypeId' => $type->id,
            'experienceAreaId' => $area->id,
            'contactInfo' => filled($guide->whatsapp) ? ['whatsapp' => $guide->whatsapp] : null,
        ]);
        $experience->save();

        foreach ($guide->photos as $photo) {
            ExperiencePhoto::create(['experienceId' => $experience->id, 'photo' => $photo->photo, 'order' => $photo->order]);
        }

        // SEO, ACF and visitors change owner, so the slug stays the same
        foreach (['contentseo', 'contentacf', 'content_visitors'] as $table) {
            DB::table($table)
                ->where('contentableType', IslandGuide::class)
                ->where('contentableId', $guide->id)
                ->update(['contentableType' => Experience::class, 'contentableId' => $experience->id]);
        }

        foreach ($this->files($guide) as [$from, $to]) {
            if (is_file($from) && !is_file($to)) {
                if (!is_dir(dirname($to))) {
                    mkdir(dirname($to), 0777, true);
                }

                if (!copy($from, $to)) {
                    throw new \RuntimeException('could not copy ' . basename($from));
                }
            }
        }

        $guide->delete();

        return $experience;
    }

    /** @return array<int,array{0:string,1:string}> [file of the Island Guide, its place for the Experience] */
    private function files(IslandGuide $guide): array
    {
        $images = collect([$guide->thumbnail])->merge($guide->photos->pluck('photo'))->filter()->map(fn ($file) => [
            PathConstant::IMAGES_ISLAND_GUIDE_STORAGE_PUBLIC_PATH() . $file,
            PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH() . $file,
        ]);

        $catalogs = collect($guide->catalogs ?? [])->pluck('file')->filter()->map(fn ($file) => [
            PathConstant::PDF_ISLAND_GUIDE_STORAGE_PUBLIC_PATH() . $file,
            PathConstant::PDF_EXPERIENCE_STORAGE_PUBLIC_PATH() . $file,
        ]);

        return $images->merge($catalogs)->all();
    }

    /** Things to check by hand. */
    private function notes(IslandGuide $guide): array
    {
        $notes = [];

        foreach ($this->files($guide) as [$from, $to]) {
            if (!is_file($from) && !is_file($to)) {
                $notes[] = 'file not found: ' . basename($from);
            }
        }

        if ($guide->mapImage) {
            $notes[] = "an Experience has no map image, not moved: {$guide->mapImage}";
        }

        if ($guide->seo?->canonicalUrl) {
            $notes[] = "check the canonical URL: {$guide->seo->canonicalUrl}";
        }

        return $notes;
    }
}
