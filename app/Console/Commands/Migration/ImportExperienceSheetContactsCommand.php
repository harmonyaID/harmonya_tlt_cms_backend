<?php

namespace App\Console\Commands\Migration;

use App\Models\Experience\Experience;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ImportExperienceSheetContactsCommand extends Command
{
    protected $signature = 'experience:import-sheet-contacts
        {--overwrite : Overwrite existing non-empty fields instead of only filling empty ones}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Fill empty address, instagram, website, and contactInfo.whatsapp on Experiences from database/migration-data/experience-sheet.json.';

    public function handle(): int
    {
        $path = database_path('migration-data/experience-sheet.json');
        if (!is_file($path)) {
            $this->error("Data file not found: {$path}");
            return self::FAILURE;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (!is_array($rows)) {
            $this->error('Invalid JSON in experience-sheet.json');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $overwrite = (bool) $this->option('overwrite');
        $experiences = Experience::with('type')->get();

        $updated = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?? '');
            $type = (string) ($row['type'] ?? '');
            $experience = $this->findExperience($experiences, $name, $type);

            if (!$experience) {
                $skipped[] = "{$type} | {$name}: not found in experiences";
                continue;
            }

            $dirty = [];
            $summary = [];

            foreach (['address', 'instagram', 'website'] as $field) {
                $value = trim((string) ($row[$field] ?? ''));
                if ($value === '') {
                    continue;
                }

                if ($field === 'website' && !preg_match('#^https?://#i', $value)) {
                    $value = 'https://' . ltrim($value, '/');
                }

                $value = Str::limit($value, 255, '');
                $current = trim((string) ($experience->{$field} ?? ''));

                if (!$overwrite && $current !== '') {
                    continue;
                }

                if ($current === $value) {
                    continue;
                }

                $dirty[$field] = $value;
                $summary[$field] = $value;
            }

            $wa = trim((string) ($row['whatsapp'] ?? ''));
            if ($wa !== '') {
                $contact = (array) ($experience->contactInfo ?? []);
                $currentWa = trim((string) ($contact['whatsapp'] ?? ''));

                if (($overwrite || $currentWa === '') && $currentWa !== $wa) {
                    $contact['whatsapp'] = $wa;
                    $dirty['contactInfo'] = $contact;
                    $summary['whatsapp'] = $wa;
                }
            }

            if (empty($dirty)) {
                $this->line(" - #{$experience->id} {$experience->name}: (no changes)");
                continue;
            }

            $updated++;
            $this->line(" - #{$experience->id} {$experience->name}: " . json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            if (!$dryRun) {
                $experience->update($dirty);
            }
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] Would update: ' : 'Updated: ') . $updated);

        if ($skipped) {
            $this->newLine();
            $this->warn('Skipped: ' . count($skipped));
            foreach ($skipped as $msg) {
                $this->warn(" - {$msg}");
            }
        }

        return self::SUCCESS;
    }

    private function findExperience(Collection $experiences, string $name, string $type): ?Experience
    {
        $key = $this->norm($name);
        if ($key === '') {
            return null;
        }

        $sameType = $experiences->filter(
            fn (Experience $e) => strcasecmp((string) $e->type?->name, $type) === 0
        );

        // 1. Exact normalized match (prefer same type, then any type)
        $exact = $sameType->first(fn (Experience $e) => $this->norm((string) $e->name) === $key)
            ?? $experiences->first(fn (Experience $e) => $this->norm((string) $e->name) === $key);
        if ($exact) {
            return $exact;
        }

        // 2. Prefix / substring match for expanded names (e.g. "La Bianca" <-> "LA BIANCA NUSA LEMBONGAN")
        foreach ([$sameType, $experiences] as $pool) {
            $match = $pool->first(function (Experience $e) use ($key) {
                $eKey = $this->norm((string) $e->name);
                return strlen($eKey) >= 5 && (str_contains($key, $eKey) || str_contains($eKey, $key));
            });
            if ($match) {
                return $match;
            }
        }

        return null;
    }

    private function norm(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(Str::ascii($value)));
    }
}
