<?php

namespace App\Models\Traits;

use App\Models\Property\PropertySourceType as SourceTypeModel;
use App\Services\Constant\Property\PropertySourceType as SourceTypeName;

/**
 * List order by source: Guesty first, then Bookeasy, then the rest.
 * Source types are matched by name (their ids differ per environment).
 */
trait HasSourceTypeOrder
{
    public function scopeOrderBySourceType($query)
    {
        $column = $this->qualifyColumn('sourceTypeId');
        $sourceTypes = (new SourceTypeModel())->getTable();

        return $query->orderByRaw(
            "CASE (SELECT LOWER(st.name) FROM {$sourceTypes} st WHERE st.id = {$column})
                WHEN ? THEN 0
                WHEN ? THEN 1
                ELSE 2
            END",
            [strtolower(SourceTypeName::GUESTY), strtolower(SourceTypeName::BOOKEASY)]
        );
    }
}
