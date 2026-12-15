<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SubmissionMessage>
 */
class SubmissionMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'user_id' => User::factory(),
            'text' => $this->faker->sentence(),
        ];
    }
}
