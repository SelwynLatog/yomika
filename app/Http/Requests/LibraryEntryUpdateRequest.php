<?php

namespace App\Http\Requests;

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LibraryEntryUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(LibraryStatus::class)],
            'episodes_watched' => ['nullable', 'integer', 'min:0'],
            'chapters_read' => ['nullable', 'integer', 'min:0'],
            'volumes_read' => ['nullable', 'integer', 'min:0'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'is_favorite' => ['nullable', 'boolean'],
            'priority' => ['nullable', Rule::enum(PriorityLevel::class)],
            'started_on' => ['nullable', 'date'],
            'completed_on' => ['nullable', 'date'],
            'tags' => ['nullable', 'string', 'max:500'],
        ];
    }
}
