<?php

namespace App\Console\Commands\Migration;

use App\Models\Redirection\Redirection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fills the Redirections of the admin from the SEO redirection mapping
 * (old WordPress path -> URL on the new website):
 *
 *   php artisan redirections:import --dry-run
 *   php artisan redirections:import
 *   php artisan redirections:import --sheet="Main Pages"   (one sheet only, to test)
 *   php artisan redirections:import --permanent            (301 from the file, once the redirects are checked)
 *
 * Every redirect is imported as 302 (temporary), so browsers and Google do not
 * keep it while it is being tested. --permanent uses the status code of the
 * file (301); running it again without the flag sets them back to 302.
 *
 * The source is the full old URL as in the mapping (www and trailing slash,
 * e.g. https://www.thelembongantraveller.com/tandc/), the target a path without a domain and
 * without a trailing slash, so the website adds its own domain. A source that
 * already exists is updated, never duplicated, also when it was stored as a
 * path only by an earlier import. Safe to re-run.
 */
class ImportRedirectionsCommand extends Command
{
    protected $signature = 'redirections:import
        {path? : CSV with name, sourceUrl, targetUrl, statusCode (default: database/migration-data/redirections.csv)}
        {--sheet= : Only the rows of this sheet of the mapping, e.g. "Main Pages" (the name column starts with "Main Pages: ")}
        {--permanent : Use the status code of the file (301) instead of 302}
        {--dry-run : Only show what would change, write nothing}';

    protected $description = 'Import the SEO redirection mapping (old WordPress URL -> new URL) into Redirections.';

    public function handle()
    {
        $path = $this->argument('path') ?: database_path('migration-data/redirections.csv');

        if (!is_file($path) || !($file = fopen($path, 'r'))) {
            $this->error("CSV file not found: {$path}");
            return self::FAILURE;
        }

        $headers = fgetcsv($file) ?: [];

        if ($missing = array_diff(['name', 'sourceUrl', 'targetUrl', 'statusCode'], $headers)) {
            $this->error('Missing column(s): ' . implode(', ', $missing));
            return self::FAILURE;
        }

        $sheet = trim((string) $this->option('sheet'));
        $permanent = (bool) $this->option('permanent');
        $sheets = [];

        $pathOf = fn (string $url) => '/' . trim((string) parse_url($url, PHP_URL_PATH), '/');
        $rows = [];
        $invalid = 0;

        for ($line = 2; ($row = fgetcsv($file)) !== false; $line++) {
            $data = count($row) === count($headers) ? array_map('trim', array_combine($headers, $row)) : null;

            if ($data) {
                $rowSheet = trim(explode(':', $data['name'], 2)[0]);
                $sheets[$rowSheet] = ($sheets[$rowSheet] ?? 0) + 1;

                if ($sheet !== '' && strcasecmp($rowSheet, $sheet) !== 0) {
                    continue;
                }
            }

            $problem = match (true) {
                !$data => 'wrong number of columns',
                $data['name'] === '' || $data['sourceUrl'] === '' || $data['targetUrl'] === '' => 'name, source or target is empty',
                $pathOf($data['sourceUrl']) === $pathOf($data['targetUrl']) => "{$data['sourceUrl']} would redirect to itself",
                !in_array((int) $data['statusCode'], [301, 302], true) => 'status code must be 301 or 302',
                isset($rows[$data['sourceUrl']]) => "{$data['sourceUrl']} is in the file twice",
                default => null,
            };

            if ($problem) {
                $invalid++;
                $this->warn("  • line {$line}: skipped, {$problem}");
                continue;
            }

            $rows[$data['sourceUrl']] = [
                'name' => $data['name'],
                'targetUrl' => $data['targetUrl'],
                'statusCode' => $permanent ? (int) $data['statusCode'] : 302,
            ];
        }

        fclose($file);

        if ($sheet !== '' && !$rows && !$invalid) {
            $this->error("No rows for sheet \"{$sheet}\". Sheets in the file: " . implode(', ', array_map(fn ($name, $count) => "{$name} ({$count})", array_keys($sheets), $sheets)));
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $created = $updated = $unchanged = 0;

        DB::transaction(function () use ($rows, $dryRun, $pathOf, &$created, &$updated, &$unchanged) {
            foreach ($rows as $source => $values) {
                // isActive is only set on new ones: a redirect switched off in the admin stays off
                // an earlier import stored the source as a path only: that row is updated, not duplicated
                $redirection = (Redirection::where('sourceUrl', $source)->first()
                    ?? Redirection::whereIn('sourceUrl', [$pathOf($source), $pathOf($source) . '/'])->first()
                    ?? new Redirection(['isActive' => true]))
                    ->fill(['sourceUrl' => $source] + $values);

                if (!$redirection->isDirty()) {
                    $unchanged++;
                    continue;
                }

                $redirection->exists ? $updated++ : $created++;
                $this->line(($redirection->exists ? '  ~ ' : '  + ') . "{$source} -> {$values['targetUrl']} ({$values['statusCode']})");

                if (!$dryRun) {
                    $redirection->save();
                }
            }
        });

        $this->info(($dryRun ? '[dry run] ' : '') . ($sheet !== '' ? "Sheet {$sheet}: " : '') . ($permanent ? 'status from the file (301)' : 'status 302') . '. ' . "Created: {$created}, updated: {$updated}, unchanged: {$unchanged}, invalid: {$invalid}");

        return $invalid ? self::FAILURE : self::SUCCESS;
    }
}
