<?php

namespace Database\Factories;

use App\Enums\EnquiryPurpose;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    protected $model = Enquiry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'project_id' => null,
            'purpose' => EnquiryPurpose::Enquire,
            'message' => fake()->paragraph(),
            'source_page' => '/contact',
            'status' => EnquiryStatus::New,
            'ip_address' => '127.0.0.1',
            'user_agent' => null,
            'email_sent_at' => null,
            'email_error' => null,
            'handled_by' => null,
            'handled_at' => null,
        ];
    }
}
