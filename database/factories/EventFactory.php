<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $title = $this->faker->unique()->sentence(4),
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 99999),
            'type' => $this->faker->randomElement(['Colloque', 'Journée d\'étude', 'Conférence']),
            'description' => '<p>'.$this->faker->paragraph().'</p>',
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(11),
            'location' => $this->faker->city(),
            'status' => Event::STATUS_PUBLISHED,
        ];
    }
}
