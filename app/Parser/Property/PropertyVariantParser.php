<?php

namespace App\Parser\Property;

use App\Parser\Acf\AcfParser;
use App\Parser\Seo\SeoParser;
use App\Services\Constant\Property\PropertyAdvanceNoticeUnit;
use App\Services\Constant\Property\PropertyAvailabilityType;
use App\Services\Constant\Property\PropertyCleaningFeeType;
use App\Services\Constant\Property\PropertyCleaningStatus;
use App\Services\Constant\Property\PropertyListingType;
use App\Services\Constant\Property\PropertyStatus;
use App\Services\Constant\Property\PropertyUnitType;
use App\Services\Constant\Property\PropertyAddressType;
use Illuminate\Support\Carbon;
use Logia\Core\Parser\BaseParser;

class PropertyVariantParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) {
            return null;
        }

        $cover = $data->photos->first();

        return [
            'id' => $data->id,
            'guestyId' => $data->guestyId,
            'guestyImportedAt' => optional($data->guestyImportedAt)->toIso8601String(),
            'parentPropertyId' => $data->parentPropertyId,
            'parentProperty' => $data->relationLoaded('parent') ? optional($data->parent)->only('id', 'nickname') : null,
            'nickname' => $data->nickname,
            'guestyNickname' => $data->guestyNickname,
            'floorplanImage' => $data->floorplanImageUrl(),
            'isPopular' => $data->isPopular,
            'isNewVilla' => $data->sourceCreatedAt
                ? Carbon::parse($data->sourceCreatedAt)->gte(now()->subMonth())
                : false,
            'type' => optional($data->type)->only('id', 'name'),
            'unitType' => PropertyUnitType::idName($data->unitTypeId),
            'listingType' => PropertyListingType::idName($data->listingTypeId),
            'roomType' => $data->roomType,
            'occupancy' => $data->occupancy,
            'bedrooms' => $data->featureValue('Bedroom'),
            'bathrooms' => $data->featureValue('Bathroom'),
            'features' => $data->features->map(function ($feature) {
                return [
                    'id' => $feature->id,
                    'name' => $feature->name,
                    'icon' => $feature->iconUrl(),
                    'value' => $feature->pivot->value,
                ];
            })->values(),
            'propertySize' => $data->propertySize,
            'status' => PropertyStatus::idName($data->statusId),
            'cleaningStatus' => PropertyCleaningStatus::idName($data->cleaningStatusId),
            'sourceType' => optional($data->sourceType)->only('id', 'name'),
            'currency' => $data->currency,
            'addresses' => $data->addresses->map(function ($address) {
                return [
                    'id' => $address->id,
                    'type' => PropertyAddressType::idName($address->typeId),
                    'address' => $address->address,
                    'areaId' => $address->areaId,
                    'area' => optional($address->area)->only('id', 'name'),
                    'buildingName' => $address->buildingName,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                    'zipCode' => $address->zipCode,
                ];
            }),
            'guestInfo' => optional($data->guestInfo)->only([
                'hostName',
                'wifiName',
                'wifiPassword',
                'houseManual',
                'trashInstructions',
                'parkingInstructions',
                'cleaningInstructions',
                'interactionWithGuests',
            ]),
            'rooms' => $data->rooms->map(function ($room) {
                return [
                    'id' => $room->id,
                    'roomType' => optional($room->roomType)->only('id', 'name'),
                    'label' => $room->label,
                    'bedType' => optional($room->bedType)->only('id', 'name'),
                    'bedCount' => $room->bedCount,
                    'order' => $room->order,
                ];
            }),
            'availability' => $data->availability ? [
                'defaultAvailability' => PropertyAvailabilityType::idName($data->availability->defaultAvailabilityId),
                'bookingWindow' => $data->availability->bookingWindow,
                'advanceNoticeValue' => $data->availability->advanceNoticeValue,
                'advanceNoticeUnit' => PropertyAdvanceNoticeUnit::idName($data->availability->advanceNoticeUnitId),
                'preparationTimeValue' => $data->availability->preparationTimeValue,
                'checkInRestrictions' => $data->availability->checkInRestrictions,
                'maxNightsPerYear' => $data->availability->maxNightsPerYear,
                'minLengthOfStay' => $data->availability->minLengthOfStay,
                'maxLengthOfStay' => $data->availability->maxLengthOfStay,
            ] : null,
            'pricing' => $data->pricing ? [
                'weekdayBasePrice' => $data->pricing->weekdayBasePrice,
                'weekendBasePrice' => $data->pricing->weekendBasePrice,
                'rateStrategy' => $data->pricing->rateStrategy,
                'cleaningFee' => $data->pricing->cleaningFee,
                'cleaningFeeType' => PropertyCleaningFeeType::idName($data->pricing->cleaningFeeTypeId),
                'extraPersonFee' => $data->pricing->extraPersonFee,
                'securityDepositFee' => $data->pricing->securityDepositFee,
                'weeklyDiscount' => $data->pricing->weeklyDiscount,
                'monthlyDiscount' => $data->pricing->monthlyDiscount,
                'markupPercent' => $data->pricing->markupPercent,
            ] : null,
            'whyYoullLoveThis' => collect($data->whyYoullLoveThis ?? [])->map(function ($item) {
                return [
                    'title' => $item['title'] ?? null,
                    'value' => $item['value'] ?? null,
                ];
            })->values(),
            'descriptions' => $data->descriptions->map(function ($description) {
                return [
                    'id' => $description->id,
                    'channel' => $description->channel,
                    'language' => $description->language,
                    'title' => $description->title,
                    'summary' => $description->summary,
                    'theSpace' => $description->theSpace,
                    'guestAccess' => $description->guestAccess,
                    'theNeighborhood' => $description->theNeighborhood,
                    'gettingAround' => $description->gettingAround,
                    'otherThingsToNote' => $description->otherThingsToNote,
                ];
            }),
            'photos' => $data->photos->map(function ($photo) {
                return [
                    'id' => $photo->id,
                    'url' => $photo->pathUrl(),
                    'caption' => $photo->caption,
                    'order' => $photo->order,
                ];
            }),
            'amenities' => $data->amenities->map(function ($amenity) {
                return [
                    'id' => $amenity->id,
                    'name' => $amenity->name,
                    'icon' => $amenity->iconUrl(),
                ];
            }),
            'amenityIds' => $data->amenities->map(fn ($amenity) => ['id' => $amenity->id]),
            'tags' => $data->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ];
            }),
            'seo' => SeoParser::first($data->seo, config('services.sitemap.property_path', '/stay')),
            'acf' => AcfParser::forContent($data->acf),
            'createdAt' => optional($data->createdAt)->format('d/m/Y H:i'),
            'coverPhoto' => $cover ? $cover->pathUrl() : null,

        ];
    }

    public static function brief($data)
    {
        if (!$data) {
            return null;
        }

        $cover = $data->photos->first();

        return [
            'id' => $data->id,
            'guestyId' => $data->guestyId,
            'guestyImportedAt' => optional($data->guestyImportedAt)->toIso8601String(),
            'parentPropertyId' => $data->parentPropertyId,
            'parentProperty' => $data->relationLoaded('parent') ? optional($data->parent)->only('id', 'nickname') : null,
            'nickname' => $data->nickname,
            'guestyNickname' => $data->guestyNickname,
            'occupancy' => $data->occupancy,
            'bedrooms' => $data->featureValue('Bedroom'),
            'bathrooms' => $data->featureValue('Bathroom'),
            'floorplanImage' => $data->floorplanImageUrl(),
            'isPopular' => $data->isPopular,
            'isNewVilla' => $data->sourceCreatedAt
                ? Carbon::parse($data->sourceCreatedAt)->gte(now()->subMonth())
                : false,
            'tags' => $data->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                ];
            }),
            'amenities' => $data->amenities->map(function ($amenity) {
                return [
                    'id' => $amenity->id,
                    'name' => $amenity->name,
                ];
            }),
            'rooms' => $data->rooms->map(function ($room) {
                return [
                    'id' => $room->id,
                    'roomType' => optional($room->roomType)->only('id', 'name'),
                    'label' => $room->label,
                    'bedType' => optional($room->bedType)->only('id', 'name'),
                    'bedCount' => $room->bedCount,
                    'order' => $room->order,
                ];
            }),
            'type' => optional($data->type)->only('id', 'name'),
            'unitType' => PropertyUnitType::idName($data->unitTypeId),
            'occupancy' => $data->occupancy,
            'status' => PropertyStatus::idName($data->statusId),
            'cleaningStatus' => PropertyCleaningStatus::idName($data->cleaningStatusId),
            'sourceType' => optional($data->sourceType)->only('id', 'name'),
            'coverPhoto' => $cover ? $cover->pathUrl() : null,
            'address' => optional($data->addresses->first())->address,
            'area' => optional($data->addresses->first()?->area)->only('id', 'name'),
            'seo' => SeoParser::first($data->seo, config('services.sitemap.property_path', '/stay')),
        ];
    }
}
