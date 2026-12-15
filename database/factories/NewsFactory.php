<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\News>
 */
class NewsFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $title = $this->faker->unique()->sentence(5),
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'category' => $this->faker->randomElement(array_keys(News::CATEGORIES)),
            'excerpt' => $this->faker->sentence(),
            'body' => '<p>'.$this->faker->paragraph().'</p>',
            'status' => News::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ];
    }
}
