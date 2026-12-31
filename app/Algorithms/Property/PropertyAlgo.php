<?php

namespace App\Algorithms\Property;

use App\Algorithms\Acf\ContentAcfAlgo;
use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Property\Property;
use App\Models\Property\PropertyAddress;
use App\Models\Property\PropertyAvailability;
use App\Models\Property\PropertyDescription;
use App\Models\Property\PropertyGuestInfo;
use App\Models\Property\PropertyPricing;
use App\Models\Property\PropertyRoom;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Constant\Property\PropertyStatus;

class PropertyAlgo
{
    protected array $nestedKeys = [
        'addresses',
        'deleteAddressIds',
        'guestInfo',
        'rooms',
        'deleteRoomIds',
        'availability',
        'pricing',
        'descriptions',
        'deleteDescriptionIds',
        'amenityIds',
        'deleteAmenityIds',
        'tagIds',
        'deleteTagIds',
        'experienceIds',
        'experiences',
        'deleteExperienceIds',
        'features',
        'deleteFeatureIds',
        'seo',
        'acf',
        'deleteFloorplanImage',
        'deleteWhyYoullLoveThis',
        'isNewVilla',
    ];

    public function __construct(protected Property|int|null $property = null)
    {
        if (is_int($this->property)) {
            $this->property = Property::find($this->property);

            if (!$this->property) {
                errPropertyGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $data = $request->except($this->nestedKeys);

                $data['statusId'] = $data['statusId'] ?? PropertyStatus::ACTIVE_ID;

                if ($request->hasFile('floorplanImage')) {
                    $data['floorplanImage'] = $this->uploadFloorplanImage($request);
                }

                $this->property = Property::create($data + created_by());

                if (!$this->property) {
                    errPropertySave();
                }

                $this->syncNested($request);

                (new ContentSeoAlgo($this->property))->save($request);
                (new ContentAcfAlgo($this->property))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY)
                    ->setAction(ActivityAction::CREATE)
                    ->log("Enter new property: " . $this->property->nickname);
            });

