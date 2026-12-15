<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SubmissionFile>
 */
class SubmissionFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'type' => SubmissionFile::TYPE_MANUSCRIPT,
            'version' => 1,
            'path' => 'submissions/'.$this->faker->uuid().'.docx',
            'original_name' => 'manuscrit.docx',
            'size' => $this->faker->numberBetween(1000, 5000000),
        ];
    }
}
