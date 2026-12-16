<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\EventPresenter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAnyRole(['admin', 'manager']);
    }

    /** Les lignes cochées « Retirer » (formulaire sans JavaScript) sont ignorées : elles seront supprimées. */
    protected function prepareForValidation(): void
    {
        foreach (['speakers', 'attachments'] as $key) {
            $rows = $this->input($key);
            if (is_array($rows)) {
                $this->merge([$key => array_filter($rows, fn ($r) => ! (is_array($r) && ! empty($r['remove'])))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(EventPresenter::TYPES)],
            'description' => ['nullable', 'string', 'max:50000'],
            'publication_note' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'image_credit' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'entry' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'registration_url' => ['nullable', 'url', 'max:500', 'regex:#^https?://#i'],
            'status' => ['required', Rule::in([Event::STATUS_DRAFT, Event::STATUS_PUBLISHED])],

            'speakers' => ['nullable', 'array', 'max:50'],
            'speakers.*.name' => ['nullable', 'string', 'max:255', 'required_with:speakers.*.institution,speakers.*.role'],
            'speakers.*.institution' => ['nullable', 'string', 'max:255'],
            'speakers.*.role' => ['nullable', 'string', 'max:255'],

            'attachments' => ['nullable', 'array', 'max:20'],
            'attachments.*.id' => ['nullable', 'integer'],
            'attachments.*.label' => ['nullable', 'string', 'max:255', 'required_with:attachments.*.file,attachments.*.id'],
            'attachments.*.file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'speakers.*.name.required_with' => "Le nom de l'intervenant est obligatoire.",
            'attachments.*.label.required_with' => 'Le libellé de la pièce jointe est obligatoire.',
            'attachments.*.file.mimes' => 'Les pièces jointes doivent être des fichiers PDF.',
            'attachments.*.file.max' => 'Une pièce jointe ne doit pas dépasser 10 Mo.',
            'attachments.*.file.uploaded' => 'Le fichier n’a pas pu être envoyé (10 Mo maximum, PDF).',
            'image.mimes' => 'Le visuel doit être une image JPG, PNG ou WebP.',
            'image.max' => 'Le visuel ne doit pas dépasser 4 Mo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre', 'type' => 'type', 'starts_at' => 'date de début', 'ends_at' => 'date de fin',
            'registration_url' => "lien d'inscription", 'status' => 'statut',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach ((array) $this->input('attachments', []) as $i => $row) {
                $hasLabel = trim((string) ($row['label'] ?? '')) !== '';
                $hasFile = $this->hasFile("attachments.$i.file");
                if ($hasLabel && empty($row['id']) && ! $hasFile) {
                    $v->errors()->add("attachments.$i.file", 'Choisissez un fichier PDF pour la pièce jointe « '.$row['label'].' ».');
                }
            }
        });
    }
}
