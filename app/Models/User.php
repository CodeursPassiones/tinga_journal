<?php

namespace App\Models;

use App\Notifications\VerifyEmailAddress;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use App\Traits\InsensitiveLike;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use InsensitiveLike;

    /** Langue des courriels et notifications (refonte J) : `users.locale`, sinon français. */
    public function preferredLocale(): string
    {
        return \App\Support\Locale::forUser($this);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // 'name',
        'email',
        'password',
        'firstname',
        'lastname',
        'address1',
        'address2',
        'country',
        'city',
        'state',
        'username',
        'salutation',
        'bio',
        'phone',
        'gender',
        'birthdate',
        'orcid',
        'institution',
        'status',
        'invited_at',
        'accepted_terms_at',
        'locale',
        'notification_preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'invited_at' => 'datetime',
        'accepted_terms_at' => 'datetime',
        'notification_preferences' => 'array',
    ];
    /**
     * The storage format of the model's date columns.
     *
     * @var string
     */
    // protected $dateFormat = 'Y-m-d H:i:sO';

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function articleUsers(): HasMany
    {
        return $this->hasMany(ArticleUser::class);
    }

    /** Rôles autorisés à se connecter quand le design v2 est actif. */
    public const ESPACE_ROLES = ['admin', 'manager', 'reviewer', 'author'];

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'reviewer_id');
    }

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INVITED = 'invited';
    public const STATUS_PENDING = 'pending';     // inscrit, adresse e-mail pas encore vérifiée
    public const STATUS_SUSPENDED = 'suspended';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Actif',
        self::STATUS_INVITED => 'Invité',
        self::STATUS_PENDING => 'En attente de vérification',
        self::STATUS_SUSPENDED => 'Suspendu',
    ];

    public const ROLE_LABELS = [
        'admin' => 'Rédaction en chef',
        'manager' => 'Gestion',
        'reviewer' => 'Évaluateur',
        'author' => 'Auteur',
    ];

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? (string) $this->status);
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    /** E-mail de vérification d'adresse en français (lien signé). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailAddress());
    }

    public function fullName(): string
    {
        return trim($this->firstname.' '.$this->lastname);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
