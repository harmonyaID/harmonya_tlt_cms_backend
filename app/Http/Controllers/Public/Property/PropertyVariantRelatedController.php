<?php

namespace App\Http\Controllers\Public\Property;

use App\Http\Controllers\Controller;
use App\Models\Property\PropertyVariant;
use App\Parser\Property\PropertyVariantParser;

class PropertyVariantRelatedController extends Controller
{
    public function get($propertyVariantId)
    {
        $property = PropertyVariant::publiclyVisible()
            ->with(['relatedPropertyVariants' => function ($query) {
                $query->publiclyVisible();
            }, 'relatedPropertyVariants.type', 'relatedPropertyVariants.photos', 'relatedPropertyVariants.addresses'])
            ->find($propertyVariantId);

        if (!$property) {
            errPropertyVariantGet();
        }

        return success(PropertyVariantParser::briefs($property->relatedPropertyVariants));
    }
}
