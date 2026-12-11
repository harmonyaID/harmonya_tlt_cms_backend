<?php

namespace App\Http\Controllers\Public\Experience;

use App\Http\Controllers\Controller;
use App\Models\Experience\ExperienceArea;
use App\Parser\Experience\ExperienceAreaParser;
use Illuminate\Http\Request;

class ExperienceAreaController extends Controller
{
    public function get(Request $request)
    {
        $areas = ExperienceArea::filter($request)
            ->with('type', 'seo', 'tags')
            ->getOrPaginate($request);

        foreach ($areas as $area) {
            $area->onlyPublicBlogs = true;
        }

        return success(
            ExperienceAreaParser::briefs($areas),
            pagination: pagination($areas)
        );
    }

    public function detail($idOrSlug)
    {
        $area = ExperienceArea::with([
            'type',
            'seo',
            'tags',
        ])
            ->bySlugOrId($idOrSlug)
            ->first();

        if (!$area) {
            errExperienceAreaGet();
        }

        $area->onlyPublicBlogs = true;
        $area->withCardData = true;

        return success(
            ExperienceAreaParser::first($area)
        );
    }
}