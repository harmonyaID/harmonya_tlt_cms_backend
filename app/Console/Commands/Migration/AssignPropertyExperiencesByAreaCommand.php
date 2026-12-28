<?php

namespace App\Console\Commands\Migration;

use App\Models\Experience\Experience;
use App\Models\Experience\ExperienceArea;
use App\Models\Property\Property;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class AssignPropertyExperiencesByAreaCommand extends Command
{
    protected $signature = 'properties:assign-experiences-by-area
        {--only-empty : Only assign to properties that currently have no assigned experiences}
        {--dry-run : Only show what would be assigned, write nothing}';

    protected $description = 'Assign active Experiences to each Property by matching its PropertyArea with ExperienceArea (including section 1 & 2 experiences).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $onlyEmpty = (bool) $this->option('only-empty');

        $experienceAreas = ExperienceArea::all();
        $updated = 0;
        $skipped = 0;

        Property::with(['addresses.area', 'variants.addresses.area', 'experiences'])
            ->orderBy('id')
            ->chunk(50, function (Collection $properties) use ($experienceAreas, $dryRun, $onlyEmpty, &$updated, &$skipped) {
                foreach ($properties as $property) {
                    if ($onlyEmpty && $property->experiences->isNotEmpty()) {
                        $skipped++;
                        continue;
                    }

                    $areaName = trim((string) $property->cardArea()?->name);
                    if ($areaName === '') {
                        $this->warn(" - #{$property->id} {$property->nickname}: no PropertyArea");
                        $skipped++;
                        continue;
                    }

                    $matchedAreas = $this->matchExperienceAreas($areaName, $experienceAreas);
                    if ($matchedAreas->isEmpty()) {
                        $this->warn(" - #{$property->id} {$property->nickname} [{$areaName}]: no matching ExperienceArea");
                        $skipped++;
                        continue;
                    }

                    $experienceIds = $this->collectExperienceIds($matchedAreas);
                    if (empty($experienceIds)) {
                        $this->warn(" - #{$property->id} {$property->nickname} [{$areaName}]: no active experiences in matched area(s)");
                        $skipped++;
                        continue;
                    }

                    $updated++;
                    $areaLabels = $matchedAreas->pluck('name')->implode(', ');
                    $this->line(" - #{$property->id} {$property->nickname} [{$areaName}] => [{$areaLabels}] (" . count($experienceIds) . ' experiences)');

                    if (!$dryRun) {
                        $syncData = [];
                        foreach (array_values($experienceIds) as $index => $expId) {
                            $syncData[$expId] = ['order' => $index];
                        }
                        $property->experiences()->sync($syncData);
                    }
                }
            });

        $this->newLine();
        $this->info(($dryRun ? '[dry run] Would assign: ' : 'Assigned: ') . $updated . " | Skipped: {$skipped}");

        return self::SUCCESS;
    }

    private function matchExperienceAreas(string $propertyAreaName, Collection $experienceAreas): Collection
    {
        $needle = strtolower(trim($propertyAreaName));

        $tokens = match (true) {
            str_contains($needle, 'sandy bay'),
            str_contains($needle, 'mushroom') => ['sandy bay', 'mushroom'],
            str_contains($needle, 'ceningan') => ['ceningan'],
            str_contains($needle, 'tamarind') => ['tamarind'],
            str_contains($needle, 'jungutbatu') => ['jungutbatu'],
            default => [$needle],
        };

        return $experienceAreas->filter(function (ExperienceArea $ea) use ($tokens) {
            $name = strtolower((string) $ea->name);
            foreach ($tokens as $token) {
                if (str_contains($name, $token)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * Collect active Experience IDs belonging directly to the matched
     * ExperienceArea(s) or assigned in their Section 1 & Section 2.
     */
    private function collectExperienceIds(Collection $matchedAreas): array
    {
        $areaIds = $matchedAreas->pluck('id')->all();

        $sectionIds = $matchedAreas
            ->flatMap(fn (ExperienceArea $ea) => array_merge(
                (array) ($ea->experienceSection1Ids ?? []),
                (array) ($ea->experienceSection2Ids ?? [])
            ))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $directIds = Experience::where('isActive', true)
            ->whereIn('experienceAreaId', $areaIds)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $activeSectionIds = empty($sectionIds)
            ? []
            : Experience::where('isActive', true)
                ->whereIn('id', $sectionIds)
                ->pluck('id')
                ->all();

        // Keep section order first, then any remaining direct area experiences
        $activeLookup = array_flip($activeSectionIds);
        $orderedSectionIds = array_values(array_filter($sectionIds, fn ($id) => isset($activeLookup[$id])));

        return array_values(array_unique(array_merge($orderedSectionIds, $directIds)));
    }
}
