<?php

namespace App\Http\Requests;

use App\Enums\ProgressMetric;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgressUpdateRequest extends FormRequest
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
            'metric' => ['required', Rule::enum(ProgressMetric::class)],
            'value' => ['nullable', 'integer', 'min:0'],
            'delta' => ['nullable', 'integer', 'between:-1000,1000'],
        ];
    }
}
