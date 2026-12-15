<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\InsensitiveLike;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use InsensitiveLike;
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

    public function fullName(): string
    {
        return trim($this->firstname.' '.$this->lastname);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
