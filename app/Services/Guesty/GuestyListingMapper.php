<?php

namespace App\Services\Guesty;

use App\Services\Constant\Property\PropertyCleaningFeeType;
use App\Services\Constant\Property\PropertyCleaningStatus;
use App\Services\Constant\Property\PropertyListingType;
use App\Services\Constant\Property\PropertyUnitType;

/**
 * Pure mapping of Guesty listing data to our values: no API calls and no
 * database writes. Used by GuestyPropertyImporter.
 */
class GuestyListingMapper
{
    /**
     * Pricing columns (same for variant and parent Property) from a Guesty listing.
     */
    public function pricingAttributes(array $listing): array
    {
        $prices = $listing['prices'] ?? [];

        $cleaningFeeValue = $listing['financials']['cleaningFee']['value']
            ?? null;

        return [
            'weekdayBasePrice' => $prices['basePrice'] ?? null,

            'weekendBasePrice' => $prices['weekendBasePrice'] ?? null,

            'rateStrategy' => $listing['yieldManagement']['rateStrategy']['name']
                ?? null,

            'cleaningFee' => $prices['cleaningFee']
                ?? ($cleaningFeeValue['formula'] ?? null),

            'cleaningFeeTypeId' => $this->mapCleaningFeeType(
                $cleaningFeeValue['multiplier'] ?? null
            ),

            'extraPersonFee' => $prices['extraPersonFee'] ?? null,

            'securityDepositFee' => $prices['securityDepositFee'] ?? null,

            'weeklyDiscount' => isset($prices['weeklyPriceFactor'])
                ? round((1 - $prices['weeklyPriceFactor']) * 100, 2)
                : 0,

            'monthlyDiscount' => isset($prices['monthlyPriceFactor'])
                ? round((1 - $prices['monthlyPriceFactor']) * 100, 2)
                : 0,
        ];
    }

    /**
     * Bedroom / Bed / Bathroom values of a listing (null = unknown).
     * The Spaces API is the primary source, the listing itself the fallback.
     *
     * @return array{Bedroom:int|float|null, Bed:int|null, Bathroom:int|float|null}
     */
    public function featureValues(array $listing, array $spaces = []): array
    {
        $hasSpaces = !empty($spaces);

        /*
         * Bedroom count
         */
        $bedrooms = null;

        if ($hasSpaces) {
            $bedrooms = collect($spaces)
                ->where('type', 'BEDROOM')
                ->count();
        } else {
            $bedrooms = $listing['bedrooms'] ?? null;
        }

        /*
         * Bathroom count
         */
        $bathrooms = null;

        if ($hasSpaces) {
            // A half bathroom (toilet + sink, no shower) counts as 0.5, like Guesty's own "bathrooms".
            $bathrooms = collect($spaces)->sum(fn ($space) => match ($space['type'] ?? null) {
                'FULL_BATHROOM' => 1,
                'HALF_BATHROOM' => 0.5,
                default => 0,
            });
        } else {
            $bathrooms = $listing['bathrooms'] ?? null;
        }

        /*
         * Bed count
         *
         * Sum of every bed quantity of every space (a CRIB is counted too).
         */
        $beds = null;

        if ($hasSpaces) {
            $beds = collect($spaces)->sum(function ($space) {
                return collect($space['beds'] ?? [])
                    ->sum(fn ($quantity) => (int) $quantity);
            });
        } elseif (!empty($listing['listingRooms'])) {
            $beds = collect($listing['listingRooms'])
                ->sum(function ($room) {
                    return collect($room['beds'] ?? [])
                        ->sum(fn ($bed) => (int) ($bed['quantity'] ?? 0));
                });
        } elseif (!empty($listing['bedArrangements']['bedrooms'])) {
            $beds = collect($listing['bedArrangements']['bedrooms'])
                ->sum(function ($room) {
                    return collect($room['beds'] ?? [])
                        ->sum(fn ($quantity) => (int) $quantity);
                });
        }

        return [
            'Bedroom' => $bedrooms,
            'Bed' => $beds,
            'Bathroom' => $bathrooms,
        ];
    }

    public function mapUnitType(string $type): int
    {
        return match ($type) {
            // Guesty MULTI-UNIT (parent) / SUB-UNIT (one room of it)
            'MTL' => PropertyUnitType::MULTI_UNIT_ID,
            'MTL_CHILD' => PropertyUnitType::SUB_UNIT_ID,
            default => PropertyUnitType::SINGLE_UNIT_ID,
        };
    }

    public function mapListingType(?string $roomType): int
    {
        return match ($roomType) {
            'Private room' => PropertyListingType::PRIVATE_ROOM_ID,
            'Shared room' => PropertyListingType::SHARED_ROOM_ID,
            default => PropertyListingType::ENTIRE_HOME_ID,
        };
    }

    public function mapCleaningStatus(?string $status): int
    {
        return match ($status) {
            'dirty' => PropertyCleaningStatus::DIRTY_ID,

            'clean' => PropertyCleaningStatus::CLEAN_ID,

            'waiting_for_inspection',
            'inspection' => PropertyCleaningStatus::WAITING_FOR_INSPECTION_ID,

            null => PropertyCleaningStatus::NOT_SET_ID,

            default => PropertyCleaningStatus::UNKNOWN_ID,
        };
    }

    public function mapCleaningFeeType(?string $multiplier): ?int
    {
        return match ($multiplier) {
            'PER_NIGHT' => PropertyCleaningFeeType::PER_NIGHT_ID,
            'PER_STAY' => PropertyCleaningFeeType::PER_STAY_ID,
            default => null,
        };
    }

    public function mapBedTypeName(?string $type): string
    {
        if (!$type) {
            return 'Bed';
        }

        return ucwords(
            strtolower(
                str_replace('_', ' ', $type)
            )
        );
    }
}
