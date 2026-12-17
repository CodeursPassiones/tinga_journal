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
    public const TYPE_TITLE_PAGE = 'title_page';
    public const TYPE_SUPPLEMENTARY = 'supplementary';

    public const TYPES = [
        self::TYPE_MANUSCRIPT => 'Manuscrit',
        self::TYPE_REVISION => 'Version révisée',
        self::TYPE_LETTER => 'Lettre d\'accompagnement',
        self::TYPE_REPORT => 'Rapport',
        self::TYPE_OTHER => 'Autre',
        self::TYPE_TITLE_PAGE => 'Page de titre',
        self::TYPE_SUPPLEMENTARY => 'Fichier complémentaire',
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

    /** « Version 1 (originale) » / « Version 2 (révisée) » pour les manuscrits ; null pour les autres fichiers. */
    public function versionLabel(): ?string
    {
        if (! in_array($this->type, [self::TYPE_MANUSCRIPT, self::TYPE_REVISION], true)) {
            return null;
        }
        $v = max(1, (int) $this->version);

        return __($v === 1 ? 'Version :n (originale)' : 'Version :n (révisée)', ['n' => $v]);
    }

    /** Taille lisible (« 1,2 Mo »). */
    public function sizeLabel(): string
    {
        $bytes = (int) $this->size;

        return match (true) {
            $bytes >= 1048576 => number_format($bytes / 1048576, 1, ',', ' ').' Mo',
            $bytes >= 1024 => number_format($bytes / 1024, 0, ',', ' ').' Ko',
            default => $bytes.' o',
        };
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
