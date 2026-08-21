<?php

namespace App\Http\Requests;

use App\Enums\PrintJobStatus;
use App\Enums\PrintMaterial;
use App\Enums\PrintPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPrintJobRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(PrintJobStatus::class)],
            'material' => ['sometimes', Rule::enum(PrintMaterial::class)],
            'priority' => ['sometimes', Rule::enum(PrintPriority::class)],
            'search' => ['sometimes', 'string', 'max:120'],
            'sort' => ['sometimes', Rule::in(['created_at', 'updated_at', 'due_at', 'name', 'status'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }
}
