<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Committee extends Model
{
    use HasFactory;

    public const KEY_REDACTION = 'redaction';
    public const KEY_GESTION = 'gestion';
    public const KEY_SCIENTIFIQUE = 'scientifique';

    public const KEYS = [
        self::KEY_REDACTION => 'Comité de rédaction',
        self::KEY_GESTION => 'Comité de gestion',
        self::KEY_SCIENTIFIQUE => 'Comité scientifique et de lecture',
    ];

    protected $table = 'committees';

    protected $fillable = [
        'key',
        'name',
        'description',
        'position',
    ];

    public function members(): HasMany
    {
        return $this->hasMany(CommitteeMember::class)->orderBy('position');
    }
}
