<?php

namespace App\Http\Requests;

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LibraryEntryStoreRequest extends FormRequest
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
            'title_id' => ['required', 'integer', 'exists:titles,id'],
            'status' => ['required', Rule::enum(LibraryStatus::class)],
            'priority' => ['nullable', Rule::enum(PriorityLevel::class)],
        ];
    }
}
