<?php

namespace App\Algorithms\Property;

use App\Models\Property\PropertyVariant;
use App\Models\Property\PropertyVariantPhoto;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PropertyVariantPhotoAlgo
{
    public function __construct(protected PropertyVariant $property)
    {
    }

    public function upload(Request $request)
    {
        try {

            $photo = DB::transaction(function () use ($request) {

                $photo = $this->storePhoto(
                    $request->file('photo'),
                    $request->caption,
                    $request->order ?? ($this->property->photos()->max('order') + 1)
                );

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY_VARIANT)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Add photo to property: " . $this->property->nickname);

                return $photo;

            });

            return success($photo);

        } catch (\Error $error) {
            exception($error);
        }
    }

    public function bulkUpload(Request $request)
    {
        try {

            $photos = DB::transaction(function () use ($request) {

                $nextOrder = (int) $this->property->photos()->max('order');

                $photos = [];
                foreach ($request->file('photos', []) as $index => $fileItem) {
                    $image = $fileItem['photo'] ?? null;
                    if (! $image instanceof UploadedFile) {
                        continue;
                    }

                    $item = $request->input("photos.{$index}", []);
                    $caption = $item['caption'] ?? null;
                    $order = isset($item['order']) && $item['order'] !== ''
                        ? (int) $item['order']
                        : ++$nextOrder;

                    $photos[] = $this->storePhoto($image, $caption, $order);
                }

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY_VARIANT)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Bulk add " . count($photos) . " photos to property: " . $this->property->nickname);

                return $photos;

            });

            return success($photos);

        } catch (\Error $error) {
            exception($error);
        }
    }

    public function reorder(Request $request)
    {
        try {

            DB::transaction(function () use ($request) {

                $items = collect($request->input('photos', []));

                $validCount = PropertyVariantPhoto::where('propertyVariantId', $this->property->id)
                    ->whereIn('id', $items->pluck('id'))
                    ->count();
                if ($validCount !== $items->pluck('id')->unique()->count()) {
                    errPropertyVariantPhotoGet();
                }

                foreach ($items as $item) {
                    PropertyVariantPhoto::where('propertyVariantId', $this->property->id)
                        ->where('id', $item['id'])
                        ->update(['order' => $item['order']]);
                }

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY_VARIANT)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Reorder photos of property: " . $this->property->nickname);

            });

            return success($this->property->photos()->get());

        } catch (\Error $error) {
            exception($error);
        }
    }

    public function delete(PropertyVariantPhoto $photo)
    {
        try {

            DB::transaction(function () use ($photo) {

                $dirPath = PathConstant::IMAGES_PROPERTY_PHOTO_STORAGE_PUBLIC_PATH();
                if ($photo->path && file_exists($dirPath . $photo->path)) {
                    unlink($dirPath . $photo->path);
                }

                if (!$photo->delete()) {
                    errPropertyVariantPhotoDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->property)
                    ->setType(ActivityType::PROPERTY_VARIANT)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Delete photo from property: " . $this->property->nickname);

            });

            return success();

        } catch (\Error $error) {
            exception($error);
        }
    }

    private function storePhoto(UploadedFile $image, ?string $caption, int $order): PropertyVariantPhoto
    {
        $dirPath = PathConstant::IMAGES_PROPERTY_PHOTO_STORAGE_PUBLIC_PATH();
        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $filename = filename($image, $this->property->nickname);
        $image->move($dirPath, $filename);

        $photo = PropertyVariantPhoto::create([
            'propertyVariantId' => $this->property->id,
            'path' => $filename,
            'caption' => $caption,
            'order' => $order,
        ] + created_by());

        if (!$photo) {
            errPropertyVariantPhotoSave();
        }

        return $photo;
    }
}
