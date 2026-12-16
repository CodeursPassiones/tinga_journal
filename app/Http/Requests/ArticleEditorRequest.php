<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\Orcid;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Refonte I (#55) : validation de l'éditeur d'article (admin|manager, routes déjà protégées par `role:`). */
class ArticleEditorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $authors = [];
        foreach ((array) $this->input('authors', []) as $key => $row) {
            if (! is_array($row)) {
                continue;
            }
            $row['orcid'] = Orcid::normalize($row['orcid'] ?? null) ?: null;
            $authors[$key] = $row;
        }
        $this->merge(['authors' => $authors]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:500'],
            'title_en' => ['nullable', 'string', 'max:500'],
            'abstract' => ['nullable', 'string', 'max:20000'],
            'en_abstract' => ['nullable', 'string', 'max:20000'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'discipline_id' => ['nullable', 'integer', 'exists:disciplines,id'],
            'language' => ['nullable', 'in:'.implode(',', array_keys(config('tinga.article_languages', [])))],
            'pages' => ['nullable', 'string', 'max:30'],
            'received_at' => ['nullable', 'date'],
            'accepted_at' => ['nullable', 'date', 'after_or_equal:received_at'],
            'references' => ['nullable', 'string', 'max:50000'],
            'citation' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string', 'max:200000'],
            'issue_id' => ['required', 'integer', 'exists:issues,id'],
            'order_in_issue' => ['nullable', 'integer', 'min:1', 'max:999'],

            'authors' => ['nullable', 'array', 'max:50'],
            'authors.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'authors.*.firstname' => ['nullable', 'string', 'max:100'],
            'authors.*.lastname' => ['nullable', 'string', 'max:100'],
            'authors.*.email' => ['nullable', 'email', 'max:255'],
            'authors.*.affiliation' => ['nullable', 'string', 'max:255'],
            'authors.*.orcid' => ['nullable', 'string', new Orcid()],
            'authors.*.order' => ['nullable', 'integer', 'min:1', 'max:999'],

            'pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.config('tinga.max_file_kb.article_pdf', 20480)],
            'remove_pdf' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est obligatoire.',
            'issue_id.required' => 'Choisissez le numéro de rattachement.',
            'accepted_at.after_or_equal' => 'La date d\'acceptation ne peut pas précéder la date de réception.',
            'authors.*.orcid' => 'L\'identifiant ORCID n\'est pas valide (format attendu : 0000-0002-1825-0097).',
            'authors.*.email.email' => 'Le courriel du co-auteur n\'est pas valide.',
            'pdf.mimes' => 'Le fichier doit être un PDF.',
            'pdf.mimetypes' => 'Le fichier doit être un PDF.',
            'pdf.max' => 'Le PDF dépasse la taille maximale autorisée.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('authors', []) as $key => $row) {
                $hasUser = filled($row['user_id'] ?? null);
                $named = filled($row['firstname'] ?? null) || filled($row['lastname'] ?? null) || filled($row['email'] ?? null);
                if (! $hasUser && $named && (blank($row['firstname'] ?? null) || blank($row['lastname'] ?? null))) {
                    $validator->errors()->add("authors.$key.lastname", 'Prénom et nom sont obligatoires pour un nouveau co-auteur.');
                }
                if (filled($row['orcid'] ?? null)) {
                    $owner = User::where('orcid', $row['orcid'])->first();
                    if ($owner && (! $hasUser || (int) $row['user_id'] !== $owner->id)) {
                        $validator->errors()->add("authors.$key.orcid", 'Cet ORCID appartient déjà à un autre compte : choisissez ce compte dans la liste.');
                    }
                }
            }
        }];
    }
}
