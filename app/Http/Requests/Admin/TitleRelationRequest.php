<?php

namespace App\Http\Requests\Admin;

use App\Enums\RelationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TitleRelationRequest extends FormRequest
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
        return [
            'related_title_id' => ['required', 'integer', 'exists:titles,id'],
            'relation_type' => ['required', Rule::enum(RelationType::class)],
        ];
    }
}
