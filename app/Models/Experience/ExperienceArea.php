<?php

namespace App\Models\Experience;

use App\Models\BaseModel;
use App\Models\Blog\Blog;
use App\Models\Property\Property;
use App\Models\SEO\ContentSeo;
use App\Models\Traits\HasMultiValueFilter;
use App\Models\Traits\HasSeoSlugScope;
use App\Parser\Experience\ExperienceAreaParser;
use App\Services\Constant\Property\PropertyStatus;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ExperienceArea extends BaseModel
{
    use SoftDeletes;
    use HasSeoSlugScope;
    use HasMultiValueFilter;

    protected $table = 'experience_areas';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    const DELETED_AT = 'deletedAt';

    protected $casts = [
        'customInformations' => 'array',
        'experienceSection1Ids' => 'array',
        'experienceSection2Ids' => 'array',
        'propertyIds' => 'array',
        'blogIds' => 'array',
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
        self::DELETED_AT => 'datetime',
    ];

    public $parserClass = ExperienceAreaParser::class;

    public bool $onlyPublicBlogs = false;

    /**
     * Public detail: experiences & properties are returned with the data a card needs
     * (thumbnail / description / tags, cover photo / area / amenities ...), and only
     * properties that are active.
     */
    public bool $withCardData = false;

    public function type(): BelongsTo
    {
        return $this->belongsTo(ExperienceType::class, 'experienceTypeId');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            ExperienceTag::class,
            'experience_area_tag',
            'experienceAreaId',
            'tagId'
        );
    }

    public function getExperienceSection1Data()
    {
        return Experience::whereIn(
            'id',
            $this->experienceSection1Ids ?? []
        )->with($this->withCardData ? ['type.seo', 'tags', 'seo'] : ['type.seo', 'seo'])->get();
    }

    public function getExperienceSection2Data()
    {
        return Experience::whereIn(
            'id',
            $this->experienceSection2Ids ?? []
        )->with($this->withCardData ? ['type.seo', 'tags', 'seo'] : ['type.seo', 'seo'])->get();
    }

    public function getPropertyData()
    {
        return Property::whereIn(
            'id',
            $this->propertyIds ?? []
        )->when($this->withCardData, fn ($q) => $q
            ->where('statusId', PropertyStatus::ACTIVE_ID)
            ->with(Property::BRIEF_RELATIONS))->get();
    }

    public function getBlogData()
    {
        return Blog::whereIn(
            'id',
            $this->blogIds ?? []
        )
            ->when($this->onlyPublicBlogs, fn ($blogs) => $blogs->publiclyListed())
            ->get();
    }

    public function seo()
    {
        return $this->morphOne(
            ContentSeo::class,
            'contentable',
            'contentableType',
            'contentableId'
        );
    }

    public function scopeFilter($query, $request)
    {
        $query->where(function ($query) use ($request) {

            if ($request->has('search') && strlen($request->search) > 1) {
                $query->where(
                    'name',
                    'LIKE',
                    "%$request->search%"
                );
            }

            if ($request->has('experienceTypeId') && $request->experienceTypeId) {
                $query->where(
                    'experienceTypeId',
                    $request->experienceTypeId
                );
            }

            // tagIds=1,2 or tagIds[]=1: areas with any of these tags
            if ($request->has('tagIds') && $request->tagIds) {
                $query->whereHas('tags', fn ($tag) => $tag->whereIn(
                    'experience_tags.id',
                    $this->toValueArray($request->tagIds)
                ));
            }

            // excludeIds=1,2 or excludeIds[]=1: exclude areas with these IDs
            if ($request->has('excludeIds') && $request->excludeIds) {
                $query->whereNotIn(
                    'id',
                    $this->toValueArray($request->excludeIds)
                );
            }
        });

        // isRandom = true: random order (no order by id)
        return $request->boolean('isRandom')
            ? $query->inRandomOrder()
            : $query->orderBy('id', 'ASC');
    }

    /** Nama file icon yang tersimpan di customInformations. */
    public function customInformationIcons(): array
    {
        return collect($this->customInformations ?? [])
            ->flatMap(fn($group) => $group['customInformations'] ?? [])
            ->pluck('icon')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** customInformations dengan icon berupa URL. */
    public function customInformationsWithIconUrl(): ?array
    {
        if ($this->customInformations === null) {
            return null;
        }

        return collect($this->customInformations)->map(function ($group) {
            $group['customInformations'] = collect($group['customInformations'] ?? [])->map(function ($item) {
                $item['icon'] = !empty($item['icon'])
                    ? Storage::disk('public')->url(PathConstant::IMAGES_EXPERIENCE_AREA . $item['icon'])
                    : null;

                return $item;
            })->values()->all();

            return $group;
        })->values()->all();
    }

    public function featuredImageUrl()
    {
        if (!$this->featuredImage) {
            return null;
        }

        return Storage::disk('public')->url(
            PathConstant::IMAGES_EXPERIENCE_AREA . $this->featuredImage
        );
    }

public function mapImageUrl()
{
    if (!$this->mapImage) {
        return null;
    }

    return Storage::disk('public')->url(
        PathConstant::IMAGES_EXPERIENCE_AREA . $this->mapImage
    );
}

    public function bannerUrl()
    {
        if (!$this->banner) {
            return null;
        }

        return Storage::disk('public')->url(
            PathConstant::IMAGES_EXPERIENCE_AREA . $this->banner
        );
    }
}