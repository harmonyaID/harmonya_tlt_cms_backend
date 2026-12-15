<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\Property;
use App\Models\Property\PropertyPricing;
use App\Models\Property\PropertyVariant;
use App\Models\SEO\ContentSeo;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Merges parent Properties that are the same place under two titles, e.g.
 * "White Horse Resort - Poolside Villa" into "White Horse Resort", or
 * "Tropica Tranquility Bungalow" into "Tropica Tranquility".
 *
 * The importer is left as it is (the client has already edited the properties),
 * so only the data is fixed here:
 *
 * - the property kept is the one with the shorter title; its own content
 *   (name, photos, descriptions, SEO ...) is not touched;
 * - the duplicate's variants, reviews, inquiries, contact forms, offers, blogs
 *   and related links move to the kept property;
 * - its Guesty ID, occupancy, currency and pricing only fill what the kept
 *   property is missing;
 * - the duplicate and its SEO are then soft deleted.
 *
 * Without --pair the command only lists candidates found by title (within one
 * source type): a title match is not proof, e.g. "Beach Tonic Dua" is a second
 * property, not a duplicate of "Beach Tonic". Merging needs the pairs given
 * explicitly with --pair=duplicateId:keepId.
 *
 *   php artisan properties:merge-duplicate-parents            (list candidates)
 *   php artisan properties:merge-duplicate-parents --pair=12:7 --pair=15:9
 */
class MergeDuplicateParentPropertiesCommand extends Command
{
    protected $signature = 'properties:merge-duplicate-parents
        {--pair=* : Merge duplicateId into keepId, e.g. --pair=12:7 (repeatable); without it only candidates are listed}
        {--dry-run : With --pair, only show what would be merged}
        {--force : Do not ask for confirmation}';

    protected $description = 'Merge parent properties that are the same place under two titles (e.g. "X - Villa" into "X").';

    /** Tables whose rows belong to a property and must follow it. */
    const MOVE_TABLES = ['property_reviews', 'property_inquiry_forms', 'property_contact_forms'];

    /** Link tables: a row is moved unless the kept property already has it. */
    const LINK_TABLES = [
        'offer_property' => 'offerId',
        'blog_property' => 'blogId',
    ];

    public function handle()
    {
        $listOnly = !$this->option('pair');
        $pairs = $listOnly ? $this->foundPairs() : $this->givenPairs();

        if ($pairs->isEmpty()) {
            $this->info($listOnly ? 'No candidate pairs found by title.' : 'Nothing to merge.');
            return self::SUCCESS;
        }

        $this->table(
            ['Duplicate (removed)', 'Kept', 'Variants moved', 'Guesty ID', 'Note'],
            $pairs->map(fn ($p) => [
                "#{$p['dup']->id} {$p['dup']->nickname}",
                "#{$p['keep']->id} {$p['keep']->nickname}",
                PropertyVariant::where('parentPropertyId', $p['dup']->id)->count(),
                $this->guestyNote($p['dup'], $p['keep']),
                $p['note'] ?? '',
            ])->all()
        );

        if ($listOnly) {
            $this->comment('Candidates only, nothing changed. Check each pair (a title match can be a different property), then merge with --pair=duplicateId:keepId, e.g. --pair='
                . $pairs[0]['dup']->id . ':' . $pairs[0]['keep']->id);
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->comment('Dry run: nothing changed.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Merge these ' . $pairs->count() . ' pair(s)?')) {
            return self::SUCCESS;
        }

        foreach ($pairs as $pair) {
            $this->merge($pair['dup'], $pair['keep']);
            $this->line("Merged #{$pair['dup']->id} into #{$pair['keep']->id}");
        }

        $this->info('Done. Merged ' . $pairs->count() . ' pair(s).');

        return self::SUCCESS;
    }

    /*
     |--------------------------------------------------------------------------
     | Pairs
     |-------------------------------------------------------------------------
     */

    private function givenPairs(): Collection
    {
        return collect($this->option('pair'))->map(function ($pair) {
            [$dupId, $keepId] = array_pad(array_map('intval', explode(':', $pair)), 2, 0);
            $dup = Property::find($dupId);
            $keep = Property::find($keepId);

            if (!$dup || !$keep || $dup->id === $keep->id) {
                $this->error("Skipped --pair={$pair}: both properties must exist and differ.");
                return null;
            }

            return ['dup' => $dup, 'keep' => $keep];
        })->filter()->values();
    }

