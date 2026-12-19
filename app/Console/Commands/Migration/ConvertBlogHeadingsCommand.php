<?php

namespace App\Console\Commands\Migration;

use App\Models\Blog\Blog;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Turns the headings in blogs into bold paragraphs, as
 * experience:headings-to-paragraphs does for Experiences:
 *
 *   php artisan blogs:headings-to-paragraphs --latest=6 --dry-run
 *   php artisan blogs:headings-to-paragraphs --latest=6
 *
 * Without --latest or --id every blog is converted. Importing a blog again
 * brings its headings back; run this command again after an import.
 */
class ConvertBlogHeadingsCommand extends Command
{
    protected $signature = 'blogs:headings-to-paragraphs
        {--latest= : Only this many blogs, the ones added last (not by publish date)}
        {--id=* : Only the blog(s) with this id}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Turn every heading (<h1> - <h6>) in the blogs into a bold paragraph (<p><strong style="font-weight: 700;">).';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $ids = $this->option('id');
        $latest = $this->option('latest');

        if ($latest !== null && (!ctype_digit($latest) || (int) $latest < 1)) {
            $this->error('--latest must be a number of 1 or more.');
            return self::FAILURE;
        }

        $blogs = Blog::query()
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->when(
                $latest,
                fn ($query) => $query->orderByDesc('createdAt')->orderByDesc('id')->limit((int) $latest),
                fn ($query) => $query->orderBy('id')
            )
            ->get();

        $updated = $total = 0;

        foreach ($blogs as $blog) {
            $changes = [];

            $html = preg_replace_callback(
                '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1\s*>/is',
                function ($m) use (&$changes) {
                    $paragraph = '<p' . $m[2] . '>' . $this->bold($m[3]) . '</p>';
                    $changes[] = [$m[0], $paragraph];

                    return $paragraph;
                },
                (string) $blog->content
            );

            if ($html === null) {
                $this->error("#{$blog->id} \"{$blog->title}\": " . preg_last_error_msg());
                return self::FAILURE;
            }

            $this->line("#{$blog->id} \"{$blog->title}\" (" . count($changes) . ' heading(s))');

            if (!$changes) {
                continue;
            }

            foreach ($changes as [$before, $after]) {
                $this->output->writeln("     - {$before}", OutputInterface::OUTPUT_RAW);
                $this->output->writeln("     + {$after}", OutputInterface::OUTPUT_RAW);
            }

            if (!$dryRun) {
                $blog->update(['content' => $html]);
            }

            $updated++;
            $total += count($changes);
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] To do: convert' : 'Done: converted') . " {$total} heading(s) in {$updated} blog(s)");

        return self::SUCCESS;
    }

    /** Makes the whole heading text bold, with font-weight: 700 on every <strong> / <b>. */
    private function bold(string $html): string
    {
        // text that is not inside a <strong> / <b> yet (a heading is bold by itself, a paragraph is not)
        $rest = preg_replace('/<(strong|b)(\s[^>]*)?>.*?<\/\1\s*>/is', '', $html);

        if (preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($rest), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '') {
            $html = '<strong>' . $html . '</strong>';
        }

        return preg_replace_callback('/<(strong|b)(\s[^>]*)?>/i', function ($m) {
            $attributes = $m[2] ?? '';

            if (stripos($attributes, 'font-weight') !== false) {
                return $m[0];
            }

            $attributes = preg_match('/\sstyle="/i', $attributes)
                ? preg_replace('/(\sstyle=")/i', '$1font-weight: 700; ', $attributes, 1)
                : $attributes . ' style="font-weight: 700;"';

            return "<{$m[1]}{$attributes}>";
        }, $html);
    }
}
