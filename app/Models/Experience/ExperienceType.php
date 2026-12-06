<?php

namespace App\Models\Experience;

use App\Models\BaseModel;
use App\Models\SEO\ContentSeo;
use App\Models\Traits\HasSeoSlugScope;
use App\Parser\Experience\ExperienceTypeParser;
use App\Services\Constant\Storage\PathConstant;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class ExperienceType extends BaseModel
{
    use SoftDeletes;
    use HasSeoSlugScope;

    protected $table = 'experience_types';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    const DELETED_AT = 'deletedAt';

    protected $casts = [
        self::CREATED_AT => 'datetime',
        self::UPDATED_AT => 'datetime',
        self::DELETED_AT => 'datetime',
    ];

    public $parserClass = ExperienceTypeParser::class;

    public function blogs(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Blog\Blog::class, 'experience_type_blog', 'experienceTypeId', 'blogId');
    }

    public function scopeFilter($query, $request)
    {
        return $query->where(function ($query) use ($request) {

            if ($request->has('search') && strlen($request->search) > 1) {
                $query->where('name', 'LIKE', "%$request->search%");
            }

        })->ordered();
    }

    /**
     * By `order` (empty order last), then by id.
     */
    public function scopeOrdered($query)
    {
        return $query->orderByRaw('`order` IS NULL')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC');
    }

    /*
     |--------------------------------------------------------------------------
     | Functions
     |-------------------------------------------------------------------------
     */

    public function featuredImageUrl()
    {
        if (!$this->featuredImage) {
            return null;
        }

        return Storage::disk('public')->url(PathConstant::IMAGES_EXPERIENCE_TYPE . $this->featuredImage);
    }

    public function bannerUrl()
    {
        if (!$this->banner) {
            return null;
        }

        return Storage::disk('public')->url(PathConstant::IMAGES_EXPERIENCE_TYPE . $this->banner);
    }

    public function seo()
    {
        return $this->morphOne(ContentSeo::class, 'contentable', 'contentableType', 'contentableId');
    }
}
