<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Submission extends Model
{
    use HasFactory;

    public const STAGE_DRAFT = 'draft';
    public const STAGE_RECEIVED = 'received';
    public const STAGE_IN_REVIEW = 'in_review';
    public const STAGE_REVISIONS = 'revisions';
    public const STAGE_ACCEPTED = 'accepted';
    public const STAGE_REJECTED = 'rejected';
    public const STAGE_PUBLISHED = 'published';
    public const STAGE_WITHDRAWN = 'withdrawn';

    /** Étapes du circuit (code => libellé). `draft` = brouillon d'auteur, hors circuit. */
    public const STAGES = [
        self::STAGE_RECEIVED => 'Reçue',
        self::STAGE_IN_REVIEW => 'En évaluation',
        self::STAGE_REVISIONS => 'Révisions demandées',
        self::STAGE_ACCEPTED => 'Acceptée',
        self::STAGE_REJECTED => 'Refusée',
        self::STAGE_PUBLISHED => 'Publiée',
        self::STAGE_WITHDRAWN => 'Retirée',
    ];

    /** Étapes où le dossier est « en cours » (retards calculables). */
    public const ACTIVE_STAGES = [self::STAGE_RECEIVED, self::STAGE_IN_REVIEW, self::STAGE_REVISIONS, self::STAGE_ACCEPTED];

    /** Transitions autorisées (dans l'ordre logique : pas de Reçue -> Publiée). */
    public const TRANSITIONS = [
        self::STAGE_DRAFT => [self::STAGE_RECEIVED],
        self::STAGE_RECEIVED => [self::STAGE_IN_REVIEW, self::STAGE_REJECTED, self::STAGE_WITHDRAWN],
        self::STAGE_IN_REVIEW => [self::STAGE_REVISIONS, self::STAGE_ACCEPTED, self::STAGE_REJECTED, self::STAGE_WITHDRAWN],
        self::STAGE_REVISIONS => [self::STAGE_IN_REVIEW, self::STAGE_ACCEPTED, self::STAGE_REJECTED, self::STAGE_WITHDRAWN],
        self::STAGE_ACCEPTED => [self::STAGE_PUBLISHED],
        self::STAGE_REJECTED => [],
        self::STAGE_PUBLISHED => [],
        self::STAGE_WITHDRAWN => [],
    ];

    /** Décisions éditoriales. */
    public const DECISION_ACCEPT = 'accept';
    public const DECISION_REVISIONS = 'revisions';
    public const DECISION_REJECT = 'reject';

    public const DECISIONS = [
        self::DECISION_ACCEPT => 'Acceptée',
        self::DECISION_REVISIONS => 'Révisions demandées',
        self::DECISION_REJECT => 'Refusée',
    ];

    /** Déclarations demandées à l'envoi (code => libellé). */
    public const DECLARATIONS = [
        'original' => 'Le texte est original et n\'est pas soumis ailleurs.',
        'anonymized' => 'Le manuscrit est anonymisé pour l\'évaluation en double aveugle.',
        'rights' => 'Je dispose des droits sur tous les éléments du manuscrit.',
        'terms' => 'J\'accepte les conditions d\'utilisation et la politique de confidentialité.',
    ];

    /** Types d'article proposés à la soumission (code => libellé). */
    public const ARTICLE_TYPES = [
        'research' => 'Article de recherche',
        'synthesis' => 'Article de synthèse',
        'book_review' => 'Compte rendu de lecture',
        'other' => 'Autre',
    ];

    /** Langues d'article (code => libellé), configurable dans config/tinga.php. */
    public static function languages(): array
    {
        return (array) config('tinga.article_languages', []);
    }

    protected $table = 'submissions';

    protected $fillable = [
        'matricule',
        'user_id',
        'call_id',
        'discipline_id',
        'language',
        'title',
        'title_en',
        'abstract',
        'abstract_en',
        'keywords',
        'keywords_en',
        'article_type',
        'coauthors',
        'declarations',
        'declarations_at',
        'stage',
        'stage_changed_at',
        'submitted_at',
        'revision_due_at',
        'decision',
        'decided_at',
        'article_id',
    ];

    protected $casts = [
        'coauthors' => 'array',
        'declarations' => 'array',
        'declarations_at' => 'datetime',
        'stage_changed_at' => 'datetime',
        'submitted_at' => 'datetime',
        'revision_due_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function discipline(): BelongsTo
    {
        return $this->belongsTo(Discipline::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(SubmissionEvent::class)->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class);
    }

    /** Tour d'évaluation en cours : 1, puis +1 à chaque version révisée déposée. */
    public function currentRound(): int
    {
        return 1 + $this->events()->reorder()->where('type', 'revisions_submitted')->count();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SubmissionMessage::class);
    }

    /** Soumissions envoyées (donc visibles de la rédaction). */
    public function scopeSent($query)
    {
        return $query->where('stage', '!=', self::STAGE_DRAFT);
    }

    public function scopeAtStage($query, string $stage)
    {
        return $query->where('stage', $stage);
    }

    /** Soumissions dont l'étape dure depuis plus que le délai cible. */
    public function scopeLate($query)
    {
        return $query->whereIn('stage', self::ACTIVE_STAGES)
            ->where('stage_changed_at', '<', now()->subDays((int) config('tinga.workflow.stage_days', 30)));
    }

    public function scopeOwnedBy($query, User|int $user)
    {
        return $query->where('user_id', $user instanceof User ? $user->id : $user);
    }

    public function isDraft(): bool
    {
        return $this->stage === self::STAGE_DRAFT;
    }

    /** Couleur d'étape (classe CSS `tg-st-<couleur>`). */
    public function stageColor(): string
    {
        return match ($this->stage) {
            self::STAGE_RECEIVED => 'blue',
            self::STAGE_IN_REVIEW => 'amber',
            self::STAGE_REVISIONS => 'orange',
            self::STAGE_ACCEPTED, self::STAGE_PUBLISHED => 'green',
            self::STAGE_REJECTED => 'red',
            default => 'grey', // brouillon, retirée
        };
    }

    public function stageLabel(): string
    {
        return __($this->isDraft() ? 'Brouillon' : (self::STAGES[$this->stage] ?? $this->stage));
    }

    public function canTransitionTo(string $stage): bool
    {
        return in_array($stage, self::TRANSITIONS[$this->stage] ?? [], true);
    }

    /** Jours passés à l'étape courante. */
    public function daysInStage(): int
    {
        return (int) ($this->stage_changed_at ?? $this->created_at ?? now())->diffInDays(now());
    }

    /** ok | warn (au-delà de la moitié du délai cible) | late (au-delà du délai). */
    public function delayLevel(): string
    {
        $limit = max(1, (int) config('tinga.workflow.stage_days', 30));
        $days = $this->daysInStage();

        return $days > $limit ? 'late' : ($days > $limit / 2 ? 'warn' : 'ok');
    }
}
