<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventAttachment>
 */
class EventAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'label' => $this->faker->words(3, true),
            'path' => 'events/'.$this->faker->uuid().'.pdf',
            'size' => $this->faker->numberBetween(1000, 5000000),
            'position' => 0,
        ];
    }
}
