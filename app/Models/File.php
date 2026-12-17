<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class File extends Model
{
    use HasFactory;

    protected $fillable = [
        'mime_type',
        'path',
        'url',
        'name',
        'description',
        'article_id',
        'category_file_id',
        'private_path',
    ];

    public const PRIVATE_DIR = 'articles/pdf';

    /**
     * Enregistre un PDF d'article sur le disque privé (storage/app/articles/pdf) et renvoie
     * les attributs à passer à File::create().
     *
     * `path` et `url` sont NOT NULL : on y garde l'ancienne forme « /storage/files/articles/<nom> »
     * (clé stable, retrouvée par la route de compatibilité web.files.legacy) mais AUCUN fichier
     * n'existe à cet emplacement public ; le vrai fichier est désigné par `private_path`.
     */
    public static function storePrivatePdf(\Illuminate\Http\UploadedFile $upload, string $name): array
    {
        $stored = $upload->storeAs(self::PRIVATE_DIR, $name, 'local');

        return [
            'path' => '/storage/files/articles/'.$name,
            'url' => '/private/'.$stored,
            'private_path' => $stored,
        ];
    }

    /** Chemin relatif sûr de la copie privée, ou null. */
    public function safePrivatePath(): ?string
    {
        $p = (string) $this->private_path;

        return str_starts_with($p, self::PRIVATE_DIR.'/') && ! str_contains($p, '..') ? $p : null;
    }

    /** Supprime la copie privée uniquement (jamais le fichier public d'origine). */
    public function deletePrivateCopy(): void
    {
        if ($p = $this->safePrivatePath()) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($p);
        }
    }

    /** Chemin absolu de l'ancien fichier public d'origine s'il existe (lu par PHP, jamais par URL). */
    public function legacyPublicFullPath(): ?string
    {
        $path = (string) $this->path;
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }
        if (str_starts_with($path, '/storage/')) {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            $relative = substr($path, strlen('/storage/'));
            if ($disk->exists($relative)) {
                return $disk->path($relative);
            }
        }
        $direct = public_path(ltrim($path, '/'));

        return is_file($direct) ? $direct : null;
    }

    /** Visible pour le public seulement si l'article est publié ; admin/manager voient tout. */
    public function isVisibleTo($user): bool
    {
        if ($user && $user->hasAnyRole(['admin', 'manager'])) {
            return true;
        }

        return (bool) ($this->article && $this->article->isPublished());
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function categoryFile(): BelongsTo
    {
        return $this->belongsTo(CategoryFile::class);
    }
}
