<?php

namespace App\Support\Seo;

/**
 * The SEO payload a public view hands to the site layout.
 *
 * This is a plain value object on purpose: controllers build it through
 * SeoService and the layout only reads it, so no controller or view ever
 * assembles meta tags or JSON-LD by hand. `toArray()` keeps the existing
 * `$seo` array contract the layout already understands.
 */
final class SeoData
{
    /**
     * @param  array<int, array<string, mixed>>  $structuredData
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $canonical,
        public readonly string $ogType = 'website',
        public readonly ?string $ogImage = null,
        public readonly ?string $ogImageAlt = null,
        public readonly ?string $robots = null,
        public readonly array $structuredData = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'og_type' => $this->ogType,
            'og_image' => $this->ogImage,
            'og_image_alt' => $this->ogImageAlt,
            'robots' => $this->robots,
            'structured_data' => $this->structuredData,
        ], static fn (mixed $value): bool => $value !== null && $value !== [] && $value !== '');
    }

    public function withRobots(string $robots): self
    {
        return new self(
            $this->title,
            $this->description,
            $this->canonical,
            $this->ogType,
            $this->ogImage,
            $this->ogImageAlt,
            $robots,
            $this->structuredData,
        );
    }
}
