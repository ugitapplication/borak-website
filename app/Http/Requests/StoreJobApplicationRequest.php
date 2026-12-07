<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:30',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (preg_match_all('/\d/', (string) $value) < 10) {
                        $fail('The phone number must contain at least 10 digits.');
                    }
                },
            ],
            'current_role' => ['nullable', 'string', 'max:100'],
            'current_company' => ['nullable', 'string', 'max:100'],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60', 'multiple_of:0.5'],
            'expected_salary' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'notice_period' => ['nullable', 'string', Rule::in(['Immediate', '1 week', '2 weeks', '1 month', '2 months', '3 months'])],
            'profile_url' => ['nullable', 'url:https', 'max:255'],
            'cover_note' => ['nullable', 'string', 'max:1500'],
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cv.required' => 'Attach your CV to apply.',
            'cv.mimes' => 'The CV must be a PDF or Word document (.pdf, .doc, .docx).',
            'cv.max' => 'The CV must not be larger than 5 MB.',
            'consent.accepted' => 'Please confirm you are happy for Borak to keep your application on file.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cv' => 'CV',
            'profile_url' => 'LinkedIn / portfolio URL',
        ];
    }
}
