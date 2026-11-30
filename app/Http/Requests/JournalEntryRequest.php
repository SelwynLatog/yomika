<?php

namespace App\Http\Requests;

use App\Enums\JournalKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalEntryRequest extends FormRequest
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
            'title_id' => ['nullable', 'integer', 'exists:titles,id'],
            'kind' => ['required', Rule::enum(JournalKind::class)],
            'heading' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'contains_spoilers' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'entry_date' => ['required', 'date'],
        ];
    }
}
