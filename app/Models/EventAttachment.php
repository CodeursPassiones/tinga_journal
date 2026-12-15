<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventAttachment extends Model
{
    use HasFactory;

    protected $table = 'event_attachments';

    protected $fillable = [
        'event_id',
        'label',
        'path',
        'size',
        'position',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
