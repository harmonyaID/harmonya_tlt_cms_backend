<?php

namespace App\Console\Commands\Migration;

use App\Algorithms\Seo\ContentSeoAlgo;
use App\Models\Blog\Blog;
use App\Models\Boat\Boat;
use App\Models\Experience\Experience;
use App\Models\Experience\ExperienceArea;
use App\Models\Experience\ExperienceType;
use App\Models\Homepage\Homepage;
use App\Models\IslandGuide\IslandGuide;
use App\Models\IslandGuide\IslandGuideArea;
use App\Models\IslandGuide\IslandGuideType;
use App\Models\LembonganArea\LembonganArea;
use App\Models\Offer\Offer;
use App\Models\Page\Page;
use App\Models\Property\Property;
use App\Models\Property\PropertyVariant;
use Illuminate\Console\Command;

class FillMissingSeoCommand extends Command
{
    protected $signature = 'seo:fill-missing
        {--dry-run : Only show what would be filled, write nothing}';

    protected $description = 'Fill empty seo.title (WebsiteInformation title - item title) and seo.slug (except Homepage) across all content models.';

    private const MODELS = [
        Homepage::class,
        Page::class,
        Property::class,
        PropertyVariant::class,
        Experience::class,
        ExperienceType::class,
        ExperienceArea::class,
        Blog::class,
        Offer::class,
        Boat::class,
        IslandGuide::class,
        IslandGuideType::class,
        IslandGuideArea::class,
        LembonganArea::class,
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;

        foreach (self::MODELS as $modelClass) {
            $label = class_basename($modelClass);

            $modelClass::with('seo')->orderBy('id')->chunk(100, function ($items) use ($dryRun, $label, &$updated) {
                foreach ($items as $item) {
                    $seo = $item->seo;
                    $dirty = [];

                    $currentTitle = trim((string) ($seo?->title ?? ''));
                    if ($currentTitle === '') {
                        $defaultTitle = ContentSeoAlgo::defaultTitle($item);
                        if ($defaultTitle !== '') {
                            $dirty['title'] = $defaultTitle;
                        }
                    }

                    $currentSlug = trim((string) ($seo?->slug ?? ''));
                    if ($currentSlug === '' && !($item instanceof Homepage)) {
                        $defaultSlug = ContentSeoAlgo::defaultSlug($item, $seo?->id);
                        if ($defaultSlug !== '') {
                            $dirty['slug'] = $defaultSlug;
                        }
                    }

                    if (!$dirty) {
                        continue;
                    }

                    $updated++;
                    $name = ContentSeoAlgo::itemTitle($item) ?: "#{$item->id}";
                    $this->line(" - {$label} #{$item->id} ({$name}): " . json_encode($dirty, JSON_UNESCAPED_UNICODE));

                    if (!$dryRun) {
                        if ($seo) {
                            $seo->update($dirty);
                        } else {
                            $item->seo()->create($dirty + [
                                'robotIndex' => true,
                                'robotFollow' => true,
                            ]);
                        }
                    }
                }
            });
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] Would update: ' : 'Updated: ') . $updated);

        return self::SUCCESS;
    }
}
