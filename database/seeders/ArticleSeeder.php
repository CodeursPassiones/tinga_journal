<?php

namespace Database\Seeders;

use App\Models\Article;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->refuseInProduction();

        Article::factory()->count(0)->create();
    }
}
