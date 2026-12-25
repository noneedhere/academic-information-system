<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkBillRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_type' => ['required', 'in:classroom,grade_level,academic_year,all_students'],
            'classroom_id' => [
                'required_if:target_type,classroom',
                'nullable',
                'integer',
                Rule::exists('classrooms', 'id')->whereNull('deleted_at'),
            ],
            'grade_level' => ['required_if:target_type,grade_level', 'nullable', 'string', 'max:50'],
            'academic_year_id' => [
                'required_if:target_type,academic_year',
                'nullable',
                'integer',
                'exists:academic_years,id',
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'due_date' => ['required', 'date', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'in:paid,unpaid'],
            'skip_duplicates' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'classroom_id.required_if' => 'Please select a classroom.',
            'grade_level.required_if' => 'Please select a grade level.',
            'academic_year_id.required_if' => 'Please select an academic year.',
            'amount.max' => 'The amount is too large.',
        ];
    }
}
