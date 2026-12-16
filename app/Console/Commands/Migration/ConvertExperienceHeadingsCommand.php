<?php

namespace App\Console\Commands\Migration;

use App\Models\Experience\Experience;
use Illuminate\Console\Command;

class ConvertExperienceHeadingsCommand extends Command
{
    protected $signature = 'experience:headings-to-paragraphs
        {--id=* : Only the Experience(s) with this id}
        {--dry-run : Only show what would change, write nothing}';

    /** Experience name => texts of the headings that were converted before the font weight was added. */
    private const CONVERTED = 'migration-data/experience-converted-headings.json';

    protected $description = 'Turn every heading (<h1> - <h6>) in the Experience descriptions into a paragraph (<p>). Attributes and inner markup (bold, colour, links) are kept, a heading without any becomes bold, and the bold text gets font-weight: 700. Headings converted by an earlier run (database/migration-data/experience-converted-headings.json) get the font weight too.';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $ids = $this->option('id');
        $converted = json_decode(file_get_contents(database_path(self::CONVERTED)), true, flags: JSON_THROW_ON_ERROR);

        $experiences = Experience::query()
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        $updated = 0;
        $total = 0;
        $totalBold = 0;

        foreach ($experiences as $experience) {
            $headings = [];

            $html = preg_replace_callback(
                '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1\s*>/is',
                function ($m) use (&$headings) {
                    // a heading without emphasis or style of its own would read as plain text
                    $isPlain = trim($m[2]) === '' && !preg_match('/<(strong|b|em|i)\b/i', $m[3]);
                    $inner = $isPlain ? '<strong>' . $m[3] . '</strong>' : $m[3];

                    $headings[] = [$m[0], $converted = $this->addFontWeight('<p' . $m[2] . '>' . $inner . '</p>')];

                    return $converted;
                },
                (string) $experience->description
            );

            // headings converted by an earlier run, before the font weight was added
            $bold = [];
            $listed = array_flip(array_map($this->textKey(...), $converted[$experience->name] ?? []));

            if ($html !== null && $listed) {
                $html = preg_replace_callback(
                    '/<p(?:\s[^>]*)?>(?:(?!<\/?p\b).)*<\/p>/is',
                    function ($m) use ($listed, &$bold) {
                        $result = isset($listed[$this->textKey($m[0])]) ? $this->addFontWeight($m[0]) : $m[0];

                        if ($result !== $m[0]) {
                            $bold[] = [$m[0], $result];
                        }

                        return $result;
                    },
                    $html
                );
            }

            if ($html === null) {
                $this->error("#{$experience->id} \"{$experience->name}\": " . preg_last_error_msg());
                return self::FAILURE;
            }

            if (!$headings && !$bold) {
                continue;
            }

            $this->line("#{$experience->id} \"{$experience->name}\" (" . count($headings) . ' heading(s), ' . count($bold) . ' converted earlier)');

            foreach (array_merge($headings, $bold) as [$before, $after]) {
                $this->output->writeln("     - {$before}", \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
                $this->output->writeln("     + {$after}", \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
            }

            if (!$dryRun) {
                $experience->update(['description' => $html]);
            }

            $updated++;
            $total += count($headings);
            $totalBold += count($bold);
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] To do: convert' : 'Done: convert') . " {$total} heading(s) and add the font weight to {$totalBold} heading(s) converted earlier, in {$updated} experience(s)");

        return self::SUCCESS;
    }

    /** Adds font-weight: 700 to every <strong> / <b> that has no font weight yet. */
    private function addFontWeight(string $html): string
    {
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

    /** Text without markup, entities and whitespace, so "What&rsquo;s" equals "What’s". */
    private function textKey(string $html): string
    {
        return preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
