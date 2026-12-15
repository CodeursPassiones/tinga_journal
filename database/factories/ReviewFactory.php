<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'assignment_id' => ReviewAssignment::factory(),
            'verdict' => Review::VERDICT_FAVORABLE,
            'score' => $this->faker->numberBetween(8, 20),
            'grid' => ['relevance' => 4, 'method' => 4, 'contribution' => 4, 'form' => 4],
            'comment_author' => $this->faker->paragraph(),
            'comment_confidential' => $this->faker->sentence(),
            'submitted_at' => now(),
        ];
    }
}
