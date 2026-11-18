<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 9999),
            'excerpt' => fake()->sentence(12),
            'content' => '<p>'.fake()->paragraph().'</p>',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'content_version' => 1,
            'template' => null,
            'status' => PageStatus::Draft,
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'published_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function scheduled(?DateTimeInterface $publishedAt = null): static
    {
        return $this->state(fn (): array => [
            'status' => PageStatus::Scheduled,
            'published_at' => $publishedAt ?? now()->addDay(),
        ]);
    }
}
