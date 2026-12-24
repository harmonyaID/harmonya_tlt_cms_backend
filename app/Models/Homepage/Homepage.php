<?php

namespace App\Models\Homepage;

use App\Models\BaseModel;
use App\Models\Blog\Blog;
use App\Models\Property\Property;
use App\Models\SEO\ContentSeo;
use App\Parser\Blog\BlogParser;
use App\Parser\Homepage\HomepageParser;
use App\Parser\Property\PropertyParser;
use App\Services\Constant\Storage\PathConstant;
use App\Services\Misc\StorageUrl;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Homepage extends BaseModel
{
    use SoftDeletes;

    protected $table = 'homepages';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    const DELETED_AT = 'deletedAt';

    protected $casts = [
        'value' => 'array',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
        self::DELETED_AT => 'datetime',
    ];

    public $parserClass = HomepageParser::class;

    // Keys within `value` that hold an uploaded file (image/video) name
    public static array $imageKeys = [
        'image',
        'images',
        'thumbnail',
        'video',
        'backgroundVideo',
        'videoThumbnail',
        'mapImage',
        'background',
        'backgroundImage',
        'logo',
        'icon',
    ];

    /*
     |--------------------------------------------------------------------------
     | Relationships
     |-------------------------------------------------------------------------
     */

    public function seo()
    {
        return $this->morphOne(ContentSeo::class, 'contentable', 'contentableType', 'contentableId');
    }

    /*
     |--------------------------------------------------------------------------
     | Scopes
     |-------------------------------------------------------------------------
     */

    public function scopeFilter($query, $request)
    {
        return $query->where(function ($query) use ($request) {

            if ($request->has('locale') && $request->locale) {
                $query->where('locale', $request->locale);
            }
        })->orderBy('id', 'DESC');
    }

    public function scopeLocale($query, $locale)
    {
        return $query->where('locale', $locale);
    }

    /*
     |--------------------------------------------------------------------------
     | Functions
     |-------------------------------------------------------------------------
     */

    public function resolvedValue(): array
    {
        // resolveImages handles image keys; StorageUrl also fixes URLs
        // embedded in rich-text HTML (e.g. <img src="https://dev...">).
        $value = StorageUrl::rewrite($this->resolveImages($this->value ?? []));

        $value = $this->refreshSectionItems(
            $value,
            'properties',
            fn (array $ids) => Property::with(Property::BRIEF_RELATIONS)->whereIn('id', $ids)->get()->keyBy('id'),
            fn ($item) => PropertyParser::brief($item)
        );

        return $this->refreshSectionItems(
            $value,
            'blogs',
            fn (array $ids) => Blog::with(['category', 'tags', 'categories', 'properties', 'affiliates', 'seo'])->whereIn('id', $ids)->get()->keyBy('id'),
            fn ($item) => BlogParser::brief($item)
        );
    }

    /**
     * Any section's `properties` / `blogs` array stores a JSON snapshot from
     * the CMS picker; replace each item with live brief data so updates on
     * the source records are reflected automatically.
     */
    private function refreshSectionItems(array $value, string $itemKey, callable $loader, callable $parser): array
    {
        $allIds = [];
        foreach ($value as $section) {
            $items = is_array($section) ? ($section[$itemKey] ?? null) : null;
            if (!is_array($items) || empty($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (is_array($item) && !empty($item['id'])) {
                    $allIds[] = $item['id'];
                }
            }
        }

        $allIds = array_values(array_unique($allIds));
        if (empty($allIds)) {
            return $value;
        }

        $records = $loader($allIds);

        foreach ($value as $sectionKey => $section) {
            $items = is_array($section) ? ($section[$itemKey] ?? null) : null;
            if (!is_array($items) || empty($items)) {
                continue;
            }

            $value[$sectionKey][$itemKey] = collect($items)
                ->map(function ($item) use ($records, $parser) {
                    $id = is_array($item) ? ($item['id'] ?? null) : null;
                    $record = $id ? $records->get($id) : null;

                    return $record ? $parser($record) : $item;
                })
                ->values()
                ->all();
        }

        return $value;
    }

    public function imageUrl(?string $filename)
    {
        if (!$filename) {
            return null;
        }

        $filename = self::toFilename($filename);

        if (Str::startsWith($filename, ['http://', 'https://'])) {
            return $filename;
        }

        return Storage::disk('public')->url(PathConstant::IMAGES_HOMEPAGE . $filename);
    }

    /**
     * Turn a URL pointing to our own homepage storage (any domain/env) back
     * into a plain filename. External URLs are returned untouched.
     */
    public static function toFilename(string $value): string
    {
        $marker = '/storage/' . PathConstant::IMAGES_HOMEPAGE;

        if (Str::startsWith($value, ['http://', 'https://']) && Str::contains($value, $marker)) {
            return Str::afterLast($value, $marker);
        }

        return $value;
    }

    /**
     * Recursively normalize every image key in a value tree to a filename.
     */
    public static function normalizeImages($data, $key = null)
    {
        if (is_array($data)) {
            $result = [];
            foreach ($data as $k => $v) {
                $result[$k] = self::normalizeImages($v, is_int($k) ? $key : $k);
            }
            return $result;
        }

        if (is_string($data) && $data !== '' && $key && in_array($key, self::$imageKeys, true)) {
            return self::toFilename($data);
        }

        return $data;
    }

    private function resolveImages($data, $key = null)
    {
        if (is_array($data)) {
            $result = [];
            foreach ($data as $k => $v) {
                $result[$k] = $this->resolveImages($v, is_int($k) ? $key : $k);
            }
            return $result;
        }

        if (is_string($data) && $data !== '' && $key && in_array($key, self::$imageKeys, true)) {
            return $this->imageUrl($data);
        }

        return $data;
    }
}

