<?php

namespace App\Http\Requests;

use App\Enums\PrintJobStatus;
use App\Enums\PrintMaterial;
use App\Enums\PrintPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrintJobRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'model_filename' => ['required', 'string', 'max:255', 'regex:/\.(stl|obj|3mf)$/i'],
            'material' => ['required', Rule::enum(PrintMaterial::class)],
            'color' => ['nullable', 'string', 'max:50'],
            'quantity' => ['sometimes', 'integer', 'between:1,100'],
            'priority' => ['sometimes', Rule::enum(PrintPriority::class)],
            'status' => ['sometimes', Rule::enum(PrintJobStatus::class)],
            'estimated_minutes' => ['nullable', 'integer', 'between:1,100000'],
            'due_at' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
