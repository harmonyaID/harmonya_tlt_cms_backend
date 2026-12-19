<?php

namespace App\Http\Controllers\Public\Redirection;

use App\Http\Controllers\Controller;
use App\Models\Redirection\Redirection;
use Illuminate\Http\Request;

class RedirectionController extends Controller
{
    /**
     * Active redirects for the FE. Without parameters every active redirect is
     * returned; ?sourceUrl=/old-page returns only the redirect of that path.
     */
    public function get(Request $request)
    {
        $redirections = Redirection::query()
            ->where('isActive', true)
            ->when($request->filled('sourceUrl'), fn ($query) => $query->where('sourceUrl', $this->path($request->sourceUrl)))
            ->orderBy('sourceUrl')
            ->getOrPaginate($request);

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
