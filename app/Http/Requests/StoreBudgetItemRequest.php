<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $projectId = $this->route('project')->getKey();

        return [
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('budget_items')->where('project_id', $projectId),
            ],
            'name' => ['required', 'string', 'max:100'],
            'allocated_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ];
    }
}
