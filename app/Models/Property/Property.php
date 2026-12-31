<?php

namespace App\Models\Property;

use App\Models\BaseModel;
use App\Models\Experience\Experience;
use App\Models\SEO\ContentSeo;
use App\Models\Setting\SettingAmenity;
use App\Models\Setting\SettingPropertyFeature;
use App\Models\Traits\HasDateRangeFilter;
use App\Models\Traits\HasFeatureValue;
use App\Models\Traits\HasMultiValueFilter;
use App\Models\Traits\HasSeoSlugScope;
use App\Models\Traits\HasSourceTypeOrder;
use App\Parser\Property\PropertyParser;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends BaseModel
{
    use HasSourceTypeOrder;
    use SoftDeletes;
    use HasDateRangeFilter;
    use HasFeatureValue;
    use HasMultiValueFilter;
    use HasSeoSlugScope;

    protected $table = 'properties';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    const DELETED_AT = 'deletedAt';

    protected $casts = [
        'propertyTypeId' => 'integer',
        'unitTypeId' => 'integer',
        'listingTypeId' => 'integer',
        'occupancy' => 'integer',
        'bedroomCount' => 'integer',
        'bathroomCount' => 'integer',
        'propertySize' => 'decimal:2',
        'statusId' => 'integer',
        'cleaningStatusId' => 'integer',
        'sourceTypeId' => 'integer',
        'guestyImportedAt' => 'datetime',
        'isPopular' => 'boolean',
        'whyYoullLoveThis' => 'array',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
        self::DELETED_AT => 'datetime',
    ];

    public $parserClass = PropertyParser::class;

    /** Relations used by PropertyParser::brief(). */
    public const BRIEF_RELATIONS = [
        'type', 'sourceType', 'photos', 'variants.photos', 'variants.addresses', 'addresses', 'seo', 'features',
        'tags', 'amenities', 'rooms.roomType', 'rooms.bedType',
    ];

    /** Relations used by PropertyParser::first(). */
    public const DETAIL_RELATIONS = [
        'type', 'sourceType', 'addresses', 'guestInfo', 'rooms.roomType', 'rooms.bedType',
        'availability', 'pricing', 'descriptions', 'photos', 'variants.photos', 'amenities',
        'tags', 'seo', 'acf', 'features', 'experiences.type.seo', 'experiences.area.seo', 'experiences.tags', 'experiences.seo',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(PropertyVariant::class, 'parentPropertyId');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class, 'propertyTypeId');
    }

    public function sourceType(): BelongsTo
    {
        return $this->belongsTo(PropertySourceType::class, 'sourceTypeId');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(PropertyAddress::class, 'propertyId');
    }

    public function guestInfo(): HasOne
    {
        return $this->hasOne(PropertyGuestInfo::class, 'propertyId');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(PropertyRoom::class, 'propertyId')->orderBy('order');
    }

    public function availability(): HasOne
    {
        return $this->hasOne(PropertyAvailability::class, 'propertyId');
    }

    public function pricing(): HasOne
    {
        return $this->hasOne(PropertyPricing::class, 'propertyId');
    }

    public function descriptions(): HasMany
    {
        return $this->hasMany(PropertyDescription::class, 'propertyId');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class, 'propertyId')->orderBy('order');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(SettingAmenity::class, 'property_amenity', 'propertyId', 'amenityId');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(PropertyTag::class, 'property_tag', 'propertyId', 'tagId');
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(SettingPropertyFeature::class, 'property_feature', 'propertyId', 'featureId')
            ->withPivot('value')
            ->orderBy('setting_property_features.order');
    }

    public function relatedProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_related', 'propertyId', 'relatedPropertyId')
            ->withPivot('order')
            ->orderBy('property_related.order');
    }

    public function experiences(): BelongsToMany
    {
        return $this->belongsToMany(Experience::class, 'property_experience', 'propertyId', 'experienceId')
            ->withPivot('order')
            ->orderBy('property_experience.order');
    }

    public function seo()
    {
        return $this->morphOne(ContentSeo::class, 'contentable', 'contentableType', 'contentableId');
    }

    public function acf()
    {
        return $this->morphMany(\App\Models\Acf\ContentAcf::class, 'contentable', 'contentableType', 'contentableId');
    }

    /** Area of the property itself, or of the first variant that has one. */
    public function cardArea(): ?PropertyArea
    {
        return $this->addresses->first(fn ($address) => $address->area)?->area
            ?? $this->variants->flatMap->addresses->first(fn ($address) => $address->area)?->area;
    }

    public function coverPhotoUrl(): ?string
    {
        if ($own = $this->photos->first()) {
            return $own->pathUrl();
        }

        foreach ($this->variants as $variant) {
            if ($photo = $variant->photos->first()) {
                return $photo->pathUrl();
            }
        }

        return null;
    }
    
    public function floorplanImageUrl(): ?string
    {
        if (!$this->floorplanImage) {
            return null;
        }

        return asset('storage/' . PathConstant::IMAGES_PROPERTY_FLOORPLAN . $this->floorplanImage);
    }

    public function scopeFilter($query, $request)
    {
        return $query->where(function ($query) use ($request) {

            if ($request->has('search') && strlen($request->search) > 1) {
                $query->where('nickname', 'LIKE', "%$request->search%");
            }

            if ($request->has('statusId') && $request->statusId) {
                $query->where('statusId', $request->statusId);
            }
            
            if ($request->has('propertyIds') && $request->propertyIds) {
                $query->whereIn('id', $this->toValueArray($request->propertyIds));
            }

            if ($request->has('propertyTypeIds') && $request->propertyTypeIds) {
                $query->whereIn('propertyTypeId', $this->toValueArray($request->propertyTypeIds));
            }

            if ($request->has('tagIds') && $request->tagIds) {
                $query->whereHas('tags', function ($tag) use ($request) {
                    $tag->whereIn('property_tags.id', $this->toValueArray($request->tagIds));
                });
            }

            if ($request->has('sourceTypeIds') && $request->sourceTypeIds) {
                $query->whereIn('sourceTypeId', $this->toValueArray($request->sourceTypeIds));
            }

            if ($request->has('guestyId') && $request->guestyId) {
                $query->where('guestyId', trim((string) $request->guestyId));
            }

            if ($request->has('guestyIds') && $request->guestyIds) {
                $query->whereIn('guestyId', $this->toValueArray($request->guestyIds));
            }

            if ($request->has('areaIds') && $request->areaIds) {
                $query->whereHas('addresses', function ($address) use ($request) {
                    $address->whereIn('areaId', $this->toValueArray($request->areaIds));
                });
            }

            // "Area" = text search on the area name or the address (e.g. "Jungutbatu")
            if ($request->has('area') && strlen($request->area) > 1) {
                $query->whereHas('addresses', function ($address) use ($request) {
                    $address->where(function ($area) use ($request) {
                        $area->whereHas('area', fn ($q) => $q->where('name', 'LIKE', "%$request->area%"))
                            ->orWhere('address', 'LIKE', "%$request->area%");
                    });
                });
            }

            if ($request->has('occupancyMin') && $request->occupancyMin) {
                $query->where('occupancy', '>=', $request->occupancyMin);
            }

            if ($request->has('occupancyMax') && $request->occupancyMax) {
                $query->where('occupancy', '<=', $request->occupancyMax);
            }

            // "Language" = filter by which language a property's description was written in
            if ($request->has('language') && $request->language) {
                $query->whereHas('descriptions', function ($description) use ($request) {
                    $description->where('language', $request->language);
                });
            }

            $this->applyDateRangeFilter($query, $request);
        })->orderBySourceType()->orderBy('id', 'DESC'); // Guesty first, Bookeasy below
    }

    public function visitors()
    {
        return $this->morphMany(\App\Models\Visitor\ContentVisitor::class, 'contentable', 'contentableType', 'contentableId');
    }

    public function uniqueVisitorCount(): int
    {
        return $this->visitors()->count();
    }
}
