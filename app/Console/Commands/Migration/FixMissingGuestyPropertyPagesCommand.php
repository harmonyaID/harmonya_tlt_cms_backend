<?php

namespace App\Console\Commands\Migration;

use App\Models\Acf\ContentAcf;
use App\Models\Property\Property;
use App\Models\Property\PropertyAddress;
use App\Models\Property\PropertyAvailability;
use App\Models\Property\PropertyDescription;
use App\Models\Property\PropertyGuestInfo;
use App\Models\Property\PropertyPhoto;
use App\Models\Property\PropertyPricing;
use App\Models\Property\PropertyRoom;
use App\Models\Property\PropertySourceType;
use App\Models\Property\PropertyVariant;
use App\Models\SEO\ContentSeo;
use App\Parser\Seo\SeoParser;
use App\Services\Constant\Property\PropertyStatus;
use App\Services\Constant\Property\PropertyUnitType;
use App\Services\Constant\Storage\PathConstant;
use App\Services\Guesty\GuestyClient;
use App\Services\Guesty\GuestyPropertyImporter;
use App\Services\Property\PropertyContentDocParser;
use App\Services\Property\PropertyContentImporter;
use App\Services\Property\PropertyPhotoSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Hotfix command to ensure the 4 missing Guesty property pages exist and are active:
 *   1. Sahana (Sahana Villa) — import 2 missing Guesty listings + create parent Property
 *   2. Jati Indah Villas — create parent Property, attach variant, apply .docx content
 *   3. Lembongan Hilltop Private Retreat Villa — create parent Property, attach variant, apply .docx content
 *   4. Tropica Tranquility — restore soft-deleted parent Property & relations, ensure 6 active variants attached, apply .docx content + resort map
 *
 * Safe to run repeatedly (idempotent). Always test with --dry-run first.
 */
class FixMissingGuestyPropertyPagesCommand extends Command
{
    protected $signature = 'properties:fix-missing-guesty-pages
        {--only= : Only run specific target(s), comma-separated: sahana, jati-indah, hilltop, tropica}
        {--dry-run : Show what would change without writing to database or downloading files}
        {--no-photos : Skip downloading photos from Guesty and copying photos to parent Property}
        {--sync-guesty : Re-fetch listing data from Guesty even if the variant already exists in DB}';

    protected $description = 'Fix the 4 missing Guesty property pages (Sahana, Jati Indah Villas, Lembongan Hilltop Private Retreat Villa, Tropica Tranquility).';

    /**
     * Target definitions for the 4 Guesty properties.
     *
     * @var array<string, array<string, mixed>>
     */
    private const TARGETS = [
        'sahana' => [
            'name' => 'Sahana Villa',
            'aliases' => ['Sahana Villa', 'Sahana Villas', 'Sahana'],
            'slug' => 'sahana-villa',
            'parentGuestyId' => null,
            'variantGuestyIds' => [
                '6b123b2ca75b520012c2acd4', // Sahana Villa - 1 BR
                '6b1238a19db88b00132298e2', // Sahana Villa - 2 BR
            ],
            'doc' => null,
        ],
        'jati-indah' => [
            'name' => 'Jati Indah Villas',
            'aliases' => ['Jati Indah Villas', 'Jati Indah Villa', 'Jati Indah'],
            'slug' => 'jati-indah-villas',
            'parentGuestyId' => null,
            'variantGuestyIds' => [
                '69eb202270b8830015fb7d07', // Jati Indah 3 BR
            ],
            'doc' => 'Jati Indah Villas.docx',
        ],
        'hilltop' => [
            'name' => 'Lembongan Hilltop Private Retreat Villa',
            'aliases' => ['Lembongan Hilltop Private Retreat Villa', 'Lembongan Hilltop Private Retreat Villas', 'Hilltop Retreat'],
            'slug' => 'lembongan-hilltop-private-retreat-villa',
            'parentGuestyId' => null,
            'variantGuestyIds' => [
                '69f174dc0dab990011dfbe6d', // Hilltop Retreat
            ],
            'doc' => 'Lembongan Hilltop Private Retreat Villa.docx',
        ],
        'tropica' => [
            'name' => 'Tropica Tranquility',
            'aliases' => ['Tropica Tranquility'],
            'slug' => 'tropica-tranquility',
            'parentGuestyId' => '6914396c74fbb10045c9bb72', // TT - Bungalow (MTL container)
            'variantGuestyIds' => [
                '6914361a3cabf40040cafecf', // TT - Apartment
                '6914321554922f00416b1cfc', // TT - 2BR Villa
                '6914396c74fbb10045c9bc2d', // TT - Bungalow (1)
                '6914396c74fbb10045c9bc35', // TT - Bungalow (2)
                '6914396c74fbb10045c9bc3d', // TT - Bungalow (3)
                '6914396c74fbb10045c9bc45', // TT - Bungalow (4)
            ],
            'doc' => 'Tropica Tranquility/Tropica Tranquility.docx',
        ],
    ];

