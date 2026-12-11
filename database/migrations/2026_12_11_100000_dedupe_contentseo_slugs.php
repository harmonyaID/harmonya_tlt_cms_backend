<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Makes every SEO slug unique, the WordPress way: the first owner keeps the
 * slug, the next ones get "-2", "-3", "-4", ... (skipping suffixes already in use).
 *
 * Which row keeps the plain slug: rows whose content still exists (not deleted)
 * go first, then the oldest (lowest id). A canonicalUrl that ends with the old
 * slug (e.g. FRONTEND_URL/stay/{slug}) is moved to the new slug too.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('contentseo')
            ->whereNull('deletedAt')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->groupBy('slug')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('slug');

        foreach ($duplicates as $slug) {
            $rows = DB::table('contentseo')
                ->whereNull('deletedAt')
                ->where('slug', $slug)
                ->orderBy('id')
                ->get(['id', 'slug', 'contentableType', 'contentableId', 'canonicalUrl'])
                ->sortBy(fn ($row) => [$this->ownerExists($row) ? 0 : 1, $row->id])
                ->values();

            // first row keeps the slug
            foreach ($rows->slice(1) as $row) {
                $newSlug = $this->nextFreeSlug($slug);

                $update = ['slug' => $newSlug];

                if ($row->canonicalUrl && str_ends_with(rtrim($row->canonicalUrl, '/'), '/' . $slug)) {
                    $update['canonicalUrl'] = substr(rtrim($row->canonicalUrl, '/'), 0, -strlen($slug)) . $newSlug;
                }

                DB::table('contentseo')->where('id', $row->id)->update($update);

                echo "  contentseo #{$row->id} ({$row->contentableType} #{$row->contentableId}): {$slug} -> {$newSlug}" . PHP_EOL;
            }
        }
    }

    public function down(): void
    {
        // renamed slugs are not restored
    }

    private function nextFreeSlug(string $slug): string
    {
        $n = 2;

        while (DB::table('contentseo')->whereNull('deletedAt')->where('slug', "{$slug}-{$n}")->exists()) {
            $n++;
        }

        return "{$slug}-{$n}";
    }

    /** true when the content that owns this SEO still exists (and is not soft deleted) */
    private function ownerExists(object $row): bool
    {
        if (!class_exists($row->contentableType)) {
            return false;
        }

        try {
            return $row->contentableType::query()->whereKey($row->contentableId)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
};
