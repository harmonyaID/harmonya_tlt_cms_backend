<?php

namespace Database\Seeders\Language;

use App\Models\Language\LanguageGroup;
use App\Services\Constant\Language\LanguageGroupDefaultPath;
use Illuminate\Database\Seeder;

class LanguageGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // No truncate: only missing groups are added, so the existing groups keep
        // their ids (translations point to them) and the seeder can run again safely.
        foreach (collect(LanguageGroupDefaultPath::MAIN_WEBSITE)->values()->unique() as $path) {
            LanguageGroup::firstOrCreate(['path' => $path]);
        }
    }
}
