<?php

namespace App\Http\Controllers\Public\Offer;

use App\Http\Controllers\Controller;
use App\Models\Offer\Offer;
use App\Models\Property\Property;
use App\Parser\Offer\OfferParser;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function get(Request $request)
    {
        $request->merge(['isActive' => true]);

        $offers = Offer::filter($request)->running()->with('properties', 'category', 'categories', 'tags', 'seo')->getOrPaginate($request);
        return success(OfferParser::briefs($offers), pagination: pagination($offers));
    }

    public function detail($idOrSlug)
    {
        // properties come with the data a card needs (same as the property list + price)
        $propertyRelations = array_map(
            fn ($relation) => "properties.$relation",
            [...Property::BRIEF_RELATIONS, 'pricing']
        );

        $offer = Offer::where('isActive', true)->running()->bySlugOrId($idOrSlug)
            ->with(['properties', 'category', 'categories', 'tags', 'seo', ...$propertyRelations])
            ->first();
        if (!$offer) {
            errOfferGet();
        }

        return success(OfferParser::first($offer));
    }
}
