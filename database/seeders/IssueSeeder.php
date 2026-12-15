<?php

namespace Database\Seeders;

use App\Models\Issue;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class IssueSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        Issue::factory()->count(0)->create();
    }
}
