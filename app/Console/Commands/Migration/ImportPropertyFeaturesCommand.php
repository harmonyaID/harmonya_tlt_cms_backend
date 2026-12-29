<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\Property;
use App\Models\Setting\SettingPropertyFeature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportPropertyFeaturesCommand extends Command
{
    protected $signature = 'properties:import-features
        {--delete-marked : Soft-delete properties marked as "delete" in the sheet}
        {--sync-occupancy : Also update properties.occupancy to match the Guest feature}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Update property features (Bed, Bedroom, Bathroom, Guest) from database/migration-data/property-features.json.';

    private const FEATURE_NAMES = ['Bed', 'Bedroom', 'Bathroom', 'Guest'];

    public function handle(): int
    {
        $path = database_path('migration-data/property-features.json');
        if (!is_file($path)) {
            $this->error("Data file not found: {$path}");
            return self::FAILURE;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (!is_array($rows)) {
            $this->error('Invalid JSON in property-features.json');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $deleteMarked = (bool) $this->option('delete-marked');
        $syncOccupancy = (bool) $this->option('sync-occupancy');

        $properties = Property::with('features')->get();
        $featureMap = $this->resolveFeatures($dryRun);

        $updated = 0;
        $deleted = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $nickname = (string) ($row['nickname'] ?? '');
            $property = $this->findProperty($properties, $nickname);

            if (!$property) {
                $skipped[] = "{$nickname}: not found in properties";
                continue;
            }

            if (($row['action'] ?? null) === 'delete') {
                if ($deleteMarked) {
                    $deleted++;
                    $this->warn(" - #{$property->id} {$property->nickname}: DELETE");
                    if (!$dryRun) {
                        $property->delete();
                    }
                } else {
                    $this->line(" - #{$property->id} {$property->nickname}: marked delete in sheet (pass --delete-marked to delete)");
                }
                continue;
            }

            $existingValues = $property->features
                ->mapWithKeys(fn ($f) => [$f->name => $f->pivot?->value])
                ->all();

            $changes = [];
            $syncData = [];

            foreach (self::FEATURE_NAMES as $featureName) {
                $newValue = $row['features'][$featureName] ?? null;
                if ($newValue === null || $newValue === '') {
                    continue;
                }

                $newStr = (string) $newValue;
                $oldStr = isset($existingValues[$featureName]) ? (string) $existingValues[$featureName] : null;

                if ($oldStr !== $newStr) {
                    $changes[$featureName] = ['from' => $oldStr, 'to' => $newStr];
                }

                $feature = $featureMap[$featureName] ?? null;
                if ($feature) {
                    $syncData[$feature->id] = ['value' => $newStr];
                }
            }

            $occupancyChange = null;
            $guestValue = $row['features']['Guest'] ?? null;
            if ($syncOccupancy && $guestValue !== null && (int) $property->occupancy !== (int) $guestValue) {
                $occupancyChange = ['from' => $property->occupancy, 'to' => (int) $guestValue];
            }

            if (empty($changes) && $occupancyChange === null) {
                $this->line(" - #{$property->id} {$property->nickname}: (no changes)");
                continue;
            }

            $updated++;
            $summary = $changes;
            if ($occupancyChange !== null) {
                $summary['occupancy'] = $occupancyChange;
            }
            $this->line(" - #{$property->id} {$property->nickname}: " . json_encode($summary, JSON_UNESCAPED_UNICODE));

            if (!$dryRun) {
                if (!empty($syncData)) {
                    $property->features()->syncWithoutDetaching($syncData);
                }

                if ($occupancyChange !== null) {
                    $property->update(['occupancy' => $occupancyChange['to']]);
                }
            }
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] Would update: ' : 'Updated: ') . $updated);
        if ($deleteMarked) {
            $this->info(($dryRun ? '[dry run] Would delete: ' : 'Deleted: ') . $deleted);
        }

        if ($skipped) {
            $this->newLine();
            $this->warn('Skipped: ' . count($skipped));
            foreach ($skipped as $msg) {
                $this->warn(" - {$msg}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, SettingPropertyFeature|null>
     */
    private function resolveFeatures(bool $dryRun): array
    {
        $map = [];
        foreach (self::FEATURE_NAMES as $name) {
            $feature = SettingPropertyFeature::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
            if (!$feature && !$dryRun) {
                $feature = SettingPropertyFeature::create([
                    'name' => $name,
                    'hasValue' => true,
                ]);
            }
            $map[$name] = $feature;
        }

        return $map;
    }

    private function findProperty($properties, string $nickname): ?Property
    {
        $key = $this->norm($nickname);

        return $properties->first(fn (Property $p) => $this->norm((string) $p->nickname) === $key);
    }

    private function norm(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(Str::ascii($value)));
    }
}
