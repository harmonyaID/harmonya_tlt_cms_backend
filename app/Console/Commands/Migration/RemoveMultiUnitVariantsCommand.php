<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\Property;
use App\Models\Property\PropertyInquiryForm;
use App\Models\Property\PropertyVariant;
use App\Models\Property\PropertyVariantReview;
use App\Services\Constant\Property\PropertyUnitType;
use Illuminate\Console\Command;

/**
 * Guesty Multi-Unit listings (MTL) used to be imported as a variant as well as
 * the parent Property, so a multi-unit showed up twice (e.g. 6 "Gecko Bungalow"
 * variants: the MTL + its 5 sub-units). The importer now keeps an MTL only as
 * the parent Property; this command (soft) deletes the old MTL variants.
 *
 * An MTL variant is a variant whose guestyId is also a parent Property's guestyId.
 * Run "Sync All" first: it moves the MTL pricing to the parent Property and
 * creates the parent when it is missing.
 */
class RemoveMultiUnitVariantsCommand extends Command
{
    protected $signature = 'properties:remove-multi-unit-variants
        {--dry-run : Only list the variants, delete nothing}';

    protected $description = 'Soft delete the variants that duplicate a Guesty Multi-Unit (MTL) parent Property.';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');

        $parents = Property::whereNotNull('guestyId')->where('guestyId', '!=', '')
            ->pluck('id', 'guestyId');

        $variants = PropertyVariant::whereIn('guestyId', $parents->keys())->orderBy('id')->get();

        $removed = 0;

        foreach ($variants as $variant) {
            $parentId = $parents[$variant->guestyId];
            $label = "#{$variant->id} {$variant->nickname} (guestyId {$variant->guestyId}) -> parent Property #{$parentId}";

            $reviews = PropertyVariantReview::where('propertyVariantId', $variant->id)->count();
            $inquiries = PropertyInquiryForm::where('propertyVariantId', $variant->id)->count();

            if ($reviews || $inquiries) {
                $this->warn("  ! {$label}: still has {$reviews} review(s), {$inquiries} inquiry form(s) (kept, only the variant is soft deleted)");
            }

            if (!$dryRun) {
                $variant->delete();
            }

            $removed++;
            $this->line("  ✓ {$label}");
        }

        // Multi Unit variants without a parent Property: not synced yet
        $notSynced = PropertyVariant::where('unitTypeId', PropertyUnitType::MULTI_UNIT_ID)
            ->whereNotNull('guestyId')
            ->whereNotIn('guestyId', $parents->keys())
            ->count();

        if ($notSynced) {
            $this->warn("  {$notSynced} variant(s) are still 'Multi Unit' without a parent Property with the same guestyId. Run Sync All, then run this command again.");
        }

        $this->newLine();
        $this->info(($dryRun ? 'Dry run. Would remove: ' : 'Done. Removed: ') . $removed);

        return self::SUCCESS;
    }
}
