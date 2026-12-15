<?php

namespace Database\Seeders;

use App\Models\Discipline;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class DisciplineSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        // Discipline::factory()->count(2)->create();
    }
}
