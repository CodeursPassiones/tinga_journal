<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventSpeaker extends Model
{
    use HasFactory;

    protected $table = 'event_speakers';

    protected $fillable = [
        'event_id',
        'name',
        'institution',
        'role',
        'position',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
