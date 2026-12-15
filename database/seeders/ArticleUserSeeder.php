<?php

namespace Database\Seeders;

use App\Models\ArticleUser;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class ArticleUserSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        ArticleUser::factory()->count(0)->create();
    }
}
