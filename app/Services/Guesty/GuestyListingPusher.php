<?php

namespace App\Services\Guesty;

use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use App\Services\Constant\Property\PropertyAdvanceNoticeUnit;
use App\Services\Constant\Property\PropertyAvailabilityType;
use App\Services\Constant\Property\PropertyStatus;
use Illuminate\Support\Facades\Log;

class GuestyListingPusher
{
    public function __construct(protected GuestyClient $client) {}

    public function push(Property|PropertyVariant $property): void
    {
        $isParent = $property instanceof Property;

        if (!$this->client->isConfigured() || ($isParent && !$property->guestyId)) {
            return;
        }

        try {
            $payload = $this->payload($property);

            if ($property->guestyId) {
                $this->client->updateListing($property->guestyId, $payload);
                return;
            }

            $listing = $this->client->createListing($payload + ['type' => 'SINGLE']);
            $property->forceFill(['guestyId' => $listing['_id'] ?? null])->saveQuietly();
        } catch (\Throwable $e) {
            Log::warning('Guesty push failed for ' . class_basename($property) . ' #' . $property->id . ': ' . $e->getMessage());
        }
    }

    protected function payload(Property|PropertyVariant $property): array
    {
        $property->load([
            'type',
            'addresses.area',
            'guestInfo',
            'pricing',
            'availability',
            'descriptions',
            'amenities',
            'tags',
            'features',
        ]);

        $description = $property->descriptions->firstWhere('channel', 'primary') ?? $property->descriptions->first();
        $address = $property->addresses->first();
        $guestInfo = $property->guestInfo;
        $pricing = $property->pricing;
        $availability = $property->availability;

        $isActive = (int) $property->statusId === PropertyStatus::ACTIVE_ID;

        $featureValue = function (string $name) use ($property): int|float|null {
            $feature = $property->features->first(
                fn ($f) => strcasecmp((string) $f->name, $name) === 0
            );
            $val = $feature?->pivot?->value;
            return is_numeric($val) ? ($val + 0) : null;
        };

        $addressPayload = $address ? array_filter([
            'full' => $address->address,
            'apt' => $address->buildingName,
            'neighborhood' => $address->area?->name,
            'lat' => $address->latitude !== null ? (float) $address->latitude : null,
            'lng' => $address->longitude !== null ? (float) $address->longitude : null,
            'zipcode' => $address->zipCode,
        ], fn ($v) => $v !== null && $v !== '') : [];

        $pricesPayload = array_filter([
            'currency' => $property->currency,
            'basePrice' => $pricing && $pricing->weekdayBasePrice !== null ? (float) $pricing->weekdayBasePrice : null,
            'weekendBasePrice' => $pricing && $pricing->weekendBasePrice !== null ? (float) $pricing->weekendBasePrice : null,
            'cleaningFee' => $pricing && $pricing->cleaningFee !== null ? (float) $pricing->cleaningFee : null,
            'extraPersonFee' => $pricing && $pricing->extraPersonFee !== null ? (float) $pricing->extraPersonFee : null,
            'securityDepositFee' => $pricing && $pricing->securityDepositFee !== null ? (float) $pricing->securityDepositFee : null,
            'weeklyPriceFactor' => $pricing && $pricing->weeklyDiscount !== null
                ? round(1 - ((float) $pricing->weeklyDiscount / 100), 4)
                : null,
            'monthlyPriceFactor' => $pricing && $pricing->monthlyDiscount !== null
                ? round(1 - ((float) $pricing->monthlyDiscount / 100), 4)
                : null,
        ], fn ($v) => $v !== null);

        $termsPayload = array_filter([
            'minNights' => $availability?->minLengthOfStay,
            'maxNights' => $availability?->maxLengthOfStay,
        ], fn ($v) => $v !== null);

        $calendarRulesPayload = [];
        if ($availability) {
            if ($availability->defaultAvailabilityId !== null) {
                $calendarRulesPayload['defaultAvailability'] =
                    (int) $availability->defaultAvailabilityId === PropertyAvailabilityType::ALWAYS_ID
                        ? 'AVAILABLE'
                        : 'UNAVAILABLE';
            }

            if ($availability->advanceNoticeValue !== null) {
                $hours = (int) $availability->advanceNoticeUnitId === PropertyAdvanceNoticeUnit::DAY_ID
                    ? (int) $availability->advanceNoticeValue * 24
                    : (int) $availability->advanceNoticeValue;

                $calendarRulesPayload['advanceNotice'] = [
                    'defaultSettings' => ['hours' => $hours],
                ];
            }
        }

        $descriptionPayload = $description ? [
            'summary' => $this->plainText($description->summary) ?? '',
            'space' => $this->plainText($description->theSpace) ?? '',
            'access' => $this->plainText($description->guestAccess) ?? '',
            'neighborhood' => $this->plainText($description->theNeighborhood) ?? '',
            'transit' => $this->plainText($description->gettingAround) ?? '',
            'notes' => $this->plainText($description->otherThingsToNote) ?? '',
        ] : [];

        if ($guestInfo && $guestInfo->interactionWithGuests !== null) {
            $descriptionPayload['interactionWithGuests'] = $this->plainText($guestInfo->interactionWithGuests) ?? '';
        }

        return array_filter([
            'title' => $this->plainText($description?->title) ?: $property->nickname,
            // nickname is not sent: it is Guesty's internal name ("Gecko - Bungalow (1)")
            // and our nickname holds the guest-facing title, so pushing it would
            // overwrite the name every unit has in Guesty.
            'propertyType' => $property->type?->name,
            'roomType' => $property->roomType,
            'accommodates' => $property->occupancy,
            'areaSquareFeet' => $property->propertySize,
            'bedrooms' => $featureValue('Bedroom'),
            'beds' => $featureValue('Bed'),
            'bathrooms' => $featureValue('Bathroom'),
            'active' => $isActive,
            'isListed' => $isActive,
            'address' => $addressPayload !== [] ? $addressPayload : null,
            'hostName' => $guestInfo?->hostName,
            'wifiName' => $guestInfo?->wifiName,
            'wifiPassword' => $guestInfo?->wifiPassword,
            'houseManual' => $this->plainText($guestInfo?->houseManual),
            'trashCollectedOn' => $this->plainText($guestInfo?->trashInstructions),
            'parkingInstructions' => $this->plainText($guestInfo?->parkingInstructions),
            'prices' => $pricesPayload !== [] ? $pricesPayload : null,
            'terms' => $termsPayload !== [] ? $termsPayload : null,
            'calendarRules' => $calendarRulesPayload !== [] ? $calendarRulesPayload : null,
            'publicDescription' => $descriptionPayload !== [] ? $descriptionPayload : null,
            'amenities' => $property->amenities->pluck('name')->values()->all(),
            'tags' => $property->tags->pluck('name')->values()->all(),
        ], fn ($v) => $v !== null);
    }

    /**
     * Guesty expects plain text for publicDescription fields; convert CMS HTML
     * (paragraphs, breaks, list items, entities) into clean plain text.
     */
    protected function plainText(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\s*li[^>]*>/i', '- ', $text);
        $text = preg_replace('/<\/\s*li\s*>/i', "\n", $text);
        $text = preg_replace('/<\/\s*(p|div|h[1-6]|blockquote)\s*>/i', "\n\n", $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/ *\n */', "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        $text = trim($text);

        return $text !== '' ? $text : null;
    }
}
