<?php

namespace Database\Factories;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Models\PopupNotice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PopupNotice>
 */
class PopupNoticeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'label' => null,
            'content_type' => PopupNoticeContentType::Text,
            'body' => '<p>'.fake()->sentence(12).'</p>',
            'image_media_id' => null,
            'pdf_media_id' => null,
            'link_label' => null,
            'link_url' => null,
            'show_on' => PopupNoticeShowOn::Homepage,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function image(): static
    {
        return $this->state(fn (array $attributes): array => [
            'content_type' => PopupNoticeContentType::Image,
            'body' => null,
        ]);
    }

    public function pdf(): static
    {
        return $this->state(fn (array $attributes): array => [
            'content_type' => PopupNoticeContentType::Pdf,
            'body' => null,
        ]);
    }

    public function allPages(): static
    {
        return $this->state(fn (array $attributes): array => [
            'show_on' => PopupNoticeShowOn::AllPages,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
