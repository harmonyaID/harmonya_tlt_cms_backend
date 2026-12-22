<?php

namespace App\Models\Property;

use App\Models\BaseModel;
use App\Parser\Property\PropertyManagementFormParser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PropertyManagementForm extends BaseModel
{
    use SoftDeletes;

    protected $table = 'property_management_forms';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    const DELETED_AT = 'deletedAt';

    protected $casts = [
        'statusId' => 'integer',
        'propertyTypeId' => 'integer',
        'isRead' => 'boolean',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
        self::DELETED_AT => 'datetime',
    ];

    public $parserClass = PropertyManagementFormParser::class;

    public function type(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class, 'propertyTypeId');
    }

    public function scopeFilter($query, $request)
    {
        return $query->where(function ($query) use ($request) {

            if ($request->has('search') && strlen($request->search) > 1) {
                $query->where(function ($search) use ($request) {
                    $search->where('name', 'LIKE', "%$request->search%")
                        ->orWhere('email', 'LIKE', "%$request->search%")
                        ->orWhere('phoneNumber', 'LIKE', "%$request->search%")
                        ->orWhere('propertyName', 'LIKE', "%$request->search%")
                        ->orWhere('propertyLocation', 'LIKE', "%$request->search%");
                });
            }

            if ($request->has('propertyTypeId') && $request->propertyTypeId) {
                $query->where('propertyTypeId', $request->propertyTypeId);
            }

            if ($request->has('isRead') && $request->isRead !== null && $request->isRead !== '') {
                $query->where('isRead', $request->isRead);
            }

        })->orderBy('id', 'DESC');
    }
}
