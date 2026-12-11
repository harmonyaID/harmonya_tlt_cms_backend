<?php

namespace App\Models\Traits;

use App\Services\Constant\Property\PropertySourceType;

/**
 * List order by source: Guesty first, then Bookeasy, then the rest.
 * Source types are matched by name (their ids differ per environment).
 */
trait HasSourceTypeOrder
{
    public function scopeOrderBySourceType($query)
    {
        $column = $this->qualifyColumn('sourceTypeId');

        return $query->orderByRaw(
            "CASE (SELECT LOWER(st.name) FROM property_source_types st WHERE st.id = {$column})
                WHEN ? THEN 0
                WHEN ? THEN 1
                ELSE 2
            END",
            [strtolower(PropertySourceType::GUESTY), strtolower(PropertySourceType::BOOKEASY)]
        );
    }
}
