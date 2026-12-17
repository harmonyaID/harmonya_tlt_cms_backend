<?php

namespace App\Console\Commands\Migration;

use App\Models\Blog\Blog;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Fills the empty excerpts of blogs with the first words of the blog itself,
 * the way WordPress makes an automatic excerpt ("The first words of the…"):
 *
 *   php artisan blogs:fill-excerpt --dry-run
 *   php artisan blogs:fill-excerpt
 *
 * 22 words is about 130 characters, the length of most excerpts written by hand.
 * Use --words=37 for the length WordPress shows. An excerpt that is already
 * filled is never changed.
 */
class FillBlogExcerptCommand extends Command
{
    protected $signature = 'blogs:fill-excerpt
        {--words=22 : Number of words to take from the start of the blog}
        {--dry-run : Only show the new excerpts, write nothing}';

    protected $description = 'Fill empty blog excerpts with the first words of the blog, like the automatic excerpts of WordPress.';

    public function handle()
    {
        $words = (int) $this->option('words');

        if ($words < 1) {
            $this->error('--words must be 1 or more.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $filled = $kept = 0;
        $noText = [];

        foreach (Blog::orderBy('id')->get() as $blog) {
            if (trim(strip_tags((string) $blog->excerpt)) !== '') {
                $kept++;
                continue;
            }

            $excerpt = Str::words($this->text($blog), $words, '…');

            if ($excerpt === '') {
                $noText[] = "#{$blog->id} {$blog->title}";
                continue;
            }

            if (!$dryRun) {
                $blog->update(['excerpt' => $excerpt]);
            }

            $filled++;
            $this->line(($dryRun ? '  • ' : '  ✓ ') . "#{$blog->id} {$blog->title}");
            $this->line("      {$excerpt}");
        }

        foreach ($noText as $label) {
            $this->warn("  • {$label}: skipped, the blog has no text");
        }

        $this->info(($dryRun ? '[dry run] ' : '') . "Filled: {$filled}, already had an excerpt: {$kept}, without text: " . count($noText));

        return self::SUCCESS;
    }

    /** The readable text of the blog on one line, without its own title in front. */
    private function text(Blog $blog): string
    {
        $html = preg_replace('~<(script|style|figcaption|iframe)\b.*?</\1>|<!--.*?-->~is', ' ', (string) $blog->content);
        $html = preg_replace('~\[/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]~i', ' ', $html); // left-over shortcodes
        $html = preg_replace('~<br\b[^>]*>|</?(?:p|div|h[1-6]|li|ul|ol|tr|td|th|table|section|blockquote|figure)\b[^>]*>~i', ' $0', $html);

        $text = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $title = Str::squish((string) $blog->title);

        // same length, so curly and straight quotes count as equal
        $plain = fn (string $value) => strtr(Str::lower($value), ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-']);

        return $title !== '' && Str::startsWith($plain($text), $plain($title) . ' ')
            ? ltrim(Str::substr($text, Str::length($title)))
            : $text;
    }
}