    public function handle(
        GuestyClient $guestyClient,
        GuestyPropertyImporter $guestyImporter,
        PropertyPhotoSyncService $photoSync,
        PropertyContentDocParser $docParser
    ): int {
        $targets = $this->resolveTargets();

        if ($targets === null) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $withPhotos = !$this->option('no-photos');
        $syncGuesty = (bool) $this->option('sync-guesty');

        $guestyImporter->withPhotos = $withPhotos;
        $contentImporter = new PropertyContentImporter($dryRun, false);

        $this->info(($dryRun ? '[DRY RUN] ' : '') . 'Processing ' . count($targets) . ' Guesty property target(s)...');

        $failed = 0;

        foreach ($targets as $key => $target) {
            $this->newLine();
            $this->info("=== [{$key}] {$target['name']} ===");

            try {
                $this->processTarget(
                    $target,
                    $guestyClient,
                    $guestyImporter,
                    $photoSync,
                    $docParser,
                    $contentImporter,
                    $dryRun,
                    $withPhotos,
                    $syncGuesty
                );
            } catch (Throwable $e) {
                $failed++;
                $this->error("  ✗ Failed: " . $e->getMessage());
            }
        }

        $this->newLine();

        if ($failed > 0) {
            $this->error("Completed with {$failed} failure(s).");
            return self::FAILURE;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . 'Done. All selected targets processed successfully.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, array<string, mixed>>|null
     */
    private function resolveTargets(): ?array
    {
        $only = $this->option('only');

        if (!$only) {
            return self::TARGETS;
        }

        $keys = array_values(array_filter(array_map(
            fn ($v) => strtolower(trim($v)),
            explode(',', (string) $only)
        )));

        $invalid = array_diff($keys, array_keys(self::TARGETS));

        if ($invalid) {
            $this->error('Unknown --only target(s): ' . implode(', ', $invalid) . '. Allowed: ' . implode(', ', array_keys(self::TARGETS)));
            return null;
        }

        return array_intersect_key(self::TARGETS, array_flip($keys));
    }

    private function processTarget(
        array $target,
        GuestyClient $guestyClient,
        GuestyPropertyImporter $guestyImporter,
        PropertyPhotoSyncService $photoSync,
        PropertyContentDocParser $docParser,
        PropertyContentImporter $contentImporter,
        bool $dryRun,
        bool $withPhotos,
        bool $syncGuesty
    ): void {
        // 1. Ensure all target Guesty variants exist in property_variants
        $variants = $this->ensureVariants($target, $guestyClient, $guestyImporter, $dryRun, $syncGuesty);

        // 2. Find existing parent Property (including soft-deleted)
        $parent = $this->findParent($target, $variants);

        if ($parent && $parent->trashed()) {
            $this->line("  • Found soft-deleted parent Property #{$parent->id} \"{$parent->nickname}\" (deletedAt: {$parent->deletedAt})");
            $this->restoreParent($parent, $dryRun);
        } elseif ($parent) {
            $this->line("  • Found existing parent Property #{$parent->id} \"{$parent->nickname}\" (statusId: {$parent->statusId})");
            if ($parent->statusId !== PropertyStatus::ACTIVE_ID) {
                $this->line("    -> Set statusId to Active (" . PropertyStatus::ACTIVE_ID . ")");
                if (!$dryRun) {
                    $parent->update(['statusId' => PropertyStatus::ACTIVE_ID]);
                }
            }
        } else {
            $this->line("  • Parent Property \"{$target['name']}\" not found -> will create");
            $parent = $this->createParent($target, $variants->first(), $dryRun);
        }

        // 3. Attach variants to parent Property
        $this->attachVariants($parent, $variants, $dryRun);

        // 4. Sync missing parent data from variants (address, features, photos, pricing, availability, guestInfo, occupancy)
        if ($parent) {
            $this->syncParentFromVariants($parent, $variants, $photoSync, $dryRun, $withPhotos, empty($target['doc']));
        }

        // 5. Apply curated .docx content (and resort map image if in subfolder) when available
        if (!empty($target['doc'])) {
            $this->applyDocContent($parent, $target['doc'], $docParser, $contentImporter, $dryRun);
        }

        // 6. Ensure SEO slug & canonicalUrl exist
        if ($parent) {
            $this->ensureSeo($parent, $target, $variants->first(), $dryRun);
        }
    }

    /**
     * @return Collection<int, PropertyVariant>
     */
    private function ensureVariants(
        array $target,
        GuestyClient $guestyClient,
        GuestyPropertyImporter $guestyImporter,
        bool $dryRun,
        bool $syncGuesty
    ): Collection {
        $variants = collect();

        foreach ($target['variantGuestyIds'] as $guestyId) {
            $variant = PropertyVariant::withTrashed()->where('guestyId', $guestyId)->first();

            if ($variant && $variant->trashed()) {
                $this->line("  • Variant V#{$variant->id} ({$guestyId}) is soft-deleted -> will restore");
                if (!$dryRun) {
                    $variant->restore();
                }
            }

            if (!$variant || $syncGuesty) {
                $action = $variant ? "re-sync V#{$variant->id}" : 'import new variant';
                $this->line("  • Guesty {$guestyId}: will {$action} from Guesty Open API");

                if (!$dryRun) {
                    $listing = $guestyClient->getListing($guestyId);
                    $imported = $guestyImporter->import($listing);
                    $variant = $imported instanceof PropertyVariant
                        ? $imported
                        : PropertyVariant::where('guestyId', $guestyId)->first();

                    if ($variant) {
                        $this->line("    ✓ Imported V#{$variant->id} \"{$variant->nickname}\" (guestyNickname: {$variant->guestyNickname})");
                    }
                }
            } else {
                $this->line("  • Variant V#{$variant->id} \"{$variant->nickname}\" ({$guestyId}) already in DB (parentPropertyId: " . ($variant->parentPropertyId ?? 'NULL') . ")");
            }

            if ($variant) {
                $variants->push($variant);
            }
        }

        return $variants;
    }

    /**
     * Find parent Property by parentGuestyId, aliases, or already-attached variant.
     */
    private function findParent(array $target, Collection $variants): ?Property
    {
        if (!empty($target['parentGuestyId'])) {
            $byGuestyId = Property::withTrashed()
                ->where('guestyId', $target['parentGuestyId'])
                ->first();

            if ($byGuestyId) {
                return $byGuestyId;
            }
        }

        $attachedParentId = $variants
            ->pluck('parentPropertyId')
            ->filter()
            ->first();

        if ($attachedParentId) {
            $byVariant = Property::withTrashed()->find($attachedParentId);
            if ($byVariant) {
                return $byVariant;
            }
        }

        $aliases = array_map('mb_strtolower', $target['aliases'] ?? [$target['name']]);

        return Property::withTrashed()
            ->get()
            ->first(fn (Property $p) => in_array(mb_strtolower(trim((string) $p->nickname)), $aliases, true));
    }

    private function restoreParent(Property $parent, bool $dryRun): void
    {
        $restoredRelations = [];

        $softDeleteModels = [
            'addresses' => PropertyAddress::class,
            'guestInfo' => PropertyGuestInfo::class,
            'rooms' => PropertyRoom::class,
            'availability' => PropertyAvailability::class,
            'pricing' => PropertyPricing::class,
            'descriptions' => PropertyDescription::class,
        ];

        $seoTrashed = ContentSeo::onlyTrashed()
            ->where('contentableType', Property::class)
            ->where('contentableId', $parent->id)
            ->count();

        $acfTrashed = ContentAcf::onlyTrashed()
            ->where('contentableType', Property::class)
            ->where('contentableId', $parent->id)
            ->count();

        $dirPath = PathConstant::IMAGES_PROPERTY_PHOTO_STORAGE_PUBLIC_PATH();
        $trashedPhotos = PropertyPhoto::onlyTrashed()->where('propertyId', $parent->id)->get();
        $validPhotos = $trashedPhotos->filter(fn (PropertyPhoto $photo) => $photo->path && is_file($dirPath . $photo->path));

        if ($dryRun) {
            $this->line("    -> Would restore Property #{$parent->id} and set statusId=Active");
            foreach ($softDeleteModels as $label => $modelClass) {
                $count = $modelClass::onlyTrashed()->where('propertyId', $parent->id)->count();
                if ($count > 0) {
                    $restoredRelations[] = "{$label}:{$count}";
                }
            }
            if ($seoTrashed > 0) {
                $restoredRelations[] = "seo:{$seoTrashed}";
            }
            if ($acfTrashed > 0) {
                $restoredRelations[] = "acf:{$acfTrashed}";
            }
            $restoredRelations[] = "photos-on-disk:{$validPhotos->count()}/{$trashedPhotos->count()}";
            $this->line("    -> Soft-deleted relations: " . implode(', ', $restoredRelations));

            return;
        }

        DB::transaction(function () use ($parent, $softDeleteModels, $validPhotos, &$restoredRelations) {
            $parent->restore();

            if ($parent->statusId !== PropertyStatus::ACTIVE_ID) {
                $parent->update(['statusId' => PropertyStatus::ACTIVE_ID]);
            }

            foreach ($softDeleteModels as $label => $modelClass) {
                $count = $modelClass::onlyTrashed()->where('propertyId', $parent->id)->restore();
                if ($count > 0) {
                    $restoredRelations[] = "{$label}:{$count}";
                }
            }

            $seoCount = ContentSeo::onlyTrashed()
                ->where('contentableType', Property::class)
                ->where('contentableId', $parent->id)
                ->restore();

            if ($seoCount > 0) {
                $restoredRelations[] = "seo:{$seoCount}";
            }

            $acfCount = ContentAcf::onlyTrashed()
                ->where('contentableType', Property::class)
                ->where('contentableId', $parent->id)
                ->restore();

            if ($acfCount > 0) {
                $restoredRelations[] = "acf:{$acfCount}";
            }

            foreach ($validPhotos as $photo) {
                $photo->restore();
            }

            if ($validPhotos->count() > 0) {
                $restoredRelations[] = "photos:{$validPhotos->count()}";
            }
        });

        $this->line("    ✓ Restored Property #{$parent->id} (" . ($restoredRelations ? implode(', ', $restoredRelations) : 'no trashed relations') . ")");
    }

    private function createParent(array $target, ?PropertyVariant $firstVariant, bool $dryRun): ?Property
    {
        if ($dryRun) {
            $this->line("    -> Would create Property \"{$target['name']}\" (source: Guesty, status: Active, slug: {$target['slug']})");
            return null;
        }

        $sourceTypeId = $firstVariant?->sourceTypeId
            ?? PropertySourceType::firstOrCreate(['name' => 'Guesty'])->id;

        $parent = Property::create([
            'guestyId' => $target['parentGuestyId'] ?? null,
            'nickname' => $target['name'],
            'propertyTypeId' => $firstVariant?->propertyTypeId,
            'unitTypeId' => PropertyUnitType::MULTI_UNIT_ID,
            'listingTypeId' => $firstVariant?->listingTypeId,
            'roomType' => $firstVariant?->roomType,
            'occupancy' => $firstVariant?->occupancy,
            'propertySize' => $firstVariant?->propertySize,
            'statusId' => PropertyStatus::ACTIVE_ID,
            'cleaningStatusId' => $firstVariant?->cleaningStatusId,
            'sourceTypeId' => $sourceTypeId,
            'currency' => $firstVariant?->currency ?? 'AUD',
            'sourceCreatedAt' => $firstVariant?->sourceCreatedAt,
            'sourceUpdatedAt' => $firstVariant?->sourceUpdatedAt,
        ]);

        $this->line("    ✓ Created Property #{$parent->id} \"{$parent->nickname}\"");

        return $parent;
    }

    private function attachVariants(?Property $parent, Collection $variants, bool $dryRun): void
    {
        foreach ($variants as $variant) {
            if ($parent && (int) $variant->parentPropertyId === (int) $parent->id) {
                continue;
            }

            $parentLabel = $parent ? "#{$parent->id} \"{$parent->nickname}\"" : '(new parent)';
            $this->line("  • Attach V#{$variant->id} \"{$variant->nickname}\" -> Property {$parentLabel}");

            if (!$dryRun && $parent) {
                $variant->update(['parentPropertyId' => $parent->id]);
            }
        }
    }

    private function syncParentFromVariants(
        Property $parent,
        Collection $variants,
        PropertyPhotoSyncService $photoSync,
        bool $dryRun,
        bool $withPhotos,
        bool $copyContentFromVariants
    ): void {
        if ($variants->isEmpty()) {
            return;
        }

        $first = $variants->sortBy('id')->first();
        $maxOccupancy = $variants->pluck('occupancy')->filter()->max();

        if ($dryRun) {
            $todo = [];
            if (!$parent->occupancy && $maxOccupancy) {
                $todo[] = "occupancy={$maxOccupancy}";
            }
            if (!$parent->addresses()->exists() && $first->addresses()->exists()) {
                $todo[] = 'addresses';
            }
            if ($withPhotos && !$parent->photos()->exists() && $first->photos()->exists()) {
                $todo[] = 'photos(' . $first->photos()->count() . ')';
            }
            if (!$parent->pricing()->exists() && $first->pricing()->exists()) {
                $todo[] = 'pricing';
            }
            if (!$parent->availability()->exists() && $first->availability()->exists()) {
                $todo[] = 'availability';
            }
            if (!$parent->guestInfo()->exists() && $first->guestInfo()->exists()) {
                $todo[] = 'guestInfo';
            }
            if ($copyContentFromVariants) {
                if (!$parent->descriptions()->exists() && $first->descriptions()->exists()) {
                    $todo[] = 'descriptions';
                }
                if (!$parent->amenities()->exists()) {
                    $todo[] = 'amenities(from variants)';
                }
                if (!$parent->tags()->exists()) {
                    $todo[] = 'tags(from variants)';
                }
            }
            $todo[] = 'features(max)';

            $this->line('  • Would sync from variants: ' . implode(', ', $todo));

            return;
        }

        $updates = [];

        if (!$parent->occupancy && $maxOccupancy) {
            $updates['occupancy'] = $maxOccupancy;
        }
        if (!$parent->propertyTypeId && $first->propertyTypeId) {
            $updates['propertyTypeId'] = $first->propertyTypeId;
        }
        if (!$parent->listingTypeId && $first->listingTypeId) {
            $updates['listingTypeId'] = $first->listingTypeId;
        }
        if (!$parent->roomType && $first->roomType) {
            $updates['roomType'] = $first->roomType;
        }
        if (!$parent->currency && $first->currency) {
            $updates['currency'] = $first->currency;
        }

        if ($updates) {
            $parent->update($updates);
        }

        $synced = [];

        $addrCount = $photoSync->syncAddressesFromFirstVariant($parent);
        if ($addrCount > 0) {
            $synced[] = "addresses:{$addrCount}";
        }

        $featCount = $photoSync->syncFeaturesFromVariants($parent);
        if ($featCount > 0) {
            $synced[] = "features:{$featCount}";
        }

        if ($withPhotos) {
            $photoCount = $photoSync->syncFromFirstVariant($parent);
            if ($photoCount > 0) {
                $synced[] = "photos:{$photoCount}";
            } elseif (!$parent->photos()->exists() && $first->photos()->exists()) {
                $this->warn("  ! Property #{$parent->id} has 0 photos (variant photo files were not found on local disk)");
            }
        }

        if (!$parent->pricing()->exists() && ($vp = $first->pricing()->first())) {
            PropertyPricing::create([
                'propertyId' => $parent->id,
                'weekdayBasePrice' => $vp->weekdayBasePrice,
                'weekendBasePrice' => $vp->weekendBasePrice,
                'rateStrategy' => $vp->rateStrategy,
                'cleaningFee' => $vp->cleaningFee,
                'cleaningFeeTypeId' => $vp->cleaningFeeTypeId,
                'extraPersonFee' => $vp->extraPersonFee,
                'securityDepositFee' => $vp->securityDepositFee,
                'weeklyDiscount' => $vp->weeklyDiscount,
                'monthlyDiscount' => $vp->monthlyDiscount,
                'markupPercent' => $vp->markupPercent,
            ]);
            $synced[] = 'pricing:1';
        }

        if (!$parent->availability()->exists() && ($va = $first->availability()->first())) {
            PropertyAvailability::create([
                'propertyId' => $parent->id,
                'defaultAvailabilityId' => $va->defaultAvailabilityId,
                'bookingWindow' => $va->bookingWindow,
                'advanceNoticeValue' => $va->advanceNoticeValue,
                'advanceNoticeUnitId' => $va->advanceNoticeUnitId,
                'preparationTimeValue' => $va->preparationTimeValue,
                'checkInRestrictions' => $va->checkInRestrictions,
                'maxNightsPerYear' => $va->maxNightsPerYear,
                'minLengthOfStay' => $va->minLengthOfStay,
                'maxLengthOfStay' => $va->maxLengthOfStay,
            ]);
            $synced[] = 'availability:1';
        }

        if (!$parent->guestInfo()->exists() && ($vg = $first->guestInfo()->first())) {
            PropertyGuestInfo::create([
                'propertyId' => $parent->id,
                'hostName' => $vg->hostName,
                'wifiName' => $vg->wifiName,
                'wifiPassword' => $vg->wifiPassword,
                'houseManual' => $vg->houseManual,
                'trashInstructions' => $vg->trashInstructions,
                'parkingInstructions' => $vg->parkingInstructions,
                'cleaningInstructions' => $vg->cleaningInstructions,
                'interactionWithGuests' => $vg->interactionWithGuests,
            ]);
            $synced[] = 'guestInfo:1';
        }

        // Only copy Guesty description/amenities/tags when there is no curated .docx file (e.g. Sahana)
        if ($copyContentFromVariants) {
            if (!$parent->descriptions()->exists() && ($vd = $first->descriptions()->first())) {
                PropertyDescription::create([
                    'propertyId' => $parent->id,
                    'channel' => $vd->channel ?: 'primary',
                    'language' => $vd->language ?: 'en',
                    'title' => $parent->nickname,
                    'summary' => $vd->summary,
                    'theSpace' => $vd->theSpace,
                    'guestAccess' => $vd->guestAccess,
                    'theNeighborhood' => $vd->theNeighborhood,
                    'gettingAround' => $vd->gettingAround,
                    'otherThingsToNote' => $vd->otherThingsToNote,
                ]);
                $synced[] = 'descriptions:1';
            }

            if (!$parent->amenities()->exists()) {
                $amenityIds = DB::table('property_variant_amenity')
                    ->whereIn('propertyVariantId', $variants->pluck('id'))
                    ->pluck('amenityId')
                    ->unique()
                    ->values()
                    ->all();

                if ($amenityIds) {
                    $parent->amenities()->syncWithoutDetaching($amenityIds);
                    $synced[] = 'amenities:' . count($amenityIds);
                }
            }

            if (!$parent->tags()->exists()) {
                $tagIds = DB::table('property_variant_tag')
                    ->whereIn('propertyVariantId', $variants->pluck('id'))
                    ->pluck('tagId')
                    ->unique()
                    ->values()
                    ->all();

                if ($tagIds) {
                    $parent->tags()->syncWithoutDetaching($tagIds);
                    $synced[] = 'tags:' . count($tagIds);
                }
            }
        }

        if ($synced) {
            $this->line('  • Synced from variants: ' . implode(', ', $synced));
        }
    }

    private function applyDocContent(
        ?Property $parent,
        string $relativeDocPath,
        PropertyContentDocParser $docParser,
        PropertyContentImporter $contentImporter,
        bool $dryRun
    ): void {
        $root = rtrim(database_path('migration-data/property-content'), '/\\');
        $fullPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDocPath);

        if (!is_file($fullPath)) {
            $this->warn("  ! Content document not found: {$fullPath}");
            return;
        }

        $doc = $docParser->parse($fullPath);
        $images = $this->docImages($fullPath, $root);

        if (!$parent) {
            $this->line("  • Would apply content from {$relativeDocPath}" . ($images ? ' (+ ' . count($images) . ' image)' : ''));
            return;
        }

        $changes = $contentImporter->apply($parent, $doc, $images);

        if ($changes) {
            $summary = collect($changes)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | ');
            $this->line('  • ' . ($dryRun ? 'Would apply' : 'Applied') . " {$relativeDocPath} => {$summary}");
        }
    }

    private function docImages(string $file, string $root): array
    {
        $dir = dirname($file);

        if (realpath($dir) === realpath($root)) {
            return [];
        }

        return array_values(array_filter(
            glob($dir . DIRECTORY_SEPARATOR . '*') ?: [],
            fn ($image) => (bool) preg_match('/\.(jpe?g|png|webp)$/i', $image)
        ));
    }

    private function ensureSeo(Property $parent, array $target, ?PropertyVariant $firstVariant, bool $dryRun): void
    {
        $seo = $parent->seo()->first();
        $path = (string) config('services.sitemap.property_path', '/stay');

        if (!$seo) {
            $slug = $this->uniqueSlug($target['slug'] ?: Str::slug($parent->nickname) ?: 'property-' . $parent->id);
            $canonical = SeoParser::canonicalUrl($slug, $path);
            $desc = $firstVariant?->seo()->first()?->description;

            $this->line("  • SEO: " . ($dryRun ? 'would create' : 'create') . " slug={$slug}" . ($canonical ? " canonical={$canonical}" : ''));

            if (!$dryRun) {
                $parent->seo()->create([
                    'title' => $parent->nickname,
                    'slug' => $slug,
                    'description' => $desc,
                    'canonicalUrl' => $canonical,
                    'robotIndex' => true,
                    'robotFollow' => true,
                ]);
            }

            return;
        }

        $updates = [];

        if (blank($seo->slug)) {
            $updates['slug'] = $this->uniqueSlug($target['slug'] ?: Str::slug($parent->nickname) ?: 'property-' . $parent->id);
        }

        $slug = $updates['slug'] ?? $seo->slug;

        if (blank($seo->canonicalUrl) && ($canonical = SeoParser::canonicalUrl($slug, $path))) {
            $updates['canonicalUrl'] = $canonical;
        }

        if (blank($seo->description) && ($desc = $firstVariant?->seo()->first()?->description)) {
            $updates['description'] = $desc;
        }

        if ($updates) {
            $this->line('  • SEO: ' . ($dryRun ? 'would update ' : 'updated ') . implode(', ', array_keys($updates)));
            if (!$dryRun) {
                $seo->update($updates);
            }
        }
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $i = 2;

        while (ContentSeo::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
