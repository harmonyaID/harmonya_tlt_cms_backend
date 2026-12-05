<?php

namespace App\Algorithms\Experience;

use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Experience\ExperienceArea;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExperienceAreaAlgo
{
    public function __construct(
        protected ExperienceArea|int|null $experienceArea = null
    ) {
        if (is_int($this->experienceArea)) {
            $this->experienceArea = ExperienceArea::find(
                $this->experienceArea
            );

            if (!$this->experienceArea) {
                errExperienceAreaGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {

                $this->experienceArea = ExperienceArea::create(
                    $request->except([
                        'customInformations',
                        'featuredImage',
                        'mapImage',
                        'banner',
                        'deleteFeaturedImage',
                        'deleteMapImage',
                        'deleteBanner',
                    ]) + created_by()
                );

                if (!$this->experienceArea) {
                    errExperienceAreaSave();
                }

                $this->saveCustomInformations($request);

                if (
                    $request->hasFile('featuredImage') &&
                    $request->file('featuredImage')->isValid()
                ) {
                    $this->experienceArea->featuredImage = $this->uploadImage(
                        $request->file('featuredImage'),
                        'featured'
                    );

                    $this->experienceArea->save();
                }

                if (
                    $request->hasFile('mapImage') &&
                    $request->file('mapImage')->isValid()
                ) {
                    $this->experienceArea->mapImage = $this->uploadImage(
                        $request->file('mapImage'),
                        'maps'
                    );

                    $this->experienceArea->save();
                }

                if (
                    $request->hasFile('banner') &&
                    $request->file('banner')->isValid()
                ) {
                    $this->experienceArea->banner = $this->uploadImage(
                        $request->file('banner'),
                        'banner'
                    );

                    $this->experienceArea->save();
                }

                (new ContentSeoAlgo($this->experienceArea))
                    ->save($request);

                activity()
                    ->setCausedBy()
                    ->setReference($this->experienceArea)
                    ->setType(ActivityType::EXPERIENCE_AREA)
                    ->setAction(ActivityAction::CREATE)
                    ->log(
                        "Enter new experience area: " .
                            $this->experienceArea->name
                    );
            });

            return success(
                $this->experienceArea->load('type', 'seo')
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function update(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {

                $this->experienceArea->update(
                    $request->except([
                        'customInformations',
                        'featuredImage',
                        'mapImage',
                        'banner',
                        'deleteFeaturedImage',
                        'deleteMapImage',
                        'deleteBanner',
                    ])
                );

                $this->saveCustomInformations($request);

                if ($request->boolean('deleteFeaturedImage')) {
                    $this->deleteImage(
                        $this->experienceArea->featuredImage
                    );

                    $this->experienceArea->featuredImage = null;
                    $this->experienceArea->save();
                }

                if (
                    $request->hasFile('featuredImage') &&
                    $request->file('featuredImage')->isValid()
                ) {
                    $this->deleteImage(
                        $this->experienceArea->featuredImage
                    );

                    $this->experienceArea->featuredImage =
                        $this->uploadImage(
                            $request->file('featuredImage'),
                            'featured'
                        );

                    $this->experienceArea->save();
                }

                if ($request->boolean('deleteMapImage')) {
                    $this->deleteImage(
                        $this->experienceArea->mapImage
                    );

                    $this->experienceArea->mapImage = null;
                    $this->experienceArea->save();
                }

                if (
                    $request->hasFile('mapImage') &&
                    $request->file('mapImage')->isValid()
                ) {
                    $this->deleteImage(
                        $this->experienceArea->mapImage
                    );

                    $this->experienceArea->mapImage =
                        $this->uploadImage(
                            $request->file('mapImage'),
                            'maps'
                        );

                    $this->experienceArea->save();
                }

                if ($request->boolean('deleteBanner')) {
                    $this->deleteImage(
                        $this->experienceArea->banner
                    );

                    $this->experienceArea->banner = null;
                    $this->experienceArea->save();
                }

                if (
                    $request->hasFile('banner') &&
                    $request->file('banner')->isValid()
                ) {
                    $this->deleteImage(
                        $this->experienceArea->banner
                    );

                    $this->experienceArea->banner =
                        $this->uploadImage(
                            $request->file('banner'),
                            'banner'
                        );

                    $this->experienceArea->save();
                }

                (new ContentSeoAlgo($this->experienceArea))
                    ->save($request);

                activity()
                    ->setCausedBy()
                    ->setReference($this->experienceArea)
                    ->setType(ActivityType::EXPERIENCE_AREA)
                    ->setAction(ActivityAction::UPDATE)
                    ->log(
                        "Update experience area: " .
                            $this->experienceArea->name
                    );
            });

            return success(
                $this->experienceArea
                    ->fresh()
                    ->load('type', 'seo')
            );
        } catch (\Error $error) {
            exception($error);
        }
    }

    public function delete()
    {
        try {
            DB::transaction(function () {

                $this->deleteImage(
                    $this->experienceArea->featuredImage
                );

                $this->deleteImage(
                    $this->experienceArea->mapImage
                );

                $this->deleteImage(
                    $this->experienceArea->banner
                );

                foreach ($this->experienceArea->customInformationIcons() as $icon) {
                    $this->deleteImage($icon);
                }

                if ($this->experienceArea->seo) {
                    $this->experienceArea->seo()->delete();
                }

                if (!$this->experienceArea->delete()) {
                    errExperienceAreaDelete();
                }

                activity()
                    ->setCausedBy()
                    ->setReference($this->experienceArea)
                    ->setType(ActivityType::EXPERIENCE_AREA)
                    ->setAction(ActivityAction::DELETE)
                    ->log(
                        "Delete experience area: " .
                            $this->experienceArea->name
                    );
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    /**
     * Simpan customInformations beserta icon tiap item. icon: file = upload baru,
     * URL lama = dipertahankan, kosong / tidak dikirim = tanpa icon.
     */
    protected function saveCustomInformations(Request $request): void
    {
        if (!$request->has('customInformations')) {
            return;
        }

        $oldIcons = $this->experienceArea->customInformationIcons();
        $groups = $request->input('customInformations');

        if (is_array($groups)) {
            foreach ($groups as $g => $group) {
                foreach ($group['customInformations'] ?? [] as $i => $item) {
                    $path = "customInformations.{$g}.customInformations.{$i}.icon";
                    $file = $request->file($path);

                    if ($file) {
                        $icon = $this->uploadImage($file, 'icon');
                    } else {
                        $name = basename((string)parse_url((string)($item['icon'] ?? ''), PHP_URL_PATH));
                        $icon = in_array($name, $oldIcons, true) ? $name : null;
                    }

                    $groups[$g]['customInformations'][$i]['icon'] = $icon;
                }
            }
        }

        $this->experienceArea->customInformations = $groups ?: null;
        $this->experienceArea->save();

        foreach (array_diff($oldIcons, $this->experienceArea->customInformationIcons()) as $unused) {
            $this->deleteImage($unused);
        }
    }

    protected function uploadImage($file, $type): string
    {
        $path = PathConstant::IMAGES_EXPERIENCE_AREA;

        $filename = uniqid() . '.' . $file->getClientOriginalExtension();

        Storage::disk('public')->putFileAs(
            $path,
            $file,
            $filename
        );

        return $filename;
    }

    protected function deleteImage(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        Storage::disk('public')->delete(
            PathConstant::IMAGES_EXPERIENCE_AREA . $filename
        );
    }
}
