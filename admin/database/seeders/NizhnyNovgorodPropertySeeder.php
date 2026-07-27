<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Use RegionalRetailPropertySeeder. Kept for backward-compatible artisan calls.
 */
class NizhnyNovgorodPropertySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RegionalRetailPropertySeeder::class);
    }
}
