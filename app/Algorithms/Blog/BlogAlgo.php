<?php

namespace App\Algorithms\Blog;

use App\Algorithms\Acf\ContentAcfAlgo;
use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Blog\Blog;
use App\Services\Constant\Activity\ActivityAction;
use App\Services\Constant\Activity\ActivityType;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogAlgo
{
    public function __construct(protected Blog|int|null $blog = null)
    {
        if (is_int($this->blog)) {
            $this->blog = Blog::find($this->blog);

            if (!$this->blog) {
                errBlogGet();
            }
        }
    }

    public function create(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $data = $request->except(
                    'thumbnail',
                    'tagIds',
                    'deleteTagIds',
                    'categoryIds',
                    'deleteCategoryIds',
                    'propertyIds',
                    'deletePropertyIds',
                    'promoBanner',
                    'promoBannerUrl',
                    'deletePromoBanner',
                    'affiliateIds',
                    'deleteAffiliateIds',
                    'deleteThumbnail',
                    'seo',
                    'acf'
                );

                $data['slug'] = Str::slug(
                    $request->slug ?: $request->title
                );

                $data['publishedAt'] =
                    $this->parsePublishedAt($request->publishedAt) ?? now();

                $data['visibility'] = $request->boolean('visibility', true);

                $this->blog = Blog::create($data + created_by());

                if (!$this->blog) {
                    errBlogSave();
                }

                if ($request->filled('deleteCategoryIds')) {
                    $this->blog->categories()->detach((array) $request->deleteCategoryIds);
                }

                if ($request->has('categoryIds')) {
                    $categoryIds = $request->input('categoryIds', []);

                    $this->blog->categories()->sync(
                        is_array($categoryIds) ? $categoryIds : []
                    );
                }

                if ($request->filled('deleteAffiliateIds')) {
                    $this->blog->affiliates()->detach((array) $request->deleteAffiliateIds);
                }

                // affiliateIds sent empty removes every assigned affiliate (multipart/form-data cannot send an empty array)
                if ($request->has('affiliateIds')) {
                    $this->blog->affiliates()->sync((array) ($request->affiliateIds ?: []));
                }

                if ($request->filled('deletePropertyIds')) {
                    $this->blog->properties()->detach((array) $request->deletePropertyIds);
                }

                if ($request->has('propertyIds')) {
                    $propertyIds = $request->input('propertyIds', []);

                    $this->blog->properties()->sync(
                        is_array($propertyIds)
                            ? $this->propertySyncData($propertyIds)
                            : []
                    );
                }

                if (
                    $request->hasFile('thumbnail')
                    && $request->file('thumbnail')->isValid()
                ) {
                    $this->blog->thumbnail =
                        $this->uploadThumbnail($request);

                    $this->blog->save();
                }

                if ($request->filled('deleteTagIds')) {
                    $this->blog->tags()->detach((array) $request->deleteTagIds);
                }

                if ($request->has('tagIds')) {
                    $tagIds = $request->input('tagIds', []);

                    $this->blog->tags()->sync(
                        is_array($tagIds) ? $tagIds : []
                    );
                }

                (new ContentSeoAlgo($this->blog))->save($request);
                (new ContentAcfAlgo($this->blog))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->blog)
                    ->setType(ActivityType::BLOG)
                    ->setAction(ActivityAction::CREATE)
                    ->log("Enter new blog: " . $this->blog->title);
            });

            return success(
                $this->blog->load(
                    'categories',
                    'tags',
                    'affiliates',
                    'properties',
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
                $data = $request->except(
                    'thumbnail',
                    'tagIds',
                    'deleteTagIds',
                    'categoryIds',
                    'deleteCategoryIds',
                    'propertyIds',
                    'deletePropertyIds',
                    'promoBanner',
                    'promoBannerUrl',
                    'deletePromoBanner',
                    'affiliateIds',
                    'deleteAffiliateIds',
                    'deleteThumbnail',
                    'seo',
                    'acf'
                );

                if ($request->has('slug')) {
                    $data['slug'] = Str::slug($request->slug);
                }

                if ($request->has('visibility')) {
                    $data['visibility'] = $request->boolean('visibility');
                }

                $this->blog->update($data);

                if ($request->filled('deleteCategoryIds')) {
                    $this->blog->categories()->detach((array) $request->deleteCategoryIds);
                }

                if ($request->has('categoryIds')) {
                    $categoryIds = $request->input('categoryIds', []);

                    $this->blog->categories()->sync(
                        is_array($categoryIds) ? $categoryIds : []
                    );
                }

                if ($request->filled('deleteAffiliateIds')) {
                    $this->blog->affiliates()->detach((array) $request->deleteAffiliateIds);
                }

                // affiliateIds sent empty removes every assigned affiliate (multipart/form-data cannot send an empty array)
                if ($request->has('affiliateIds')) {
                    $this->blog->affiliates()->sync((array) ($request->affiliateIds ?: []));
                }

                if ($request->filled('deletePropertyIds')) {
                    $this->blog->properties()->detach((array) $request->deletePropertyIds);
                }

                if ($request->has('propertyIds')) {
                    $propertyIds = $request->input('propertyIds', []);

                    $this->blog->properties()->sync(
                        is_array($propertyIds)
                            ? $this->propertySyncData($propertyIds)
                            : []
                    );
                }

                if (
                    $request->hasFile('thumbnail')
                    && $request->file('thumbnail')->isValid()
                ) {
                    $this->blog->thumbnail =
                        $this->uploadThumbnail($request);

                    $this->blog->save();
                }

                if ($request->boolean('deleteThumbnail')) {
                    $dirPath =
                        PathConstant::IMAGES_BLOG_STORAGE_PUBLIC_PATH();

                    if (
                        $this->blog->thumbnail
                        && file_exists($dirPath . $this->blog->thumbnail)
                    ) {
                        unlink(
                            $dirPath . $this->blog->thumbnail
                        );
                    }

                    $this->blog->thumbnail = null;
                    $this->blog->save();
                }

                if ($request->filled('deleteTagIds')) {
                    $this->blog->tags()->detach((array) $request->deleteTagIds);
                }

                if ($request->has('tagIds')) {
                    $tagIds = $request->input('tagIds', []);

                    $this->blog->tags()->sync(
                        is_array($tagIds) ? $tagIds : []
                    );
                }

                (new ContentSeoAlgo($this->blog))->save($request);
                (new ContentAcfAlgo($this->blog))->save($request);

                activity()->setCausedBy()
                    ->setReference($this->blog)
                    ->setType(ActivityType::BLOG)
                    ->setAction(ActivityAction::UPDATE)
                    ->log("Update blog: " . $this->blog->title);
            });

            return success(
                $this->blog->load(
                    'categories',
                    'tags',
                    'affiliates',
                    'properties',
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
                $dirPath =
                    PathConstant::IMAGES_BLOG_STORAGE_PUBLIC_PATH();

                if (
                    $this->blog->thumbnail
                    && file_exists($dirPath . $this->blog->thumbnail)
                ) {
                    unlink(
                        $dirPath . $this->blog->thumbnail
                    );
                }

                $this->blog->categories()->detach();
                $this->blog->tags()->detach();
                $this->blog->properties()->detach();

                $this->deletePromoBanner();

                if ($this->blog->seo) {
                    $this->blog->seo()->delete();
                }

                if (!$this->blog->delete()) {
                    errBlogDelete();
                }

                activity()->setCausedBy()
                    ->setReference($this->blog)
                    ->setType(ActivityType::BLOG)
                    ->setAction(ActivityAction::DELETE)
                    ->log("Delete blog: " . $this->blog->title);
            });

            return success();
        } catch (\Error $error) {
            exception($error);
        }
    }

    private function propertySyncData(array $propertyIds): array
    {
        return collect($propertyIds)
            ->values()
            ->mapWithKeys(
                fn($propertyId, $index) => [
                    $propertyId => [
                        'order' => $index,
                    ],
                ]
            )
            ->all();
    }

    private function deletePromoBanner(): void
    {
        $dirPath =
            PathConstant::IMAGES_BLOG_STORAGE_PUBLIC_PATH();

        if (
            $this->blog->promoBanner
            && file_exists($dirPath . $this->blog->promoBanner)
        ) {
            unlink(
                $dirPath . $this->blog->promoBanner
            );
        }

        $this->blog->promoBanner = null;
        $this->blog->save();
    }

    private function parsePublishedAt(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::createFromFormat('d/m/Y H:i', $value);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function uploadThumbnail(Request $request)
    {
        $image = $request->file('thumbnail');

        $dirPath =
            PathConstant::IMAGES_BLOG_STORAGE_PUBLIC_PATH();

        if (!file_exists($dirPath)) {
            mkdir($dirPath, 0777, true);
        }

        if (
            $this->blog->thumbnail
            && file_exists($dirPath . $this->blog->thumbnail)
        ) {
            unlink($dirPath . $this->blog->thumbnail);
        }

        $filename = filename(
            $image,
            $this->blog->title
        );

        $image->move($dirPath, $filename);

        return $filename;
    }
}
