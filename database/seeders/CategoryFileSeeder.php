<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class CategoryFileSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        //
    }
}
