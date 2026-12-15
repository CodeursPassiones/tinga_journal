<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubmissionFile extends Model
{
    use HasFactory;

    public const TYPE_MANUSCRIPT = 'manuscript';
    public const TYPE_REVISION = 'revision';
    public const TYPE_LETTER = 'letter';
    public const TYPE_REPORT = 'report';
    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_MANUSCRIPT => 'Manuscrit',
        self::TYPE_REVISION => 'Version révisée',
        self::TYPE_LETTER => 'Lettre d\'accompagnement',
        self::TYPE_REPORT => 'Rapport',
        self::TYPE_OTHER => 'Autre',
    ];

    protected $table = 'submission_files';

    protected $fillable = [
        'submission_id',
        'type',
        'version',
        'path',
        'original_name',
        'size',
        'uploaded_by',
    ];

    protected $casts = [
        'size' => 'integer',
        'version' => 'integer',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
