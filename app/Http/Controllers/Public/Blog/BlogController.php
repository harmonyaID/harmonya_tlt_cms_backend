<?php

namespace App\Http\Controllers\Public\Blog;

use App\Http\Controllers\Controller;
use App\Models\Blog\Blog;
use App\Models\Property\Property;
use App\Parser\Blog\BlogParser;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function get(Request $request)
    {
        $request->merge(['isActive' => true, 'visibility' => true]);

        $blogs = Blog::filter($request)->with(['category', 'tags', 'categories', 'properties', 'affiliates'])->reorder('publishedAt', 'desc')->getOrPaginate($request);
        return success(BlogParser::briefs($blogs), pagination: pagination($blogs));
    }

    public function detail($idOrSlug)
    {
        // properties come with the data a card needs (same brief as the property list + price)
        $propertyRelations = array_map(
            fn ($relation) => "properties.$relation",
            [...Property::BRIEF_RELATIONS, 'pricing']
        );

        $blog = Blog::where('isActive', true)->bySlugOrId($idOrSlug)
            ->with(['category', 'tags', 'categories', 'properties', 'affiliates', 'seo', 'acf', ...$propertyRelations])
            ->first();
        if (!$blog) {
            errBlogGet();
        }

        $blog->withCardData = true;

        return success(BlogParser::first($blog));
    }
}
