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
 *
 * With --swap-units a Stay also gets a clean slug that is held by its own unit;
 * the unit then gets a slug from its full name (villa-katoni-4-bedroom-villa).
 */
class RemoveSlugNumberCommand extends Command
{
    protected $signature = 'slugs:remove-number
        {--type= : Only stay, boat or island-guide (default: all three)}
        {--swap-units : When a unit of the same Stay holds the clean slug, give the unit a longer slug and the Stay the clean one}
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

                $unitSlug = $holder && $this->option('swap-units') ? $this->unitSlug($holder, $item, $new) : null;

                if ($holder && !$unitSlug) {
                    $taken[] = [$type, "#{$item->id} {$name}", $old, $this->describe($holder)];
                    continue;
                }

                $redirections = Redirection::where('targetUrl', 'like', "%/{$old}")->get();

                if (!$dryRun) {
                    DB::transaction(function () use ($seo, $redirections, $old, $new, $holder, $unitSlug) {
                        // the unit first, so the slug is never used twice
                        $holder?->update(['slug' => $unitSlug, 'canonicalUrl' => $this->replaceEnd($holder->canonicalUrl, $new, $unitSlug)]);
                        $seo->update(['slug' => $new, 'canonicalUrl' => $this->replaceEnd($seo->canonicalUrl, $old, $new)]);
                        $redirections->each(fn ($redirection) => $redirection->update(['targetUrl' => $this->replaceEnd($redirection->targetUrl, $old, $new)]));
                    });
                }

                $changed++;
                $this->line('  ' . ($dryRun ? '•' : '✓') . " {$type} #{$item->id} {$name}: {$old} -> {$new}" . ($redirections->count() ? " (+ {$redirections->count()} redirection)" : ''));

                if ($holder) {
                    $this->line("      {$this->describe($holder)}: {$new} -> {$unitSlug}");
                }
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

    /** The new slug for the unit that holds the clean slug, null when it may not be swapped. */
    private function unitSlug(ContentSeo $holder, Property|Boat|IslandGuide $item, string $clean): ?string
    {
        $unit = $item instanceof Property && $holder->contentableType === PropertyVariant::class
            ? PropertyVariant::find($holder->contentableId)
            : null;

        // a unit without a Stay was never linked; a unit of another Stay is left alone
        if (!$unit || ($unit->parentPropertyId && (int) $unit->parentPropertyId !== (int) $item->id)) {
            return null;
        }

        $slug = Str::slug($unit->nickname);

        if (!Str::startsWith($slug, "{$clean}-")) {
            // "BEST VIEW 2 BR Charming Villa" -> villa-chama-2-bedroom-villa
            $slug = $clean . (preg_match('/(\d+)\s*(?:br|bed)/i', $unit->nickname, $match) ? "-{$match[1]}-bedroom-villa" : "-unit-{$unit->id}");
        }

        $used = ContentSeo::whereIn('contentableType', [Property::class, PropertyVariant::class])->where('slug', $slug)->exists();

        return $used ? "{$slug}-{$unit->id}" : $slug;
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
