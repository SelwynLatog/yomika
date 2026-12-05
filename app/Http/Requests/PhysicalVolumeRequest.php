<?php

namespace App\Http\Requests;

use App\Enums\LoanStatus;
use App\Enums\VolumeCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PhysicalVolumeRequest extends FormRequest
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
            'volume_number' => ['required', 'integer', 'min:1', 'max:5000'],
            'volume_to' => ['nullable', 'integer', 'gte:volume_number', 'max:5000'],
            'edition' => ['nullable', 'string', 'max:80'],
            'purchase_date' => ['nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'condition' => ['required', Rule::enum(VolumeCondition::class)],
            'loan_status' => ['required', Rule::enum(LoanStatus::class)],
            'counterparty_name' => ['nullable', 'string', 'max:120'],
            'loan_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
