<?php

namespace App\Console\Commands\Migration;

use App\Models\Experience\Experience;
use Illuminate\Console\Command;

class ConvertExperienceHeadingsCommand extends Command
{
    protected $signature = 'experience:headings-to-paragraphs
        {--id=* : Only the Experience(s) with this id}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Turn every heading (<h1> - <h6>) in the Experience descriptions into a paragraph (<p>). Attributes and inner markup (bold, colour, links) are kept, a heading without any becomes bold.';

    public function handle()
    {
        $dryRun = (bool) $this->option('dry-run');
        $ids = $this->option('id');

        $experiences = Experience::query()
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        $updated = 0;
        $total = 0;

        foreach ($experiences as $experience) {
            $headings = [];

            $html = preg_replace_callback(
                '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1\s*>/is',
                function ($m) use (&$headings) {
                    // a heading without emphasis or style of its own would read as plain text
                    $isPlain = trim($m[2]) === '' && !preg_match('/<(strong|b|em|i)\b/i', $m[3]);
                    $inner = $isPlain ? '<strong>' . $m[3] . '</strong>' : $m[3];

                    $headings[] = [$m[0], $converted = '<p' . $m[2] . '>' . $inner . '</p>'];

                    return $converted;
                },
                (string) $experience->description
            );

            if ($html === null) {
                $this->error("#{$experience->id} \"{$experience->name}\": " . preg_last_error_msg());
                return self::FAILURE;
            }

            if (!$headings) {
                continue;
            }

            $this->line("#{$experience->id} \"{$experience->name}\" (" . count($headings) . ')');

            foreach ($headings as [$before, $after]) {
                $this->output->writeln("     - {$before}", \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
                $this->output->writeln("     + {$after}", \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
            }

            if (!$dryRun) {
                $experience->update(['description' => $html]);
            }

            $updated++;
            $total += count($headings);
        }

        $this->newLine();
        $this->info(($dryRun ? '[dry run] Would convert' : 'Converted') . " {$total} heading(s) in {$updated} experience(s)");

        return self::SUCCESS;
    }
}
