<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();
    }
}
