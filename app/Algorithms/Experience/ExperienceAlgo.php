<?php

namespace App\Algorithms\Experience;

use App\Algorithms\Acf\ContentAcfAlgo;
use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Experience\Experience;
use App\Models\Experience\ExperiencePhoto;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExperienceAlgo
{
    public function __construct(protected Experience|int|null $experience = null)
    {
        if (is_int($this->experience)) {
            $this->experience = Experience::find($this->experience);

            if (!$this->experience) {
                errExperienceGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {

                $data = $request->except([
                    'thumbnail',
                    'mapImage',
                    'deleteMapImage',
                    'photos',
                    'deletePhotoIds',
                    'catalogs',
                    'deleteCatalogIds',
                    'tagIds',
                    'deleteTagIds',
                    'seo',
                    'acf',
                    'whatsapp',
                    'author',
                ]);

                if ($request->has('whatsapp')) {
                    $contactInfo = (array) ($data['contactInfo'] ?? []);
                    $contactInfo['whatsapp'] = $contactInfo['whatsapp'] ?? $request->input('whatsapp');
                    $data['contactInfo'] = $contactInfo;
                }

                $this->experience = Experience::create($data);

                if (!$this->experience) {
                    errExperienceSave();
                }

                if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
                    $this->experience->thumbnail = $this->uploadImage(
                        $request->file('thumbnail'),
                        'thumbnail'
                    );

                    $this->experience->save();
                }

                $this->saveMapImage($request);

                if ($request->hasFile('photos')) {
                    $this->uploadPhotos($request);
                }

                if ($request->filled('deleteTagIds')) {
                    $this->experience->tags()->detach((array) $request->deleteTagIds);
                }

                if ($request->has('tagIds') && is_array($request->tagIds)) {
                    $this->experience->tags()->sync($request->tagIds);
                }

                if ($request->has('catalogs')) {
                    $this->experience->catalogs = $this->processCatalogs($request);
                    $this->experience->save();
                }

                (new ContentSeoAlgo($this->experience))->save($request);
                (new ContentAcfAlgo($this->experience))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->experience)
                    ->setType(ActivityType::EXPERIENCE)
                    ->setAction(ActivityAction::CREATE)
                    ->log("Enter new experience: " . $this->experience->name);
            });

            return success(
                $this->experience->load(
                    'type',
                    'area',
                    'photos',
                    'tags',
                    'seo',
                    'acf'
                )
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function update(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {

                $data = $request->except([
                    'thumbnail',
                    'mapImage',
                    'deleteMapImage',
                    'photos',
                    'deletePhotoIds',
                    'catalogs',
                    'deleteCatalogIds',
                    'tagIds',
                    'deleteTagIds',
                    'seo',
                    'acf',
                    'whatsapp',
                    'author',
                ]);

                if ($request->has('whatsapp')) {
                    $contactInfo = (array) ($data['contactInfo'] ?? $this->experience->contactInfo ?? []);
                    if (!array_key_exists('whatsapp', $request->input('contactInfo', []))) {
                        $contactInfo['whatsapp'] = $request->input('whatsapp');
                    }
                    $data['contactInfo'] = $contactInfo;
                }

                $this->experience->update($data);

                if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
                    $this->experience->thumbnail = $this->uploadImage(
                        $request->file('thumbnail'),
                        'thumbnail',
                        $this->experience->thumbnail
                    );

                    $this->experience->save();
                }

                $this->saveMapImage($request);

                if ($request->has('deletePhotoIds')) {
                    $this->deletePhotos($request->deletePhotoIds);
                }

                if ($request->hasFile('photos')) {
                    $this->uploadPhotos($request);
                }

                if ($request->filled('deleteTagIds')) {
                    $this->experience->tags()->detach((array) $request->deleteTagIds);
                }

                if ($request->has('tagIds') && is_array($request->tagIds)) {
                    $this->experience->tags()->sync($request->tagIds);
                }

                if ($request->has('catalogs') || $request->has('deleteCatalogIds')) {
                    $this->experience->catalogs = $this->processCatalogs($request);
                    $this->experience->save();
                }

                (new ContentSeoAlgo($this->experience))->save($request);
                (new ContentAcfAlgo($this->experience))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->experience)
                    ->setType(ActivityType::EXPERIENCE)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Update experience: " . $this->experience->name);
            });

            return success(
                $this->experience->load(
                    'type',
                    'area',
                    'photos',
                    'tags',
                    'seo',
                    'acf'
                )
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function delete()
    {
        try {
            DB::transaction(function () {

                $this->experience->acf()->delete();

                $imgPath = PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH();
                $pdfPath = PathConstant::PDF_EXPERIENCE_STORAGE_PUBLIC_PATH();

                if (
                    $this->experience->thumbnail &&
                    file_exists($imgPath . $this->experience->thumbnail)
                ) {
                    unlink($imgPath . $this->experience->thumbnail);
                }

                if (
                    $this->experience->mapImage &&
                    file_exists($imgPath . $this->experience->mapImage)
                ) {
                    unlink($imgPath . $this->experience->mapImage);
                }

                foreach ($this->experience->photos as $photo) {
                    if (file_exists($imgPath . $photo->photo)) {
                        unlink($imgPath . $photo->photo);
                    }

                    $photo->delete();
                }

                if ($this->experience->catalogs) {
                    foreach ($this->experience->catalogs as $catalog) {
                        if (
                            !empty($catalog['file']) &&
                            file_exists($pdfPath . $catalog['file'])
                        ) {
                            unlink($pdfPath . $catalog['file']);
                        }
                    }
                }

                $this->experience->tags()->detach();

                if ($this->experience->seo) {
                    $this->experience->seo()->delete();
                }
                
                if (!$this->experience->delete()) {
                    errExperienceDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->experience)
                    ->setType(ActivityType::EXPERIENCE)
                    ->setAction(ActivityAction::DELETE)
                    ->log("Delete experience: " . $this->experience->name);
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    /**
     * New `mapImage` file = replace the current one, `deleteMapImage` = remove it,
     * neither = keep the current one.
     */
    private function saveMapImage(Request $request): void
    {
        if ($request->hasFile('mapImage') && $request->file('mapImage')->isValid()) {
            $this->experience->mapImage = $this->uploadImage(
                $request->file('mapImage'),
                'map',
                $this->experience->mapImage
            );

            $this->experience->save();

        } elseif ($request->boolean('deleteMapImage') && $this->experience->mapImage) {
            $dirPath = PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH();

            if (file_exists($dirPath . $this->experience->mapImage)) {
                unlink($dirPath . $this->experience->mapImage);
            }

            $this->experience->mapImage = null;
            $this->experience->save();
        }
    }

    private function uploadImage($file, string $prefix, ?string $oldFile = null)
    {
        $dirPath = PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        if ($oldFile && file_exists($dirPath . $oldFile)) {
            unlink($dirPath . $oldFile);
        }

        $filename = filename(
            $file,
            $this->experience->name . '-' . $prefix
        );

        $file->move($dirPath, $filename);

        return $filename;
    }

    private function uploadPhotos(Request $request)
    {
        $dirPath = PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        $lastOrder = ExperiencePhoto::where(
            'experienceId',
            $this->experience->id
        )->max('order') ?? 0;

        foreach ($request->file('photos') as $photo) {
            if (!$photo->isValid()) {
                continue;
            }

            $lastOrder++;

            $filename = filename(
                $photo,
                $this->experience->name
            );

            $photo->move($dirPath, $filename);

            ExperiencePhoto::create([
                'experienceId' => $this->experience->id,
                'photo' => $filename,
                'order' => $lastOrder,
            ]);
        }
    }

    private function deletePhotos(array $photoIds)
    {
        $dirPath = PathConstant::IMAGES_EXPERIENCE_STORAGE_PUBLIC_PATH();

        $photos = ExperiencePhoto::where(
            'experienceId',
            $this->experience->id
        )->whereIn('id', $photoIds)->get();

        foreach ($photos as $photo) {
            if (file_exists($dirPath . $photo->photo)) {
                unlink($dirPath . $photo->photo);
            }

            $photo->delete();
        }
    }

    private function processCatalogs(Request $request): array
    {
        $pdfPath = PathConstant::PDF_EXPERIENCE_STORAGE_PUBLIC_PATH();

        if (!file_exists($pdfPath)) {
            mkdir($pdfPath, 0777, true);
        }

        $catalogs = $this->experience->catalogs ?? [];

        if ($request->filled('deleteCatalogIds')) {
            foreach ($catalogs as $key => $catalog) {

                if (!in_array($catalog['id'], $request->deleteCatalogIds)) {
                    continue;
                }

                if (
                    !empty($catalog['file']) &&
                    file_exists($pdfPath . $catalog['file'])
                ) {
                    unlink($pdfPath . $catalog['file']);
                }

                unset($catalogs[$key]);
            }

            $catalogs = array_values($catalogs);
        }

        $ids = array_column($catalogs, 'id');
        $nextId = empty($ids) ? 1 : max($ids) + 1;

        $requestCatalogs = $request->input('catalogs', []);
        $requestFiles = $request->file('catalogs', []);
        $indices = array_unique(array_merge(array_keys($requestCatalogs), array_keys($requestFiles)));

        foreach ($indices as $index) {
            $item = $requestCatalogs[$index] ?? [];

            $catalogId = $item['id'] ?? null;
            $name = $item['name'] ?? null;

            $file = $requestFiles[$index]['file'] ?? null;

            if ($catalogId) {
                foreach ($catalogs as &$catalog) {

                    if ($catalog['id'] != $catalogId) {
                        continue;
                    }

                    $catalog['name'] = $name;

                    if ($file && $file->isValid()) {

                        if (
                            !empty($catalog['file']) &&
                            file_exists($pdfPath . $catalog['file'])
                        ) {
                            unlink($pdfPath . $catalog['file']);
                        }

                        $filename = filename(
                            $file,
                            $this->experience->name . '-' . ($name ?: 'catalog')
                        );

                        $file->move($pdfPath, $filename);

                        $catalog['file'] = $filename;
                    }

                    break;
                }

                unset($catalog);

                continue;
            }

            if ($file && $file->isValid()) {

                $filename = filename(
                    $file,
                    $this->experience->name . '-' . ($name ?: 'catalog')
                );

                $file->move($pdfPath, $filename);

                $catalogs[] = [
                    'id' => $nextId++,
                    'name' => $name,
                    'file' => $filename,
                ];
            }
        }

        return array_values($catalogs);
    }
}
