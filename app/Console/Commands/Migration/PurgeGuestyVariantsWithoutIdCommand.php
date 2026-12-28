<?php

namespace App\Console\Commands\Migration;

use App\Algorithms\Property\PropertyVariantAlgo;
use App\Models\Property\PropertySourceType;
use App\Models\Property\PropertyVariant;
use Illuminate\Console\Command;

class PurgeGuestyVariantsWithoutIdCommand extends Command
{
    protected $signature = 'property-variants:purge-guesty-without-id
        {--dry-run : Only list matching variants, delete nothing}
        {--force : Skip confirmation prompt}';

    protected $description = 'Find and delete PropertyVariants whose sourceType is Guesty but have no guestyId.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $guestySourceId = PropertySourceType::whereRaw('LOWER(name) = ?', ['guesty'])->value('id');
        if (!$guestySourceId) {
            $this->warn('PropertySourceType "Guesty" not found.');
            return self::SUCCESS;
        }

        $variants = PropertyVariant::with('parent')
            ->where('sourceTypeId', $guestySourceId)
            ->where(function ($q) {
                $q->whereNull('guestyId')->orWhere('guestyId', '');
            })
            ->orderBy('id')
            ->get();

        if ($variants->isEmpty()) {
            $this->info('No Guesty PropertyVariants without guestyId found.');
            return self::SUCCESS;
        }

        $this->line('Found ' . $variants->count() . ' Guesty PropertyVariant(s) without guestyId:');
        foreach ($variants as $v) {
            $parent = $v->parent ? "#{$v->parent->id} {$v->parent->nickname}" : '-';
            $this->line(" - #{$v->id} \"{$v->nickname}\" (parent: {$parent})");
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('[dry run] Would delete: ' . $variants->count());
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Delete all ' . $variants->count() . ' variant(s) listed above?')) {
            $this->warn('Cancelled.');
            return self::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;

        foreach ($variants as $v) {
            try {
                (new PropertyVariantAlgo($v))->delete();
                $deleted++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Failed #{$v->id} {$v->nickname}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info("Deleted: {$deleted}" . ($failed ? " | Failed: {$failed}" : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
