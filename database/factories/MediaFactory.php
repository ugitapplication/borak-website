<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'disk' => 'local',
            'path' => 'media/originals/'.(string) Str::uuid().'.jpg',
            'visibility' => Media::VISIBILITY_PRIVATE,
            'category' => Media::CATEGORY_IMAGE,
            'original_name' => fake()->word().'.jpg',
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'size' => fake()->numberBetween(1024, 1024 * 1024),
            'width' => 800,
            'height' => 600,
            'checksum' => hash('sha256', (string) Str::uuid()),
            'title' => fake()->optional()->sentence(3),
            'alt_text' => fake()->optional()->sentence(4),
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function public(): static
    {
        return $this->state(fn (): array => ['visibility' => Media::VISIBILITY_PUBLIC, 'disk' => 'public']);
    }

    public function document(): static
    {
        return $this->state(fn (): array => [
            'category' => Media::CATEGORY_DOCUMENT,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'path' => 'media/originals/'.(string) Str::uuid().'.pdf',
            'width' => null,
            'height' => null,
            'original_name' => fake()->word().'.pdf',
        ]);
    }

    /**
     * A record already in the trash, deleted the given number of days ago.
     * Written directly rather than through delete(), because model deletion
     * intentionally requires the storage service's one-shot authorization.
     */
    public function trashed(int $daysAgo = 40): static
    {
        return $this->state(fn (): array => [
            'deleted_at' => now()->subDays($daysAgo),
        ]);
    }
}
