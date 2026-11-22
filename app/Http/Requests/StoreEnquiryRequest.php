<?php

namespace App\Http\Requests;

use App\Enums\EnquiryPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'purpose' => ['required', 'string', Rule::in(EnquiryPurpose::values())],
            'message' => ['required', 'string', 'max:2000'],
            'source_page' => ['nullable', 'string', 'max:255'],
            'consent' => ['accepted'],
            // Honeypot: a real visitor never fills this field in. A bot that
            // does is rejected without storing anything.
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => 'Please confirm that you agree to be contacted about this enquiry.',
            'website.max' => 'Your enquiry could not be sent. Please try again.',
        ];
    }
}
