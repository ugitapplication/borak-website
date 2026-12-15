<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NavigationItem>
 */
class NavigationItemFactory extends Factory
{
    protected $model = NavigationItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => Str::headline(fake()->unique()->words(2, true)),
            'parent_id' => null,
            'location' => NavigationItem::LOCATION_HEADER,
            'page_id' => Page::factory()->published(),
            'url' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
            'target' => NavigationItem::TARGET_SELF,
        ];
    }

    public function footer(): static
    {
        return $this->state(fn (): array => [
            'location' => NavigationItem::LOCATION_FOOTER,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }

    public function external(?string $url = null): static
    {
        return $this->state(fn (): array => [
            'page_id' => null,
            'url' => $url ?? 'https://example.com/'.Str::slug(fake()->unique()->words(2, true)),
        ]);
    }

    public function forPage(Page $page): static
    {
        return $this->state(fn (): array => [
            'page_id' => $page->getKey(),
            'url' => null,
        ]);
    }

    public function forFile(Media $media): static
    {
        return $this->state(fn (): array => [
            'page_id' => null,
            'media_id' => $media->getKey(),
            'url' => null,
            'target' => NavigationItem::TARGET_BLANK,
        ]);
    }

    public function childOf(NavigationItem $parent): static
    {
        return $this->state(fn (): array => [
            'parent_id' => $parent->getKey(),
            'location' => $parent->location,
        ]);
    }
}
