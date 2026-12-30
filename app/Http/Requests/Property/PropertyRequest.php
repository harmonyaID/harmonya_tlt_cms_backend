<?php

namespace App\Http\Requests\Property;

use App\Http\Requests\Acf\AcfRule;
use App\Http\Requests\Seo\SeoRule;
use App\Http\Requests\Traits\NormalizesCommaSeparatedIds;
use App\Models\Property\Property;
use Logia\Core\Validation\Support\FormRequest;

class PropertyRequest extends FormRequest
{
    use NormalizesCommaSeparatedIds;

    public function authorize()
    {
        return true;
    }

    /** form-data sends delete*Ids as "1,2" or as a single value */
    protected function prepareForValidation(): void
    {
        $this->normalizeCommaSeparatedIds([
            'deleteRoomIds',
            'deleteAmenityIds',
            'deleteTagIds',
            'deleteExperienceIds',
            'deleteFeatureIds',
            'deleteAddressIds',
            'deleteDescriptionIds',
        ]);
    }

    public function rules()
    {
        $propertyId = $this->route('id');
        $property = Property::with('seo')->find($propertyId);


        return array_merge([
            'nickname' => 'required|string',
            'propertyTypeId' => 'nullable|integer|exists:property_types,id',
            'unitTypeId' => 'required|integer',
            'listingTypeId' => 'required|integer',
            'roomType' => 'nullable|string',
            'occupancy' => 'nullable|integer|min:0',
            'propertySize' => 'nullable|numeric|min:0',
            'statusId' => 'nullable|integer',
            'cleaningStatusId' => 'nullable|integer',
            'sourceTypeId' => 'nullable|integer|exists:property_source_types,id',
            'currency' => 'nullable|string|max:10',
            'isPopular' => 'nullable|boolean',

            'addresses' => 'nullable|array',
            'addresses.*.typeId' => 'required|integer',
            'addresses.*.address' => 'nullable|string',
            'addresses.*.areaId' => 'nullable|integer|exists:property_areas,id',
            'addresses.*.buildingName' => 'nullable|string',
            'addresses.*.latitude' => 'nullable|numeric',
            'addresses.*.longitude' => 'nullable|numeric',
            'addresses.*.zipCode' => 'nullable|string',

            'guestInfo' => 'nullable|array',
            'guestInfo.hostName' => 'nullable|string',
            'guestInfo.wifiName' => 'nullable|string',
            'guestInfo.wifiPassword' => 'nullable|string',
            'guestInfo.houseManual' => 'nullable|string',
            'guestInfo.trashInstructions' => 'nullable|string',
            'guestInfo.parkingInstructions' => 'nullable|string',
            'guestInfo.cleaningInstructions' => 'nullable|string',
            'guestInfo.interactionWithGuests' => 'nullable|string',

            'rooms' => 'nullable|array',
            'rooms.*.roomTypeId' => 'required|integer|exists:property_room_types,id',
            'rooms.*.label' => 'nullable|string',
            'rooms.*.bedTypeId' => 'nullable|integer|exists:property_bed_types,id',
            'rooms.*.bedCount' => 'nullable|integer|min:0',
            'rooms.*.order' => 'nullable|integer',
            'deleteRoomIds' => 'nullable|array',
            'deleteRoomIds.*' => 'integer',

            'availability' => 'nullable|array',
            'availability.defaultAvailabilityId' => 'nullable|integer',
            'availability.bookingWindow' => 'nullable|string',
            'availability.advanceNoticeValue' => 'nullable|integer|min:0',
            'availability.advanceNoticeUnitId' => 'nullable|integer',
            'availability.preparationTimeValue' => 'nullable|integer|min:0',
            'availability.checkInRestrictions' => 'nullable|string',
            'availability.maxNightsPerYear' => 'nullable|integer|min:0',
            'availability.minLengthOfStay' => 'nullable|integer|min:0',
            'availability.maxLengthOfStay' => 'nullable|integer|min:0',

            'pricing' => 'nullable|array',
            'pricing.weekdayBasePrice' => 'nullable|numeric|min:0',
            'pricing.weekendBasePrice' => 'nullable|numeric|min:0',
            'pricing.rateStrategy' => 'nullable|string',
            'pricing.cleaningFee' => 'nullable|numeric|min:0',
            'pricing.cleaningFeeTypeId' => 'nullable|integer',
            'pricing.extraPersonFee' => 'nullable|numeric|min:0',
            'pricing.securityDepositFee' => 'nullable|numeric|min:0',
            'pricing.weeklyDiscount' => 'nullable|numeric|min:0|max:100',
            'pricing.monthlyDiscount' => 'nullable|numeric|min:0|max:100',
            'pricing.markupPercent' => 'nullable|numeric',

            'descriptions' => 'nullable|array',
            'descriptions.*.channel' => 'nullable|string',
            'descriptions.*.language' => 'nullable|string',
            'descriptions.*.title' => 'nullable|string',
            'descriptions.*.summary' => 'nullable|string',
            'descriptions.*.theSpace' => 'nullable|string',
            'descriptions.*.guestAccess' => 'nullable|string',
            'descriptions.*.theNeighborhood' => 'nullable|string',
            'descriptions.*.gettingAround' => 'nullable|string',
            'descriptions.*.otherThingsToNote' => 'nullable|string',

            'amenityIds' => 'nullable|array',
            'amenityIds.*' => 'integer|exists:setting_amenities,id',

            'tagIds' => 'nullable|array',
            'tagIds.*' => 'integer|exists:property_tags,id',

            'experienceIds' => 'nullable|array',
            'experienceIds.*' => 'integer|distinct|exists:experiences,id',

            'experiences' => 'nullable|array',
            'experiences.*.id' => 'required_with:experiences|integer|distinct|exists:experiences,id',
            'experiences.*.order' => 'nullable|integer|min:0',

            'features' => 'nullable|array',
            'features.*.featureId' => 'required_with:features|integer|exists:setting_property_features,id',
            'features.*.value' => 'nullable|string',

            'floorplanImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120',],

            'whyYoullLoveThis' => 'nullable|array',
            'whyYoullLoveThis.*.title' => 'required_with:whyYoullLoveThis|string|max:255',
            'whyYoullLoveThis.*.value' => 'nullable|string',
            'deleteWhyYoullLoveThis' => 'nullable|boolean',

            'deleteAmenityIds' => 'nullable|array',
            'deleteAmenityIds.*' => 'integer',
            'deleteTagIds' => 'nullable|array',
            'deleteTagIds.*' => 'integer',
            'deleteExperienceIds' => 'nullable|array',
            'deleteExperienceIds.*' => 'integer',
            'deleteFeatureIds' => 'nullable|array',
            'deleteFeatureIds.*' => 'integer',
            'deleteAddressIds' => 'nullable|array',
            'deleteAddressIds.*' => 'integer',
            'deleteDescriptionIds' => 'nullable|array',
            'deleteDescriptionIds.*' => 'integer',

            'seo' => 'nullable|array',
        ], SeoRule::rules('seo.', $property?->seo, Property::class), AcfRule::rules());
    }
}
