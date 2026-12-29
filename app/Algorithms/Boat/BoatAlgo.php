<?php

namespace App\Algorithms\Boat;

use App\Algorithms\Acf\ContentAcfAlgo;
use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Boat\Boat;
use App\Models\Boat\BoatPhoto;
use App\Parser\Boat\BoatParser;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoatAlgo
{
    public function __construct(protected Boat|int|null $boat = null)
    {
        if (is_int($this->boat)) {
            $this->boat = Boat::find($this->boat);

            if (!$this->boat) {
                errBoatGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $this->boat = Boat::create($request->except([
                    'photos',
                    'promoPhotos',
                    'priceFiles',
                    'featuredImage',
                    'mapImage',
                    'deletePhotoIds',
                    'deletePromoPhotoIds',
                    'deletePriceFileIds',
                    'deleteFeaturedImage',
                    'deleteMapImage',
                    'customInformations',
                    'deleteCustomInformationIds',
                    'deleteSchedule',
                    'seo',
                    'acf',
                ]));

                if (!$this->boat) {
                    errBoatSave();
                }

                if ($request->hasFile('promoPhotos')) {
                    $this->boat->promoPhotos = $this->uploadPromoPhotos($request);
                    $this->boat->save();
                }

                if ($request->hasFile('priceFiles')) {
                    $this->boat->priceFiles = $this->uploadPriceFiles($request);
                    $this->boat->save();
                }

                if ($request->hasFile('featuredImage')) {
                    $this->boat->featuredImage = $this->uploadFeaturedImage($request);
                    $this->boat->save();
                }

                if ($request->hasFile('mapImage')) {
                    $this->boat->mapImage = $this->uploadMapImage($request);
                    $this->boat->save();
                }

                if ($request->hasFile('photos')) {
                    $this->uploadPhotos($request);
                }

                if ($request->has('customInformations')) {
                    $this->syncCustomInformations($request);
                }

                (new ContentSeoAlgo($this->boat))->save($request);
                (new ContentAcfAlgo($this->boat))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->boat)
                    ->setType(ActivityType::BOAT)
                    ->setAction(ActivityAction::CREATE)
                    ->log("Create new Boat. ID: " . $this->boat->id);
            });

            return success(
                $this->boat->load([
                    'photos',
                    'customInformations',
                    'seo',
                    'acf',
                ])
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function update(Request $request)
    {
        DB::beginTransaction();

        try {
            $this->boat->update(
                $request->except([
                    'photos',
                    'promoPhotos',
                    'priceFiles',
                    'featuredImage',
                    'mapImage',
                    'deletePhotoIds',
                    'deletePromoPhotoIds',
                    'deletePriceFileIds',
                    'deleteFeaturedImage',
                    'deleteMapImage',
                    'customInformations',
                    'deleteCustomInformationIds',
                    'deleteSchedule',
                    'seo',
                    'acf',
                ])
            );

            if ($request->filled('deletePhotoIds')) {
                $this->deletePhotos($request->deletePhotoIds);
            }

            if ($request->hasFile('photos')) {
                $this->uploadPhotos($request);
            }

            if ($request->filled('deletePromoPhotoIds')) {
                $promoPhotos = $this->boat->promoPhotos ?? [];

                foreach ($promoPhotos as $key => $promoPhoto) {
                    if (!in_array($promoPhoto['id'], $request->deletePromoPhotoIds)) {
                        continue;
                    }

                    $file = PathConstant::IMAGES_BOAT_PROMO_STORAGE_PUBLIC_PATH()
                        . $promoPhoto['file'];

                    if (file_exists($file)) {
                        unlink($file);
                    }

                    unset($promoPhotos[$key]);
                }

                $this->boat->promoPhotos = array_values($promoPhotos);
                $this->boat->save();
            }

            if ($request->hasFile('promoPhotos')) {
                $promoPhotos = $this->boat->promoPhotos ?? [];

                $promoPhotos = array_merge(
                    $promoPhotos,
                    $this->uploadPromoPhotos($request)
                );

                $this->boat->promoPhotos = $promoPhotos;
                $this->boat->save();
            }

            if ($request->filled('deletePriceFileIds')) {
                $this->deletePriceFiles($request->deletePriceFileIds);
            }

            if ($request->hasFile('priceFiles')) {
                $priceFiles = $this->boat->priceFiles ?? [];

                $priceFiles = array_merge(
                    $priceFiles,
                    $this->uploadPriceFiles($request)
                );

                $this->boat->priceFiles = $priceFiles;
                $this->boat->save();
            }

            if ($request->boolean('deleteMapImage')) {
                $this->deleteMapImage();

                $this->boat->mapImage = null;
                $this->boat->save();
            }

            if ($request->hasFile('featuredImage')) {
                $this->deleteFeaturedImage();

                $this->boat->featuredImage = $this->uploadFeaturedImage($request);
                $this->boat->save();
            } elseif ($request->boolean('deleteFeaturedImage')) {
                $this->deleteFeaturedImage();

                $this->boat->featuredImage = null;
                $this->boat->save();
            }

            if ($request->hasFile('mapImage')) {
                $this->deleteMapImage();

                $this->boat->mapImage = $this->uploadMapImage($request);
                $this->boat->save();
            }

            if ($request->boolean('deleteSchedule')) {
                $this->boat->schedule = [];
                $this->boat->save();
            }

            if ($request->filled('deleteCustomInformationIds')) {
                $this->boat->customInformations()
                    ->whereIn('id', (array) $request->deleteCustomInformationIds)
                    ->delete();
            }

            if ($request->has('customInformations')) {
                $this->syncCustomInformations($request);
            }

            (new ContentSeoAlgo($this->boat))->save($request);
            (new ContentAcfAlgo($this->boat))->save($request);

            DB::commit();

            return success(
                BoatParser::first(
                    $this->boat->fresh([
                        'photos',
                        'customInformations',
                        'type',
                        'seo',
                        'acf',
                    ])
                )
            );
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    public function delete()
    {
        try {
            DB::transaction(function () {
                $this->boat->acf()->delete();

                $dirPath = PathConstant::IMAGES_BOAT_STORAGE_PUBLIC_PATH();

                foreach ($this->boat->photos as $photo) {
                    if (file_exists($dirPath . $photo->photo)) {
                        unlink($dirPath . $photo->photo);
                    }

                    $photo->delete();
                }

                $this->deletePromoPhotos();
                $this->deletePriceFiles();
                $this->deleteFeaturedImage();
                $this->deleteMapImage();

                $this->boat->customInformations()->delete();

                if ($this->boat->seo) {
                    $this->boat->seo()->delete();
                }

                if (!$this->boat->delete()) {
                    errBoatDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->boat)
                    ->setType(ActivityType::BOAT)
                    ->setAction(ActivityAction::DELETE)
                    ->log("Delete Boat. ID: " . $this->boat->id);
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    private function uploadPhotos(Request $request): void
    {
        $dirPath = PathConstant::IMAGES_BOAT_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        foreach ($request->file('photos') as $index => $photo) {
            if (!$photo->isValid()) {
                continue;
            }

            $filename = filename(
                $photo,
                'boat-' . $this->boat->id
            );

            $photo->move($dirPath, $filename);

            BoatPhoto::create([
                'boatId' => $this->boat->id,
                'photo' => $filename,
                'order' => $index,
            ]);
        }
    }

    private function deletePhotos(array $photoIds): void
    {
        $dirPath = PathConstant::IMAGES_BOAT_STORAGE_PUBLIC_PATH();

        $photos = BoatPhoto::where('boatId', $this->boat->id)
            ->whereIn('id', $photoIds)
            ->get();

        foreach ($photos as $photo) {
            if (file_exists($dirPath . $photo->photo)) {
                unlink($dirPath . $photo->photo);
            }

            $photo->delete();
        }
    }

    private function uploadPromoPhotos(Request $request): array
    {
        $dirPath = PathConstant::IMAGES_BOAT_PROMO_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $promoPhotos = $this->boat->promoPhotos ?? [];

        $nextId = 1;

        if (!empty($promoPhotos)) {
            $ids = array_column($promoPhotos, 'id');
            $nextId = empty($ids) ? 1 : max($ids) + 1;
        }

        $uploaded = [];

        foreach ($request->file('promoPhotos') as $photo) {
            if (!$photo->isValid()) {
                continue;
            }

            $filename = filename(
                $photo,
                'boat-promo-' . $this->boat->id
            );

            $photo->move($dirPath, $filename);

            $uploaded[] = [
                'id' => $nextId++,
                'file' => $filename,
            ];
        }

        return $uploaded;
    }

    private function deletePromoPhotos(): void
    {
        $dirPath = PathConstant::IMAGES_BOAT_PROMO_STORAGE_PUBLIC_PATH();

        foreach ($this->boat->promoPhotos ?? [] as $photo) {
            if (!isset($photo['file'])) {
                continue;
            }

            if (file_exists($dirPath . $photo['file'])) {
                unlink($dirPath . $photo['file']);
            }
        }

        $this->boat->promoPhotos = [];
    }

    private function uploadPriceFiles(Request $request): array
    {
        $dirPath = PathConstant::FILES_BOAT_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $priceFiles = $this->boat->priceFiles ?? [];

        $nextId = 1;

        if (!empty($priceFiles)) {
            $ids = array_column($priceFiles, 'id');
            $nextId = empty($ids) ? 1 : max($ids) + 1;
        }

        $uploaded = [];

        foreach ($request->file('priceFiles') as $file) {
            if (!$file->isValid()) {
                continue;
            }

            $filename = filename(
                $file,
                'boat-price-' . $this->boat->id
            );

            $file->move($dirPath, $filename);

            $uploaded[] = [
                'id' => $nextId++,
                'file' => $filename,
            ];
        }

        return $uploaded;
    }

    private function deletePriceFiles(?array $priceFileIds = null): void
    {
        $dirPath = PathConstant::FILES_BOAT_STORAGE_PUBLIC_PATH();

        $priceFiles = $this->boat->priceFiles ?? [];

        foreach ($priceFiles as $key => $priceFile) {
            if (!isset($priceFile['file'])) {
                continue;
            }

            if (
                $priceFileIds !== null &&
                !in_array($priceFile['id'] ?? null, $priceFileIds)
            ) {
                continue;
            }

            $path = $dirPath . $priceFile['file'];

            if (file_exists($path)) {
                unlink($path);
            }

            unset($priceFiles[$key]);
        }

        $this->boat->priceFiles = array_values($priceFiles);
        $this->boat->save();
    }

    private function uploadMapImage(Request $request): string
    {
        $dirPath = PathConstant::IMAGES_BOAT_MAPS_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $file = $request->file('mapImage');

        $filename = filename(
            $file,
            'boat-maps-' . $this->boat->id
        );

        $file->move($dirPath, $filename);

        return $filename;
    }

    private function uploadFeaturedImage(Request $request): string
    {
        $dirPath = PathConstant::IMAGES_BOAT_FEATURED_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $file = $request->file('featuredImage');
        $filename = filename($file, 'boat-featured-' . $this->boat->id);

        $file->move($dirPath, $filename);

        return $filename;
    }

    private function deleteFeaturedImage(): void
    {
        if (!$this->boat->featuredImage) {
            return;
        }

        $path = PathConstant::IMAGES_BOAT_FEATURED_STORAGE_PUBLIC_PATH() . $this->boat->featuredImage;

        if (file_exists($path)) {
            unlink($path);
        }
    }

    private function deleteMapImage(): void
    {
        if (!$this->boat->mapImage) {
            return;
        }

        $path = PathConstant::IMAGES_BOAT_MAPS_STORAGE_PUBLIC_PATH()
            . $this->boat->mapImage;

        if (file_exists($path)) {
            unlink($path);
        }
    }

    private function syncCustomInformations(Request $request): void
    {
        $groups = collect(
            $request->input('customInformations', [])
        );

        $incomingIds = $groups
            ->flatMap(
                fn($group) => collect(
                    $group['customInformations'] ?? []
                )
            )
            ->pluck('id')
            ->filter()
            ->values()
            ->toArray();

        $query = $this->boat->customInformations();

        if (!empty($incomingIds)) {
            $query->whereNotIn('id', $incomingIds)->delete();
        } else {
            $query->delete();
        }

        foreach ($groups as $group) {
            $groupName = $group['name'];

            foreach (
                collect($group['customInformations'] ?? [])
                as $index => $item
            ) {
                $attributes = [
                    'boatId' => $this->boat->id,
                    'groupName' => $groupName,
                    'name' => $item['name'],
                    'value' => $item['value'] ?? null,
                    'order' => $item['order'] ?? $index,
                ];

                if (!empty($item['id'])) {
                    $this->boat->customInformations()
                        ->whereKey($item['id'])
                        ->update($attributes);
                } else {
                    $this->boat->customInformations()
                        ->create($attributes);
                }
            }
        }
    }
}
