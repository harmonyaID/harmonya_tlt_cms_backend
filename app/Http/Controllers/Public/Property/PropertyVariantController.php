<?php

namespace App\Http\Controllers\Public\Property;

use App\Http\Controllers\Controller;
use App\Models\Property\PropertyTag;
use App\Models\Property\PropertyVariant;
use App\Models\Setting\Setting;
use App\Parser\Property\PropertyTagParser;
use App\Parser\Property\PropertyVariantParser;
use Illuminate\Http\Request;

class PropertyVariantController extends Controller
{
    public function get(Request $request)
    {
        // publiclyVisible(): active and not a Guesty sub-unit (a statusId sent by the
        // client can only narrow it down, never show inactive variants)
        $properties = PropertyVariant::filter($request)
            ->publiclyVisible()
            ->with(['parent', 'type', 'photos', 'addresses', 'features', 'tags', 'seo'])
            ->getOrPaginate($request);

        // Picked variants: natural sort by name so "Villa 10" comes after "Villa 9" (not after "Villa 1")
        if ($request->has('propertyVariantIds') && $request->propertyVariantIds) {
            $sort = fn ($items) => $items->sort(fn ($a, $b) => strnatcasecmp((string) $a->nickname, (string) $b->nickname) ?: $a->id <=> $b->id)->values();

            if ($properties instanceof \Illuminate\Contracts\Pagination\Paginator) {
                $properties->setCollection($sort($properties->getCollection()));
            } else {
                $properties = $sort($properties);
            }
        }

        return success(PropertyVariantParser::briefs($properties), pagination: pagination($properties));
    }

    public function detail($idOrSlug)
    {
        // $idOrSlug = id, SEO slug or the unique id from Guesty
        $property = PropertyVariant::publiclyVisible()
            ->where(function ($query) use ($idOrSlug) {
                $query->bySlugOrId($idOrSlug)->orWhere('guestyId', $idOrSlug);
            })
            ->with([
                'parent', 'type', 'sourceType', 'addresses', 'guestInfo', 'rooms.roomType', 'rooms.bedType',
                'availability', 'pricing', 'descriptions', 'photos', 'amenities', 'tags', 'features', 'seo', 'acf',
            ])
            ->first();

        if (!$property) {
            errPropertyVariantGet();
        }

        return success(PropertyVariantParser::first($property));
    }

    public function collections(Request $request)
    {
        $tags = PropertyTag::filter($request)->getOrPaginate($request);
        return success(PropertyTagParser::briefs($tags), pagination: pagination($tags));
    }

    /**
     * Find other properties near the given property, based on lat/lng distance.
     * Radius & result limit are configurable via the `settings` table.
     *
     * @param $id
     *
     * @return \Illuminate\Http\JsonResponse|mixed
     */
    public function nearby($id)
    {
        $property = PropertyVariant::publiclyVisible()->with('addresses')->find($id);
        if (!$property) {
            errPropertyVariantGet();
        }

        $origin = $property->addresses->first();
        if (!$origin || !$origin->latitude || !$origin->longitude) {
            return success([]);
        }

        $radiusKm = (float)(Setting::ofName('property_nearby_radius_km')->value('value') ?? 5);
        $limit = (int)(Setting::ofName('property_nearby_limit')->value('value') ?? 10);

        $haversine = "(6371 * acos(cos(radians($origin->latitude))
            * cos(radians(property_variant_addresses.latitude))
            * cos(radians(property_variant_addresses.longitude) - radians($origin->longitude))
            + sin(radians($origin->latitude)) * sin(radians(property_variant_addresses.latitude))))";

        $nearby = PropertyVariant::query()
            ->select('property_variants.*')
            ->selectRaw("$haversine AS distanceKm")
            ->join('property_variant_addresses', 'property_variant_addresses.propertyVariantId', '=', 'property_variants.id')
            ->where('property_variants.id', '!=', $property->id)
            ->publiclyVisible()
            ->whereNotNull('property_variant_addresses.latitude')
            ->whereNotNull('property_variant_addresses.longitude')
            ->havingRaw("$haversine <= ?", [$radiusKm])
            ->orderBySourceType() // Guesty first, Bookeasy below, each by distance
            ->orderBy('distanceKm')
            ->limit($limit)
            ->with(['type', 'photos', 'addresses', 'features'])
            ->get();

        return success($nearby->map(function ($item) {
            $brief = PropertyVariantParser::brief($item);
            $brief['distanceKm'] = round($item->distanceKm, 2);
            return $brief;
        }));
    }
}
