<?php

namespace Database\Seeders\Property;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class PropertyExperienceByAreaSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('properties:assign-experiences-by-area', [
            '--only-empty' => true,
        ]);
    }
}
