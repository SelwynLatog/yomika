<?php

namespace App\Http\Requests\Admin;

use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $titleId = $this->route('title')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('titles', 'slug')->ignore($titleId),
            ],
            'alternative_title' => ['nullable', 'string', 'max:255'],
            'media_type' => ['required', Rule::enum(MediaType::class)],
            'synopsis' => ['nullable', 'string', 'max:10000'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'format' => ['nullable', 'string', 'max:50'],
            'publication_status' => ['required', Rule::enum(PublicationStatus::class)],
            'episodes_total' => ['nullable', 'integer', 'min:1'],
            'chapters_total' => ['nullable', 'integer', 'min:1'],
            'volumes_total' => ['nullable', 'integer', 'min:1'],
            'mal_id' => ['nullable', 'integer', 'min:1'],
            'mal_kind' => ['nullable', Rule::enum(MalKind::class)],
            'genres' => ['nullable', 'array'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'creators' => ['nullable', 'array'],
            'creators.*' => ['integer', 'exists:creators,id'],
        ];
    }
}
