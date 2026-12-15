<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Call>
 */
class CallFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $title = $this->faker->unique()->sentence(4),
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'summary' => $this->faker->sentence(),
            'body' => '<p>'.$this->faker->paragraph().'</p>',
            'theme' => $this->faker->words(3, true),
            'deadline' => now()->addDays(30)->toDateString(),
            'status' => Call::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ];
    }
}
