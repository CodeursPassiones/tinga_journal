<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Refonte I (#55) : création/modification d'un numéro (admin|manager). Le statut n'est jamais modifiable ici (voir IssuePublisher). */
class IssueEditorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $issue = $this->route('issue');

        return [
            'volume_id' => ['required', 'integer', 'exists:volumes,id'],
            'type' => ['required', Rule::in(array_keys(Issue::TYPES))],
            'number' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'title' => ['required', 'string', 'max:255', Rule::unique('issues', 'title')->ignore($issue instanceof Issue ? $issue->id : null)],
            'description' => ['nullable', 'string', 'max:10000'],
            'director' => ['nullable', 'string', 'max:255'],
            'publication_date' => ['nullable', 'date', 'required_without:published_label'],
            'published_label' => ['nullable', 'string', 'max:100'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('tinga.max_file_kb.issue_cover', 4096)],
            'remove_cover' => ['nullable', 'boolean'],
            'full_pdf' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.config('tinga.max_file_kb.issue_pdf', 61440)],
            'remove_full_pdf' => ['nullable', 'boolean'],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:1', 'max:999'],
            'attach_article_id' => ['nullable', 'integer', 'exists:articles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre du numéro est obligatoire.',
            'title.unique' => 'Un numéro porte déjà ce titre.',
            'publication_date.required_without' => 'Indiquez une date de parution ou un libellé de parution.',
            'cover.image' => 'La couverture doit être une image (JPG, PNG ou WebP).',
            'cover.mimes' => 'La couverture doit être une image (JPG, PNG ou WebP).',
            'cover.max' => 'La couverture dépasse la taille maximale autorisée.',
            'full_pdf.mimes' => 'Le numéro complet doit être un PDF.',
            'full_pdf.mimetypes' => 'Le numéro complet doit être un PDF.',
            'full_pdf.max' => 'Le PDF du numéro dépasse la taille maximale autorisée (60 Mo).',
        ];
    }
}
