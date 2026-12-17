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
 *
 * The source is a path without a domain and without a trailing slash, the
 * target is the full URL on the live domain. A source that already exists is
 * updated, never duplicated. Safe to re-run.
 */
class ImportRedirectionsCommand extends Command
{
    protected $signature = 'redirections:import
        {path? : CSV with name, sourceUrl, targetUrl, statusCode (default: database/migration-data/redirections.csv)}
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

        $pathOf = fn (string $url) => '/' . trim((string) parse_url($url, PHP_URL_PATH), '/');
        $rows = [];
        $invalid = 0;

        for ($line = 2; ($row = fgetcsv($file)) !== false; $line++) {
            $data = count($row) === count($headers) ? array_map('trim', array_combine($headers, $row)) : null;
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
                'statusCode' => (int) $data['statusCode'],
            ];
        }

        fclose($file);

        $dryRun = (bool) $this->option('dry-run');
        $created = $updated = $unchanged = 0;

        DB::transaction(function () use ($rows, $dryRun, &$created, &$updated, &$unchanged) {
            foreach ($rows as $source => $values) {
                // isActive is only set on new ones: a redirect switched off in the admin stays off
                $redirection = Redirection::firstOrNew(['sourceUrl' => $source], ['isActive' => true])->fill($values);

                if (!$redirection->isDirty()) {
                    $unchanged++;
                    continue;
                }

                $redirection->exists ? $updated++ : $created++;
                $this->line(($redirection->exists ? '  ~ ' : '  + ') . "{$source} -> {$values['targetUrl']}");

                if (!$dryRun) {
                    $redirection->save();
                }
            }
        });

        $this->info(($dryRun ? '[dry run] ' : '') . "Created: {$created}, updated: {$updated}, unchanged: {$unchanged}, invalid: {$invalid}");

        return $invalid ? self::FAILURE : self::SUCCESS;
    }
}
