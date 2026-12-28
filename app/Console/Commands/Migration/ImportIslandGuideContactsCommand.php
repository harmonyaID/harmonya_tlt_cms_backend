<?php

namespace App\Console\Commands\Migration;

use App\Models\IslandGuide\IslandGuide;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportIslandGuideContactsCommand extends Command
{
    protected $signature = 'island-guides:import-contacts
        {--only-empty : Only fill fields that are still empty on the IslandGuide}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Fill instagram, whatsapp, and website on IslandGuides from database/migration-data/island-guide-contacts.json.';

    public function handle(): int
    {
        $path = database_path('migration-data/island-guide-contacts.json');
        if (!is_file($path)) {
            $this->error("Data file not found: {$path}");
            return self::FAILURE;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (!is_array($rows)) {
            $this->error('Invalid JSON in island-guide-contacts.json');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $onlyEmpty = (bool) $this->option('only-empty');
        $guides = IslandGuide::with('type')->get();

        $updated = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $guide = $this->findGuide($guides, (string) ($row['name'] ?? ''), (string) ($row['type'] ?? ''));

            if (!$guide) {
                $skipped[] = "{$row['type']} | {$row['name']}: not found in island_guides";
                continue;
            }

            $dirty = [];
            foreach (['instagram', 'whatsapp', 'website'] as $field) {
                $value = trim((string) ($row[$field] ?? ''));
                if ($value === '') {
                    continue;
                }

                if ($onlyEmpty && filled($guide->{$field})) {
                    continue;
                }

                if ((string) $guide->{$field} === $value) {
                    continue;
                }

                $dirty[$field] = Str::limit($value, 255, '');
            }

            if (!$dirty) {
                $this->line(" - #{$guide->id} {$guide->name}: (no changes)");
                continue;
            }

            $updated++;
            $this->line(" - #{$guide->id} {$guide->name}: " . json_encode($dirty, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            if (!$dryRun) {
                $guide->update($dirty);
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

    private function findGuide($guides, string $name, string $type): ?IslandGuide
    {
        $key = $this->norm($name);
        $sameType = $guides->filter(fn (IslandGuide $g) => strcasecmp((string) $g->type?->name, $type) === 0);

        return $sameType->first(fn (IslandGuide $g) => $this->norm($g->name) === $key)
            ?? $guides->first(fn (IslandGuide $g) => $this->norm($g->name) === $key);
    }

    private function norm(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(Str::ascii($value)));
    }
}
