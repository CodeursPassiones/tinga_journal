<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Submission>
 */
class SubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'language' => 'fr',
            'title' => $this->faker->sentence(6),
            'title_en' => $this->faker->sentence(6),
            'abstract' => $this->faker->paragraph(),
            'abstract_en' => $this->faker->paragraph(),
            'keywords' => 'langue, culture',
            'coauthors' => [],
            'stage' => Submission::STAGE_RECEIVED,
            'stage_changed_at' => now(),
            'submitted_at' => now(),
        ];
    }
}
