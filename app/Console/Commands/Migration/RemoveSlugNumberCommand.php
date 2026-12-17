<?php

namespace App\Console\Commands\Migration;

use App\Models\Boat\Boat;
use App\Models\IslandGuide\IslandGuide;
use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Models\Redirection\Redirection;
use App\Models\SEO\ContentSeo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Removes the "-2" the importers added to a slug that was taken at the time:
 * /stay/villa-samudera-2 -> /stay/villa-samudera.
 *
 *   php artisan slugs:remove-number --dry-run
 *   php artisan slugs:remove-number --type=stay
 *
 * Only slugs whose clean version is free are changed, together with their
 * canonical URL and the Redirections that point to them. The others are left
 * alone and listed with the record that holds the clean slug. Safe to re-run.
 */
class RemoveSlugNumberCommand extends Command
{
    protected $signature = 'slugs:remove-number
        {--type= : Only stay, boat or island-guide (default: all three)}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Remove the "-2" from Stay, Boat and Island Guide slugs when the clean slug is free, and list the ones that are taken.';

    /** model => the types that may not share a slug with it (same as in SeoRule) */
    private const TYPES = [
        'stay' => [Property::class, [Property::class, PropertyVariant::class]],
        'boat' => [Boat::class, [Boat::class]],
        'island-guide' => [IslandGuide::class, [IslandGuide::class]],
    ];

    public function handle()
    {
        $only = $this->option('type');

        if ($only && !isset(self::TYPES[$only])) {
            $this->error("Unknown type \"{$only}\". Use: " . implode(', ', array_keys(self::TYPES)));
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $changed = 0;
        $taken = [];

        foreach ($only ? [$only => self::TYPES[$only]] : self::TYPES as $type => [$model, $group]) {
            foreach ($model::with('seo')->orderBy('id')->get() as $item) {
                $seo = $item->seo;
                $name = trim((string) ($item->nickname ?? $item->name));

                // a name that ends with 2 itself ("Villa 2") keeps its slug
                if (!$seo || !preg_match('/^(.+)-2$/', (string) $seo->slug, $match) || Str::endsWith(Str::slug($name), '-2')) {
                    continue;
                }

                [$old, $new] = $match;
                $holder = ContentSeo::whereIn('contentableType', $group)->where('slug', $new)->where('id', '!=', $seo->id)->first();

                if ($holder) {
                    $taken[] = [$type, "#{$item->id} {$name}", $old, $this->describe($holder)];
                    continue;
                }

                $redirections = Redirection::where('targetUrl', 'like', "%/{$old}")->get();

                if (!$dryRun) {
                    DB::transaction(function () use ($seo, $redirections, $old, $new) {
                        $seo->update(['slug' => $new, 'canonicalUrl' => $this->replaceEnd($seo->canonicalUrl, $old, $new)]);
                        $redirections->each(fn ($redirection) => $redirection->update(['targetUrl' => $this->replaceEnd($redirection->targetUrl, $old, $new)]));
                    });
                }

                $changed++;
                $this->line('  ' . ($dryRun ? '•' : '✓') . " {$type} #{$item->id} {$name}: {$old} -> {$new}" . ($redirections->count() ? " (+ {$redirections->count()} redirection)" : ''));
            }
        }

        if ($taken) {
            $this->newLine();
            $this->warn('Not changed, the clean slug is taken:');
            $this->table(['Type', 'Item', 'Slug now', 'Clean slug is used by'], $taken);
        }

        $this->info(($dryRun ? '[dry run] ' : '') . "Changed: {$changed}, taken: " . count($taken));

        return self::SUCCESS;
    }

    /** Replaces the slug at the end of a URL; any other URL stays as it is. */
    private function replaceEnd(?string $url, string $old, string $new): ?string
    {
        return $url === null ? null : preg_replace('~/' . preg_quote($old, '~') . '/?$~', "/{$new}", $url);
    }

    private function describe(ContentSeo $seo): string
    {
        $owner = $seo->contentableType::withTrashed()->find($seo->contentableId);
        $label = ($seo->contentableType === PropertyVariant::class ? 'unit' : Str::headline(class_basename($seo->contentableType))) . " #{$seo->contentableId}";

        return match (true) {
            !$owner => "{$label} (no longer exists)",
            $owner->trashed() => "{$label} {$owner->nickname}{$owner->name} (deleted)",
            default => "{$label} " . ($owner->nickname ?? $owner->name),
        };
    }
}
