<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnquiryReply>
 */
class EnquiryReplyFactory extends Factory
{
    protected $model = EnquiryReply::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'user_id' => User::factory(),
            'subject' => 'Re: New website enquiry',
            'body' => fake()->paragraph(),
            'sent_at' => now(),
            'email_error' => null,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'sent_at' => null,
            'email_error' => 'Connection could not be established with host.',
        ]);
    }
}
