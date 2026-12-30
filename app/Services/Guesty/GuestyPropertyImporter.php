<?php

namespace App\Services\Guesty;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Models\Property\PropertyVariantAddress;
use App\Models\Property\PropertyVariantAvailability;
use App\Models\Property\PropertyBedType;
use App\Models\Property\PropertyVariantDescription;
use App\Models\Property\PropertyVariantGuestInfo;
use App\Models\Property\PropertyVariantPhoto;
use App\Models\Property\PropertyVariantPricing;
use App\Models\Property\PropertyVariantRoom;
use App\Models\Property\PropertyRoomType;
use App\Models\Property\PropertyTag;
use App\Models\Property\PropertySourceType;
use App\Models\Property\PropertyType;
use App\Models\Property\PropertyPricing;
use App\Models\SEO\ContentSeo;
use App\Models\Setting\SettingAmenity;
use App\Models\Setting\SettingPropertyFeature;
use App\Services\Constant\Property\PropertyAddressType;
use App\Services\Constant\Property\PropertyAdvanceNoticeUnit;
use App\Services\Constant\Property\PropertyAvailabilityType;
use App\Services\Constant\Property\PropertyStatus;
use App\Services\Constant\Property\PropertyUnitType;
use App\Services\Constant\Storage\PathConstant;
use App\Services\Property\PropertyAreaResolver;
use App\Services\Property\PropertyPhotoSyncService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestyPropertyImporter
{
    public bool $withPhotos = false;

    /**
     * Parents already looked up / created during this run.
     *
     * @var array<string, Property|null>
     */
    private array $parentCache = [];

    public function __construct(
        protected GuestyClient $client,
        protected GuestyListingMapper $mapper
    ) {}

    /**
     * Import Guesty listing.
     *
     * A Multi-Unit listing (MTL) becomes the parent Property, not a variant:
     * its sub-units (MTL_CHILD) are the variants.
     */
    public function import(array $listing): PropertyVariant|Property
    {
        if (($listing['type'] ?? null) === 'MTL') {
            return $this->importMultiUnitParent($listing);
        }

        // Every Guesty API call runs before the database transaction, so a slow
        // or failing request never keeps the transaction (and its locks) open.
        $spaces = $this->fetchSpaces($listing);
        $guestyParent = $this->fetchGuestyParent($listing);

        try {
            $property = $this->importInTransaction($listing, $spaces, $guestyParent);
        } catch (\Throwable $e) {
            // A parent created in the rolled back transaction no longer exists.
            $this->parentCache = [];

            throw $e;
        }

        // Photo downloads also run outside the transaction.
        if ($this->withPhotos) {
            $this->syncPhotos($property, $listing);
            $this->syncParentPhotos($property);
        }

        return $property;
    }

    private function importInTransaction(
        array $listing,
        array $spaces,
        ?array $guestyParent
    ): PropertyVariant {
        return DB::transaction(function () use ($listing, $spaces, $guestyParent) {

            $property = PropertyVariant::updateOrCreate(
                ['guestyId' => $listing['_id']],
                [
                    'nickname' => $listing['title']
                        ?? $listing['nickname']
                        ?? 'Untitled',

                    // Guesty's internal name, e.g. "Gecko - Bungalow (1)" (read only)
                    'guestyNickname' => $listing['nickname'] ?? null,

                    'propertyTypeId' => $this->resolvePropertyTypeId(
                        $listing['propertyType'] ?? null
                    ),

                    'unitTypeId' => $this->mapper->mapUnitType(
                        $listing['type'] ?? 'SINGLE'
                    ),

                    'listingTypeId' => $this->mapper->mapListingType(
                        $listing['roomType'] ?? null
                    ),

                    'roomType' => $listing['roomType'] ?? null,

                    'occupancy' => $listing['accommodates'] ?? null,

                    'propertySize' => $listing['areaSquareFeet'] ?? null,

                    'statusId' => (($listing['active'] ?? true) && ($listing['isListed'] ?? false))
                        ? PropertyStatus::ACTIVE_ID
                        : PropertyStatus::INACTIVE_ID,

                    'cleaningStatusId' => $this->mapper->mapCleaningStatus(
                        $listing['cleaningStatus']['value'] ?? null
                    ),

                    'sourceTypeId' => PropertySourceType::firstOrCreate([
                        'name' => 'Guesty'
                    ])->id,

                    'currency' => $listing['prices']['currency'] ?? 'USD',

                    'guestyImportedAt' => now(),

                    'sourceCreatedAt' => !empty($listing['createdAt'])
                        ? Carbon::parse($listing['createdAt'])
                        : null,

                    'sourceUpdatedAt' => !empty($listing['updatedAt'])
                        ? Carbon::parse($listing['updatedAt'])
                        : null,
                ]
            );

            $this->syncParent($property, $listing, $guestyParent);

            $this->syncAddress($property, $listing);

            $this->syncGuestInfo($property, $listing);

            $this->syncAvailability($property, $listing);

            $this->syncPricing($property, $listing);

            $this->syncDescriptions($property, $listing);

            $this->syncRooms($property, $listing);

            $this->syncAmenities($property, $listing);

            $this->syncTags($property, $listing);

            // Property Features: Bedroom, Bed, Bathroom
            $this->syncFeatures($property, $listing, $spaces);

            $this->syncParentFromVariants($property);

            $this->syncSeo($property, $listing);

            return $property;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Spaces API
    |--------------------------------------------------------------------------
    */

    /**
     * Retrieve spaces from Guesty.
     *
     * Endpoint:
     * GET /v1/properties/spaces/unit-type/{unitTypeId}
     */
    private function fetchSpaces(array $listing): array
    {
        $unitTypeId = $listing['bedArrangements']['unitType']
            ?? $listing['unitTypeId']
            ?? $listing['_id']
            ?? null;

        if (!$unitTypeId) {
            return [];
        }

        try {
            $response = $this->client->get(
                '/properties/spaces/unit-type/' . $unitTypeId
            );

            return $response['spaces'] ?? [];

        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Property Features
    |--------------------------------------------------------------------------
    */

    /**
     * Sync property features from Guesty.
     *
     * Features:
     * - Bedroom
     * - Bed
     * - Bathroom
     *
     * Spaces API is the primary source.
     * Listing API is used as fallback.
     */
    private function syncFeatures(
        PropertyVariant $property,
        array $listing,
        array $spaces = []
    ): void {
        $values = $this->mapper->featureValues($listing, $spaces);

        $syncData = [];

        foreach ($values as $name => $value) {
            if ($value === null) {
                continue;
            }

            $feature = SettingPropertyFeature::firstOrCreate(
                ['name' => $name],
                ['hasValue' => true]
            );

            $syncData[$feature->id] = [
                'value' => $value,
            ];
        }

        if (!empty($syncData)) {
            $property->features()->syncWithoutDetaching($syncData);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SEO
    |--------------------------------------------------------------------------
    */

    private function syncSeo(
        PropertyVariant $property,
        array $listing
    ): void {
        $description = $listing['publicDescription'] ?? [];

        $title = $listing['title']
            ?? $listing['nickname']
            ?? 'Untitled';

        $data = [
            'title' => $title,
            'description' => $description['summary'] ?? null,
        ];

        // Existing SEO: keep its slug (URLs stay the same when the Guesty nickname changes)
        // and the fields an admin may have filled in (keywords, canonical URL, schema, ...).
        if ($seo = $property->seo()->first()) {
            $seo->update($data);

            return;
        }

        $base = Str::slug($listing['nickname'] ?? $title)
            ?: 'property-variant-' . $property->id;

        $property->seo()->create($data + [
            'info' => null,
            'slug' => $this->uniqueSlug($base),
            'metaKeyword' => null,
            'canonicalUrl' => null,
            'robotIndex' => true,
            'robotFollow' => true,
            'schemaMarkup' => null,
        ]);
    }

    /**
     * $base, or $base-2, $base-3, ... when the slug is already used by any content.
     */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $i = 2;

        while (ContentSeo::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Address
    |--------------------------------------------------------------------------
    */

    private function syncAddress(
        PropertyVariant $property,
        array $listing
    ): void {
        $address = $listing['address'] ?? null;

        if (!$address) {
            return;
        }

        PropertyVariantAddress::updateOrCreate(
            [
                'propertyVariantId' => $property->id,
                'typeId' => PropertyAddressType::FULL_ID,
            ],
            [
                'address' => $address['full'] ?? null,
                // e.g. "Jungut Batu, Nusa Lembongan, ..." -> the area "Jungutbatu"
                'areaId' => $this->areaId($address),
                'buildingName' => $address['apt'] ?? null,
                'latitude' => $address['lat'] ?? null,
                'longitude' => $address['lng'] ?? null,
                'zipCode' => $address['zipcode'] ?? null,
            ]
        );
    }

    private function areaId(array $address): ?int
    {
        return app(PropertyAreaResolver::class)->resolveId(
            $address['street'] ?? null,
            $address['neighborhood'] ?? null,
            $address['full'] ?? null
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Guest Information
    |--------------------------------------------------------------------------
    */

    private function syncGuestInfo(
        PropertyVariant $property,
        array $listing
    ): void {
        $description = $listing['publicDescription'] ?? [];

        PropertyVariantGuestInfo::updateOrCreate(
            ['propertyVariantId' => $property->id],
            [
                'hostName' => $listing['hostName'] ?? null,
                'wifiName' => $listing['wifiName'] ?? null,
                'wifiPassword' => $listing['wifiPassword'] ?? null,
                'houseManual' => $listing['houseManual'] ?? null,
                'trashInstructions' => $listing['trashCollectedOn'] ?? null,
                'parkingInstructions' => $listing['parkingInstructions'] ?? null,
                'cleaningInstructions' => null,
                'interactionWithGuests' => $description['interactionWithGuests'] ?? null,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Availability
    |--------------------------------------------------------------------------
    */

    private function syncAvailability(
        PropertyVariant $property,
        array $listing
    ): void {
        $terms = $listing['terms'] ?? [];
        $calendarRules = $listing['calendarRules'] ?? [];

        $advanceNotice = $calendarRules['advanceNotice']['defaultSettings']['hours']
            ?? null;

        PropertyVariantAvailability::updateOrCreate(
            ['propertyVariantId' => $property->id],
            [
                'defaultAvailabilityId' =>
                    ($calendarRules['defaultAvailability'] ?? null) === 'AVAILABLE'
                        ? PropertyAvailabilityType::ALWAYS_ID
                        : PropertyAvailabilityType::CUSTOM_ID,

                'advanceNoticeValue' => $advanceNotice,

                'advanceNoticeUnitId' => $advanceNotice !== null
                    ? PropertyAdvanceNoticeUnit::HOUR_ID
                    : null,

                'minLengthOfStay' => $terms['minNights'] ?? null,
                'maxLengthOfStay' => $terms['maxNights'] ?? null,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing
    |--------------------------------------------------------------------------
    */

    private function syncPricing(
        PropertyVariant $property,
        array $listing
    ): void {
        PropertyVariantPricing::updateOrCreate(
            ['propertyVariantId' => $property->id],
            $this->mapper->pricingAttributes($listing)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Multi-Unit parent (MTL)
    |--------------------------------------------------------------------------
    */

    /**
     * Guesty MULTI-UNIT listing => parent Property (found by guestyId, adopted by
     * name, or created). Fills what the website shows for it: guest capacity,
     * currency and pricing. Name, status, SEO and content stay as the admin set them.
     */
    private function importMultiUnitParent(array $listing): Property
    {
        $name = trim((string) ($listing['title'] ?? $listing['nickname'] ?? ''));

        return DB::transaction(function () use ($listing, $name) {
            $parent = $this->findOrCreateGuestyParent($listing['_id'], $name, $listing);

            if (!$parent) {
                throw new \RuntimeException('Multi-Unit listing ' . ($listing['_id'] ?? '?') . ' has no title.');
            }

            $parent->update([
                'unitTypeId' => PropertyUnitType::MULTI_UNIT_ID,
                'occupancy' => $listing['accommodates'] ?? $parent->occupancy,
                'currency' => $listing['prices']['currency'] ?? $parent->currency,
                'statusId' => (($listing['active'] ?? true) && ($listing['isListed'] ?? false))
                    ? PropertyStatus::ACTIVE_ID
                    : PropertyStatus::INACTIVE_ID,
            ]);

            PropertyPricing::updateOrCreate(
                ['propertyId' => $parent->id],
                $this->mapper->pricingAttributes($listing)
            );

            $this->parentCache['g:' . $listing['_id']] = $parent;

            return $parent;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Descriptions
    |--------------------------------------------------------------------------
    */

    private function syncDescriptions(
        PropertyVariant $property,
        array $listing
    ): void {
        $description = $listing['publicDescription'] ?? [];

        PropertyVariantDescription::updateOrCreate(
            [
                'propertyVariantId' => $property->id,
                'channel' => 'primary',
                'language' => 'en',
            ],
            [
                'title' => $listing['title'] ?? null,
                'summary' => $this->toHtml($description['summary'] ?? null),
                'theSpace' => $this->toHtml($description['space'] ?? null),
                'guestAccess' => $this->toHtml($description['access'] ?? null),
                'theNeighborhood' => $this->toHtml($description['neighborhood'] ?? null),
                'gettingAround' => $this->toHtml($description['transit'] ?? null),
                'otherThingsToNote' => $this->toHtml($description['notes'] ?? null),
            ]
        );
    }

    /**
     * Convert Guesty plain-text newlines into HTML paragraphs/breaks for the CMS editor & website.
     */
    private function toHtml(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        if (preg_match('/<(p|br|div|ul|ol|li|h[1-6])\b/i', $text)) {
            return $text;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [];

        $html = array_map(function (string $paragraph): string {
            $escaped = htmlspecialchars(trim($paragraph), ENT_QUOTES, 'UTF-8');
            return '<p>' . str_replace("\n", '<br>', $escaped) . '</p>';
        }, array_filter($paragraphs, static fn (string $p) => trim($p) !== ''));

        return $html ? implode('', $html) : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Rooms
    |--------------------------------------------------------------------------
    */

    private function syncRooms(
        PropertyVariant $property,
        array $listing
    ): void {
        $listingRooms = $listing['listingRooms'] ?? [];

        if (empty($listingRooms)) {
            return;
        }

        $bedroomType = PropertyRoomType::firstOrCreate([
            'name' => 'Bedroom'
        ]);

        $property->rooms()->delete();

        foreach ($listingRooms as $room) {
            $beds = $room['beds'] ?? [];

            if (empty($beds)) {
                continue;
            }

            foreach ($beds as $bed) {
                $bedType = PropertyBedType::firstOrCreate([
                    'name' => $this->mapper->mapBedTypeName($bed['type'] ?? null)
                ]);

                PropertyVariantRoom::create([
                    'propertyVariantId' => $property->id,
                    'roomTypeId' => $bedroomType->id,
                    'label' => 'Bedroom ' . (($room['roomNumber'] ?? 0) + 1),
                    'bedTypeId' => $bedType->id,
                    'bedCount' => $bed['quantity'] ?? 1,
                    'order' => $room['roomNumber'] ?? 0,
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Amenities
    |--------------------------------------------------------------------------
    */

    private function syncAmenities(
        PropertyVariant $property,
        array $listing
    ): void {
        $names = $listing['amenities'] ?? [];

        if (empty($names)) {
            return;
        }

        $ids = collect($names)
            ->unique()
            ->map(function ($name) {
                return SettingAmenity::firstOrCreate([
                    'name' => $name
                ])->id;
            });

        $property->amenities()->sync($ids);
    }

    /*
    |--------------------------------------------------------------------------
    | Tags
    |--------------------------------------------------------------------------
    */

    private function syncTags(
        PropertyVariant $property,
        array $listing
    ): void {
        $names = $listing['tags'] ?? [];

        if (empty($names)) {
            return;
        }

        $ids = collect($names)
            ->unique()
            ->map(function ($name) {
                return PropertyTag::firstOrCreate([
                    'name' => $name
                ])->id;
            });

        $property->tags()->sync($ids);
    }

    /*
    |--------------------------------------------------------------------------
    | Photos
    |--------------------------------------------------------------------------
    */

    private function syncPhotos(
        PropertyVariant $property,
        array $listing
    ): void {
        if ($property->photos()->exists()) {
            return;
        }

        $pictures = $listing['pictures'] ?? [];

        if (empty($pictures)) {
            return;
        }

        $dirPath = PathConstant::IMAGES_PROPERTY_PHOTO_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $rows = [];

        foreach ($pictures as $index => $picture) {
            $url = $picture['original'] ?? null;

            if (!$url) {
                continue;
            }

            $bytes = $this->client->downloadImage($url);

            if (!$bytes) {
                continue;
            }

            $extension = pathinfo(
                (string) parse_url($url, PHP_URL_PATH),
                PATHINFO_EXTENSION
            ) ?: 'jpg';

            $filename = $property->guestyId . '-' . $index . '.' . $extension;

            file_put_contents($dirPath . $filename, $bytes);

            $rows[] = [
                'propertyVariantId' => $property->id,
                'path' => $filename,
                'caption' => $picture['caption'] ?? null,
                'order' => $index,
            ];
        }

        // Rows are saved only once every download is done: when a download fails
        // half way, no photo row exists and the next import tries again.
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                PropertyVariantPhoto::create($row);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Address & Photos
    |--------------------------------------------------------------------------
    */

    /**
     * Copy the first variant's address to the parent and raise the parent's
     * Bedroom / Bed / Bathroom to the highest value of its variants.
     */
    private function syncParentFromVariants(PropertyVariant $variant): void
    {
        if ($parent = $this->parentOf($variant)) {
            $sync = app(PropertyPhotoSyncService::class);

            $sync->syncAddressesFromFirstVariant($parent);
            $sync->syncFeaturesFromVariants($parent);

            if ($parent->variants()->exists()) {
                $hasActiveVariant = $parent->variants()
                    ->where('statusId', PropertyStatus::ACTIVE_ID)
                    ->exists();

                $parent->update([
                    'statusId' => $hasActiveVariant
                        ? PropertyStatus::ACTIVE_ID
                        : PropertyStatus::INACTIVE_ID,
                ]);
            }
        }
    }

    private function syncParentPhotos(PropertyVariant $variant): void
    {
        if ($parent = $this->parentOf($variant)) {
            app(PropertyPhotoSyncService::class)->syncFromFirstVariant($parent);
        }
    }

    private function parentOf(PropertyVariant $variant): ?Property
    {
        return $variant->parentPropertyId
            ? Property::find($variant->parentPropertyId)
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Property Type
    |--------------------------------------------------------------------------
    */

    private function resolvePropertyTypeId(?string $name): ?int
    {
        if (!$name) {
            return null;
        }

        return PropertyType::firstOrCreate([
            'name' => $name
        ])->id;
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Property
    |--------------------------------------------------------------------------
    |
    | A listing's parent Property comes from:
    |
    | 1. Guesty Multi-Unit: MTL_CHILD listing points to its MTL listing in mtl.p.
    | 2. The title: "White Horse Resort - Poolside Lodge"
    |    belongs to "White Horse Resort".
    |
    | An existing parent selected by admin is never overwritten.
    |
    */

    private function syncParent(
        PropertyVariant $variant,
        array $listing,
        ?array $guestyParent
    ): void {
        if ($variant->parentPropertyId) {
            return;
        }

        $parent = $this->parentFromGuesty($guestyParent, $listing)
            ?? $this->parentFromTitle($listing);

        if ($parent) {
            $variant->update([
                'parentPropertyId' => $parent->id
            ]);
        }
    }

    /**
     * Guesty data of a Multi-Unit child's parent, fetched before the transaction.
     * Returns ['guestyId' => ..., 'name' => ...], or null when there is no
     * Guesty parent to look for. 'name' is only fetched when the parent is not
     * in the database yet.
     */
    private function fetchGuestyParent(array $listing): ?array
    {
        if (($listing['type'] ?? null) !== 'MTL_CHILD') {
            return null;
        }

        // The parent of an existing variant is never changed: no API call needed.
        if (!empty($listing['_id']) && PropertyVariant::where('guestyId', $listing['_id'])
            ->whereNotNull('parentPropertyId')
            ->exists()) {
            return null;
        }

        $parentGuestyId = $listing['mtl']['p'] ?? null;

        // The listings list does not always include mtl.
        if (!$parentGuestyId && !empty($listing['_id'])) {
            try {
                $response = $this->client->get(
                    '/listings/' . $listing['_id'],
                    ['fields' => '_id mtl']
                );

                $parentGuestyId = $response['mtl']['p'] ?? null;

            } catch (\Throwable) {
                $parentGuestyId = null;
            }
        }

        if (!$parentGuestyId) {
            return null;
        }

        $parent = ['guestyId' => $parentGuestyId, 'name' => null];

        if (isset($this->parentCache['g:' . $parentGuestyId])
            || Property::where('guestyId', $parentGuestyId)->exists()) {
            return $parent;
        }

        try {
            $data = $this->client->get(
                '/listings/' . $parentGuestyId,
                ['fields' => '_id title nickname type']
            );

            $parent['name'] = trim((string) (
                $data['title'] ?? $data['nickname'] ?? ''
            ));

        } catch (\Throwable) {
            // No name: an existing parent can still be found by its guestyId.
        }

        return $parent;
    }

    /**
     * Find or create the parent fetched by fetchGuestyParent(). Database only.
     */
    private function parentFromGuesty(?array $guestyParent, array $listing): ?Property
    {
        if (!$guestyParent) {
            return null;
        }

        return $this->parentCache['g:' . $guestyParent['guestyId']]
            ??= $this->findOrCreateGuestyParent(
                $guestyParent['guestyId'],
                $guestyParent['name'],
                $listing
            );
    }

    private function findOrCreateGuestyParent(
        string $guestyId,
        ?string $name,
        array $child
    ): ?Property {
        if ($existing = Property::where('guestyId', $guestyId)->first()) {
            return $existing;
        }

        if ($name === null || $name === '') {
            return null;
        }

        // Adopt an existing parent with the same name.
        if ($byName = Property::where('nickname', $name)->first()) {
            if (!$byName->guestyId) {
                $byName->update([
                    'guestyId' => $guestyId
                ]);
            }

            return $byName;
        }

        return $this->createParent(
            $name,
            $child,
            $guestyId
        );
    }

    private function parentFromTitle(array $listing): ?Property
    {
        $parts = preg_split(
            '/\s+[-–—]\s+/u',
            trim((string) ($listing['title'] ?? '')),
            2
        );

        if (!$parts || count($parts) < 2) {
            return null;
        }

        $name = trim($parts[0]);

        if (mb_strlen($name) < 2) {
            return null;
        }

        return $this->parentCache['n:' . mb_strtolower($name)]
            ??= Property::where('nickname', $name)->first()
                ?? $this->createParent($name, $listing);
    }

    private function createParent(
        string $name,
        array $child,
        ?string $guestyId = null
    ): Property {
        $parent = Property::create([
            'guestyId' => $guestyId,
            'nickname' => $name,

            'propertyTypeId' => $this->resolvePropertyTypeId(
                $child['propertyType'] ?? null
            ),

            'unitTypeId' => PropertyUnitType::MULTI_UNIT_ID,

            'listingTypeId' => $this->mapper->mapListingType(
                $child['roomType'] ?? null
            ),

            'statusId' => PropertyStatus::ACTIVE_ID,

            'sourceTypeId' => PropertySourceType::firstOrCreate([
                'name' => 'Guesty'
            ])->id,

            'currency' => $child['prices']['currency'] ?? 'USD',
        ]);

        $this->syncParentSeo($parent);

        return $parent;
    }

    private function syncParentSeo(Property $parent): void
    {
        if ($parent->seo()->exists()) {
            return;
        }

        $base = Str::slug($parent->nickname)
            ?: 'property-' . $parent->id;

        $parent->seo()->create([
            'title' => $parent->nickname,
            'slug' => $this->uniqueSlug($base),
            'robotIndex' => true,
            'robotFollow' => true,
        ]);
    }






}
