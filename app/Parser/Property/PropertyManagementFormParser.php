<?php

namespace App\Parser\Property;

use App\Services\Constant\Global\MailStatus;
use Logia\Core\Parser\BaseParser;

class PropertyManagementFormParser extends BaseParser
{
    public static function first($data)
    {
        if (!$data) {
            return null;
        }

        return [
            'id' => $data->id,
            'status' => MailStatus::idName($data->statusId),
            'name' => $data->name,
            'phoneNumber' => $data->phoneNumber,
            'email' => $data->email,
            'propertyName' => $data->propertyName,
            'propertyTypeId' => $data->propertyTypeId,
            'propertyType' => optional($data->type)->name ?? $data->propertyType,
            'numberOfRooms' => $data->numberOfRooms,
            'propertyLocation' => $data->propertyLocation,
            'serviceOfInterest' => $data->serviceOfInterest,
            'description' => $data->description,
            'isRead' => $data->isRead,
            'createdAt' => optional($data->createdAt)->format('d/m/Y H:i'),
        ];
    }

    public static function brief($data)
    {
        return self::first($data);
    }
}
