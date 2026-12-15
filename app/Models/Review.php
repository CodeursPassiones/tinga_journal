<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Review extends Model
{
    use HasFactory;

    public const VERDICT_FAVORABLE = 'favorable';
    public const VERDICT_FAVORABLE_RESERVE = 'favorable_reserve';
    public const VERDICT_MINOR = 'minor_revisions';
    public const VERDICT_MAJOR = 'major_revisions';
    public const VERDICT_UNFAVORABLE = 'unfavorable';

    public const VERDICTS = [
        self::VERDICT_FAVORABLE => 'Favorable',
        self::VERDICT_FAVORABLE_RESERVE => 'Favorable sous réserve',
        self::VERDICT_MINOR => 'Révisions mineures',
        self::VERDICT_MAJOR => 'Révisions majeures',
        self::VERDICT_UNFAVORABLE => 'Défavorable',
    ];

    /** Critères de la grille d'évaluation (code => libellé). */
    public const CRITERIA = [
        'relevance' => 'Pertinence',
        'method' => 'Méthode',
        'contribution' => 'Apport',
        'form' => 'Forme',
    ];

    protected $table = 'reviews';

    protected $fillable = [
        'assignment_id',
        'verdict',
        'score',
        'grid',
        'comment_author',
        'comment_confidential',
        'file_path',
        'submitted_at',
    ];

    protected $casts = [
        'grid' => 'array',
        'score' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ReviewAssignment::class, 'assignment_id');
    }
}