            return success($this->property->load($this->relations()));
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function update(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $data = $request->except($this->nestedKeys);
                $data['statusId'] = $data['statusId'] ?? PropertyStatus::ACTIVE_ID;

                if ($request->hasFile('floorplanImage')) {
                    $this->deleteFloorplanImage();

                    $data['floorplanImage'] = $this->uploadFloorplanImage($request);
                } elseif ($request->boolean('deleteFloorplanImage')) {
                    $this->deleteFloorplanImage();

                    $data['floorplanImage'] = null;
                }

                $this->property->update($data);

                $this->syncNested($request);

                (new ContentSeoAlgo($this->property))->save($request);
                (new ContentAcfAlgo($this->property))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Update property: " . $this->property->nickname);
            });

            return success($this->property->load($this->relations()));
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function delete()
    {
        try {
            DB::transaction(function () {
                $dirPath = PathConstant::IMAGES_PROPERTY_PHOTO_STORAGE_PUBLIC_PATH();

                foreach ($this->property->photos as $photo) {
                    if ($photo->path && file_exists($dirPath . $photo->path)) {
                        unlink($dirPath . $photo->path);
                    }
                }

                $this->deleteFloorplanImage();

                $this->property->addresses()->delete();
                $this->property->guestInfo()->delete();
                $this->property->rooms()->delete();
                $this->property->availability()->delete();
                $this->property->pricing()->delete();
                $this->property->descriptions()->delete();
                $this->property->photos()->delete();
                $this->property->amenities()->detach();
                $this->property->tags()->detach();
                $this->property->experiences()->detach();

                if ($this->property->seo) {
                    $this->property->seo()->delete();
                }

                $this->property->acf()->delete();

                if (!$this->property->delete()) {
                    errPropertyDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY)
                    ->setAction(ActivityAction::DELETE)
                    ->log("Delete property: " . $this->property->nickname);
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    private function relations(): array
    {
        return [
            'type',
            'sourceType',
            'addresses',
            'guestInfo',
            'rooms.roomType',
            'rooms.bedType',
            'availability',
            'pricing',
            'descriptions',
            'photos',
            'amenities',
            'tags',
            'experiences.type.seo',
            'experiences.area.seo',
            'experiences.tags',
            'experiences.seo',
            'seo',
            'features',
            'acf',
        ];
    }

    private function uploadFloorplanImage(Request $request): string
    {
        $dirPath = PathConstant::IMAGES_PROPERTY_FLOORPLAN_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $file = $request->file('floorplanImage');
        $filename = uniqid('floorplan_') . '.' . $file->getClientOriginalExtension();

        $file->move($dirPath, $filename);

        return $filename;
    }

    private function deleteFloorplanImage(): void
    {
        if (!$this->property?->floorplanImage) {
            return;
        }

        $dirPath = PathConstant::IMAGES_PROPERTY_FLOORPLAN_STORAGE_PUBLIC_PATH();
        $filePath = $dirPath . $this->property->floorplanImage;

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    private function syncNested(Request $request)
    {
        if ($request->boolean('deleteWhyYoullLoveThis')) {
            $this->property->whyYoullLoveThis = [];
            $this->property->save();
        }

        if ($request->filled('deleteAddressIds')) {
            $this->property->addresses()->whereIn('id', (array) $request->deleteAddressIds)->delete();
        }

        if ($request->has('addresses') && is_array($request->addresses)) {
            $this->property->addresses()->delete();

            $addressFields = ['typeId', 'address', 'areaId', 'buildingName', 'latitude', 'longitude', 'zipCode'];

            foreach ($request->addresses as $address) {
                PropertyAddress::create([
                    'propertyId' => $this->property->id,
                ] + array_intersect_key((array) $address, array_flip($addressFields)));
            }
        }

        if ($request->has('guestInfo') && is_array($request->guestInfo)) {
            PropertyGuestInfo::updateOrCreate(
                ['propertyId' => $this->property->id],
                $request->guestInfo
            );
        }

        // Rooms removed one by one (form-data cannot send an empty "rooms" array);
        // only rooms of this property are deleted.
        if ($request->filled('deleteRoomIds')) {
            $this->property->rooms()->reorder()->whereIn('id', (array) $request->deleteRoomIds)->delete();
        }

        // "rooms" replaces every room; sent empty it removes them all.
        if ($request->has('rooms')) {
            $this->property->rooms()->delete();

            foreach ((array) ($request->rooms ?: []) as $room) {
                $room = (array) $room;
                $room['order'] = $room['order'] ?? 0;

                PropertyRoom::create([
                    'propertyId' => $this->property->id,
                ] + $room);
            }
        }

        if ($request->has('availability') && is_array($request->availability)) {
            PropertyAvailability::updateOrCreate(
                ['propertyId' => $this->property->id],
                $request->availability
            );
        }

        if ($request->has('pricing') && is_array($request->pricing)) {
            PropertyPricing::updateOrCreate(
                ['propertyId' => $this->property->id],
                $request->pricing
            );
        }

        if ($request->filled('deleteDescriptionIds')) {
            $this->property->descriptions()->whereIn('id', (array) $request->deleteDescriptionIds)->delete();
        }

        if ($request->has('descriptions') && is_array($request->descriptions)) {
            $this->property->descriptions()->delete();

            foreach ($request->descriptions as $description) {
                $description = (array) $description;
                $description['channel'] = $description['channel'] ?? 'primary';
                $description['language'] = $description['language'] ?? 'en';

                PropertyDescription::create([
                    'propertyId' => $this->property->id,
                ] + $description);
            }
        }

        if ($request->filled('deleteAmenityIds')) {
            $this->property->amenities()->detach((array) $request->deleteAmenityIds);
        }

        if ($request->has('amenityIds') && is_array($request->amenityIds)) {
            $this->property->amenities()->sync($request->amenityIds);
        }

        if ($request->filled('deleteTagIds')) {
            $this->property->tags()->detach((array) $request->deleteTagIds);
        }

        if ($request->has('tagIds') && is_array($request->tagIds)) {
            $this->property->tags()->sync($request->tagIds);
        }

        if ($request->filled('deleteExperienceIds')) {
            $this->property->experiences()->detach((array) $request->deleteExperienceIds);
        }

        if ($request->has('experienceIds') && is_array($request->experienceIds)) {
            $syncData = [];
            foreach (array_values($request->experienceIds) as $index => $experienceId) {
                $syncData[$experienceId] = ['order' => $index];
            }

            $this->property->experiences()->sync($syncData);
        } elseif ($request->has('experiences') && is_array($request->experiences)) {
            $syncData = [];
            foreach (array_values($request->experiences) as $index => $item) {
                $item = (array) $item;
                if (!empty($item['id'])) {
                    $syncData[(int) $item['id']] = [
                        'order' => isset($item['order']) && $item['order'] !== '' ? (int) $item['order'] : $index,
                    ];
                }
            }

            $this->property->experiences()->sync($syncData);
        }

        if ($request->filled('deleteFeatureIds')) {
            $this->property->features()->detach((array) $request->deleteFeatureIds);
        }

        if ($request->has('features') && is_array($request->features)) {
            $syncData = [];

            foreach ($request->features as $feature) {
                $syncData[$feature['featureId']] = [
                    'value' => $feature['value'] ?? null,
                ];
            }

            $this->property->features()->sync($syncData);
        }
    }
}