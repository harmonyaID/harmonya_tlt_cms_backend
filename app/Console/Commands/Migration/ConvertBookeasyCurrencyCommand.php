<?php

namespace App\Console\Commands\Migration;

use App\Models\Property\Property;
use App\Models\Property\PropertySourceType;
use App\Models\Property\PropertyVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Converts the prices of Bookeasy properties and variants from one currency to
 * another at a given rate, e.g. IDR to AUD at 1 AUD = 11,859.80 IDR:
 *
 *   php artisan properties:convert-bookeasy-currency --rate=11859.80 --dry-run
 *   php artisan properties:convert-bookeasy-currency --rate=11859.80
 *
 * Only rows still in --from are converted and then set to --to, so running it
 * again does not convert twice. The amounts (base prices and fees) are divided by
 * the rate and rounded to 2 decimals; the discounts are factors and stay as they are.
 */
class ConvertBookeasyCurrencyCommand extends Command
{
    protected $signature = 'properties:convert-bookeasy-currency
        {--rate= : How many --from make 1 --to, e.g. 11859.80 (IDR per AUD)}
        {--from=IDR : Currency the prices are in now}
        {--to=AUD : Currency to convert to}
        {--dry-run : Only show what would change}
        {--force : Do not ask for confirmation}';

    protected $description = 'Convert Bookeasy property and variant prices to another currency (e.g. IDR to AUD).';

    /** Pricing columns that hold an amount of money. */
    const AMOUNTS = ['weekdayBasePrice', 'weekendBasePrice', 'cleaningFee', 'extraPersonFee', 'securityDepositFee'];

    public function handle()
    {
        $rate = (float) str_replace(',', '', (string) $this->option('rate'));
        $from = strtoupper($this->option('from'));
        $to = strtoupper($this->option('to'));

        if ($rate <= 0) {
            $this->error('Give the rate, e.g. --rate=11859.80 (how many ' . $from . ' make 1 ' . $to . ').');
            return self::FAILURE;
        }

        if ($from === $to) {
            $this->error('--from and --to are the same currency.');
            return self::FAILURE;
        }

        $sourceTypeId = PropertySourceType::whereRaw('LOWER(name) = ?', ['bookeasy'])->value('id');

        if (!$sourceTypeId) {
            $this->error('There is no Bookeasy source type.');
            return self::FAILURE;
        }

        $rows = collect([Property::class, PropertyVariant::class])
            ->flatMap(fn ($model) => $model::where('sourceTypeId', $sourceTypeId)
                ->where('currency', $from)
                ->with('pricing')
                ->orderBy('id')
                ->get());

        if ($rows->isEmpty()) {
            $this->info("No Bookeasy property or variant has its prices in $from.");
            return self::SUCCESS;
        }

        $this->table(
            ['Type', 'ID', 'Name', "Base price $from", "Base price $to", 'Other amounts'],
            $rows->map(fn ($row) => [
                class_basename($row),
                $row->id,
                $row->nickname,
                $this->format($row->pricing?->weekdayBasePrice),
                $this->format($this->convert($row->pricing?->weekdayBasePrice, $rate)),
                $row->pricing
                    ? collect(self::AMOUNTS)->except(0)->filter(fn ($c) => $row->pricing->$c !== null)->count()
                    : 'no pricing',
            ])
        );

        $this->line(sprintf('%d rows, rate 1 %s = %s %s.', $rows->count(), $to, number_format($rate, 2), $from));

        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing changed.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm("Convert these prices from $from to $to?")) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($rows, $rate, $to) {
            foreach ($rows as $row) {
                if ($row->pricing) {
                    $row->pricing->update(collect(self::AMOUNTS)
                        ->mapWithKeys(fn ($c) => [$c => $this->convert($row->pricing->$c, $rate)])
                        ->all());
                }

                $row->update(['currency' => $to]);
            }
        });

        $this->info("Converted {$rows->count()} rows to $to.");

        return self::SUCCESS;
    }

    private function convert($amount, float $rate): ?float
    {
        return $amount === null ? null : round((float) $amount / $rate, 2);
    }

    private function format($amount): string
    {
        return $amount === null ? '-' : number_format((float) $amount, 2);
    }
}