    /**
     * A duplicate's title is the kept title followed by a space, " - " or
     * similar, in the same source type, e.g. "X - Villa" / "X Bungalow" => "X".
     */
    private function foundPairs(): Collection
    {
        $properties = Property::orderBy('id')->get();
        $pairs = collect();

        foreach ($properties as $dup) {
            $title = $this->normalise($dup->nickname);

            $keep = $properties
                ->filter(fn ($p) => $p->id !== $dup->id
                    && $p->sourceTypeId === $dup->sourceTypeId
                    && ($base = $this->normalise($p->nickname)) !== ''
                    && mb_strlen($base) < mb_strlen($title)
                    && preg_match('/^' . preg_quote($base, '/') . '\s*[-–—:|]?\s+\S/u', $title))
                ->sortByDesc(fn ($p) => mb_strlen($p->nickname))
                ->first();

            if (!$keep) {
                continue;
            }

            $note = $dup->guestyId && $keep->guestyId && $dup->guestyId !== $keep->guestyId
                ? 'Different Guesty IDs: likely two Multi-Unit listings'
                : null;

            $pairs->push(['dup' => $dup, 'keep' => $keep, 'note' => $note]);
        }

        // A property merged away cannot also be kept in another pair
        $dupIds = $pairs->pluck('dup.id');

        return $pairs->reject(fn ($p) => $dupIds->contains($p['keep']->id))->values();
    }

    private function normalise(?string $title): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $title)));
    }

    private function guestyNote(Property $dup, Property $keep): string
    {
        if (!$dup->guestyId) {
            return $keep->guestyId ? 'kept: ' . $keep->guestyId : '-';
        }

        if (!$keep->guestyId) {
            return 'moved: ' . $dup->guestyId;
        }

        return $dup->guestyId === $keep->guestyId ? 'same' : "kept: {$keep->guestyId} (dup had {$dup->guestyId})";
    }

    /*
     |--------------------------------------------------------------------------
     | Merge
     |-------------------------------------------------------------------------
     */

    private function merge(Property $dup, Property $keep): void
    {
        DB::transaction(function () use ($dup, $keep) {
            PropertyVariant::withTrashed()->where('parentPropertyId', $dup->id)
                ->update(['parentPropertyId' => $keep->id]);

            foreach (self::MOVE_TABLES as $table) {
                DB::table($table)->where('propertyId', $dup->id)->update(['propertyId' => $keep->id]);
            }

            foreach (self::LINK_TABLES as $table => $ownerColumn) {
                $this->moveLinks($table, $ownerColumn, 'propertyId', $dup->id, $keep->id);
            }

            $this->moveLinks('property_related', 'relatedPropertyId', 'propertyId', $dup->id, $keep->id);
            $this->moveLinks('property_related', 'propertyId', 'relatedPropertyId', $dup->id, $keep->id);
            DB::table('property_related')->where('propertyId', $keep->id)->where('relatedPropertyId', $keep->id)->delete();

            // Only fill what the kept property is missing
            $fill = array_filter([
                'occupancy' => $keep->occupancy ? null : $dup->occupancy,
                'currency' => $keep->currency ? null : $dup->currency,
            ], fn ($value) => $value !== null);

            if (!$keep->guestyId && $dup->guestyId) {
                $fill['guestyId'] = $dup->guestyId;
                Property::whereKey($dup->id)->update(['guestyId' => null]);
            }

            if ($fill) {
                $keep->update($fill);
            }

            if (!PropertyPricing::where('propertyId', $keep->id)->exists()) {
                PropertyPricing::where('propertyId', $dup->id)->update(['propertyId' => $keep->id]);
            }

            ContentSeo::where('contentableType', Property::class)->where('contentableId', $dup->id)->delete();

            $dup->delete();
        });
    }

    /**
     * Moves link rows from $fromId to $toId in $column, except rows the kept
     * property already has (unique per owner), which are dropped instead.
     */
    private function moveLinks(string $table, string $ownerColumn, string $column, int $fromId, int $toId): void
    {
        $existing = DB::table($table)->where($column, $toId)->pluck($ownerColumn);

        DB::table($table)->where($column, $fromId)->whereIn($ownerColumn, $existing)->delete();
        DB::table($table)->where($column, $fromId)->update([$column => $toId]);
    }
}
