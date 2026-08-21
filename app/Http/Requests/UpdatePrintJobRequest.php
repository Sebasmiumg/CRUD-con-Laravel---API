<?php

namespace App\Http\Requests;

use App\Enums\PrintJobStatus;
use App\Enums\PrintMaterial;
use App\Enums\PrintPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrintJobRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'model_filename' => ['sometimes', 'required', 'string', 'max:255', 'regex:/\.(stl|obj|3mf)$/i'],
            'material' => ['sometimes', 'required', Rule::enum(PrintMaterial::class)],
            'color' => ['sometimes', 'nullable', 'string', 'max:50'],
            'quantity' => ['sometimes', 'integer', 'between:1,100'],
            'priority' => ['sometimes', Rule::enum(PrintPriority::class)],
            'status' => ['sometimes', Rule::enum(PrintJobStatus::class)],
            'estimated_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,100000'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'started_at' => ['sometimes', 'nullable', 'date'],
            'completed_at' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
