<?php

namespace App\Http\Controllers\Public\Redirection;

use App\Http\Controllers\Controller;
use App\Models\Redirection\Redirection;
use Illuminate\Http\Request;

class RedirectionController extends Controller
{
    /**
     * Active redirects for the FE. Without parameters every active redirect is
     * returned; ?sourceUrl=/old-page (or the full URL, any domain) returns only
     * the redirect of that path.
     */
    public function get(Request $request)
    {
        $query = Redirection::query()->where('isActive', true)->orderBy('sourceUrl');

        // the source is stored as a full URL (or a path): compare the paths only
        $redirections = $request->filled('sourceUrl')
            ? $query->get()->filter(fn ($redirection) => $this->path($redirection->sourceUrl) === $this->path($request->sourceUrl))
            : $query->getOrPaginate($request);

        $parse = fn ($redirection) => [
            'sourceUrl' => $redirection->sourceUrl,
            'targetUrl' => $redirection->targetUrl,
            'statusCode' => $redirection->statusCode,
        ];

        return success(
            method_exists($redirections, 'through') ? $redirections->through($parse)->items() : $redirections->map($parse)->values()->all(),
            pagination: pagination($redirections)
        );
    }

    /** "https://site.com/Old-Page/?a=1" and "old-page/" are stored as "/old-page". */
    private function path(string $url): string
    {
        $path = parse_url(trim($url), PHP_URL_PATH) ?: '/';

        return '/' . trim($path, '/');
    }
}
