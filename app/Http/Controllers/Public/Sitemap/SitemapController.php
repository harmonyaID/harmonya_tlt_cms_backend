<?php

namespace App\Http\Controllers\Public\Sitemap;

use App\Http\Controllers\Controller;
use App\Services\Sitemap\SitemapCrawler;
use App\Services\Sitemap\SitemapManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SitemapController extends Controller
{
    /**
     * Getter: sitemap.xml link + info about the last generate.
     */
    public function get()
    {
        return success(SitemapManager::info());
    }

    /**
     * Content of the scanned sitemap.xml.
     */
    public function xml()
    {
        $disk = Storage::disk(SitemapCrawler::DISK);
        abort_unless($disk->exists(SitemapCrawler::FILE_PATH), 404);

        return response($disk->get(SitemapCrawler::FILE_PATH), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * FE asks for the sitemap to be (re)generated. The scan runs in the background (queue),
     * the response holds the sitemap link right away. The scanned url is always websiteUrl
     * from the website configuration, never from the request.
     */
    public function generate(Request $request)
    {
        $token = config('services.sitemap.token');
        if ($token && !hash_equals((string)$token, (string)$request->header('X-Sitemap-Token'))) {
            error(401, 'Invalid sitemap token');
        }

        if (!SitemapManager::websiteUrl()) {
            error(422, 'Website url belum diisi di website configuration');
        }

        $queued = SitemapManager::queue();

        return success(['queued' => $queued] + SitemapManager::info());
    }
}
