<?php

namespace Database\Seeders;

use App\Models\Journal;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class JournalSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        Journal::factory()->count(1)->create();
    }
}
