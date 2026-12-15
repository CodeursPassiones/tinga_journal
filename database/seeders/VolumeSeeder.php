<?php

namespace Database\Seeders;

use App\Models\Volume;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class VolumeSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        Volume::factory()->count(1)->create();
    }
}
