<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $projectId = $this->route('project')->getKey();
        $budgetItemId = $this->route('budgetItemId');

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:32',
                Rule::unique('budget_items')
                    ->where('project_id', $projectId)
                    ->ignore($budgetItemId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'allocated_amount' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ];
    }
}
