<?php

namespace Database\Factories;

use App\Models\{Call, ContactMessage, Committee, CommitteeMember, Document, Event, EventAttachment, EventSpeaker, JournalSetting, News, Review, ReviewAssignment, Submission, SubmissionFile, User};
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => $this->faker->words(3, true),
            'category' => $this->faker->randomElement(array_keys(Document::CATEGORIES)),
            'path' => 'documents/'.$this->faker->uuid().'.pdf',
            'size' => $this->faker->numberBetween(1000, 5000000),
            'position' => 0,
        ];
    }
}
