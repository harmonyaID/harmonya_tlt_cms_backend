<?php

namespace App\Http\Controllers\Public\Visitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\TrackVisitorRequest;
use App\Models\Blog\Blog;
use App\Models\Property\Property;
use App\Models\Visitor\ContentVisitor;
use App\Services\Visitor\VisitorCountryResolver;
use Illuminate\Http\Request;

class VisitorController extends Controller
{
    const CONTENT_TYPE_MAP = [
        'blog' => Blog::class,
        'property' => Property::class,
    ];
    
    public function track(TrackVisitorRequest $request)
    {
        $modelClass = self::CONTENT_TYPE_MAP[$request->contentType];

        $contentable = $modelClass::find($request->contentId);
        if (!$contentable) {
            error(404, ucfirst($request->contentType) . ' not found');
        }

        if ($request->boolean('acceptCookies', true)) {
            $geo = app(VisitorCountryResolver::class)->resolve($request);

            ContentVisitor::recordVisit(
                $contentable,
                $geo['ipAddress'],
                $request->userAgent(),
                $geo['countryCode'],
                $geo['country']
            );
        }

        return success([
            'uniqueVisitorCount' => $contentable->uniqueVisitorCount(),
        ]);
    }
}
