<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Models\Amenity;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicProjectDetailTest extends TestCase
{
    use RefreshDatabase;

    private function attachMedia(Project $project, Media $media, string $field, ?int $sortOrder = null): MediaReference
    {
        return MediaReference::query()->create([
            'media_id' => $media->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => $field,
            'sort_order' => $sortOrder ?? 0,
        ]);
    }

    public function test_a_published_project_is_resolved_by_its_slug(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'slug' => 'borak-mehnur',
            'short_description' => 'A residential landmark in Dhaka.',
        ]);

        $this->get('/projects/borak-mehnur')
            ->assertOk()
            // The Gloock word-reveal headline wraps each word in its own
            // mask span, so the name is never one flat string inside
            // the h1: the aria-label carries the full name instead.
            ->assertSee('aria-label="Borak Mehnur"', false)
            ->assertSee('>Borak</span>', false)
            ->assertSee('>Mehnur</span>', false)
            ->assertSee('A residential landmark in Dhaka.')
            ->assertSee($project->publicUrl());
    }

    public function test_draft_deleted_and_missing_projects_return_not_found(): void
    {
        Project::factory()->create(['slug' => 'draft-project']);

        $deleted = Project::factory()->published()->create(['slug' => 'deleted-project']);
        $deleted->delete();

        $this->get('/projects/draft-project')->assertNotFound();
        $this->get('/projects/deleted-project')->assertNotFound();
        $this->get('/projects/does-not-exist')->assertNotFound();
    }

    public function test_scheduled_projects_are_not_publicly_visible(): void
    {
        Project::factory()->published()->create([
            'slug' => 'scheduled-project',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/projects/scheduled-project')->assertNotFound();
    }

    public function test_slugs_outside_the_validated_format_are_rejected(): void
    {
        Project::factory()->published()->create(['slug' => 'valid-slug']);

        $this->get('/projects/Valid_Slug')->assertNotFound();
        $this->get('/projects/valid%20slug')->assertNotFound();
    }

    public function test_gallery_and_floor_plans_keep_their_stored_ordering(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'ordered-project']);

        $firstGallery = Media::factory()->public()->create(['title' => 'Gallery First']);
        $secondGallery = Media::factory()->public()->create(['title' => 'Gallery Second']);

        $firstFloorPlan = Media::factory()->public()->create(['title' => 'Plan First']);
        $secondFloorPlan = Media::factory()->public()->create(['title' => 'Plan Second']);

        $this->attachMedia($project, $secondGallery, Project::MEDIA_FIELD_GALLERY, 20);
        $this->attachMedia($project, $firstGallery, Project::MEDIA_FIELD_GALLERY, 10);

        $this->attachMedia($project, $secondFloorPlan, Project::MEDIA_FIELD_FLOOR_PLANS, 20);
        $this->attachMedia($project, $firstFloorPlan, Project::MEDIA_FIELD_FLOOR_PLANS, 10);

        $this->get('/projects/ordered-project')
            ->assertOk()
            ->assertSeeInOrder(['Gallery First', 'Gallery Second'])
            ->assertSeeInOrder(['Plan First', 'Plan Second']);
    }

    public function test_gallery_is_a_cream_band_with_one_view_all_pill_and_a_feature_tile(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'gallery-project']);

        $firstGallery = Media::factory()->public()->create(['title' => 'Gallery First']);
        $secondGallery = Media::factory()->public()->create(['title' => 'Gallery Second']);

        $this->attachMedia($project, $firstGallery, Project::MEDIA_FIELD_GALLERY, 10);
        $this->attachMedia($project, $secondGallery, Project::MEDIA_FIELD_GALLERY, 20);

        $response = $this->get('/projects/gallery-project')->assertOk();
        $response
            ->assertSee('project-detail__gallery-section', false)
            ->assertSee('>Gallery</p>', false)
            // One pill only: the grey count pill is gone.
            ->assertSee('View all 2 photos', false)
            ->assertDontSee('project-detail__count-pill', false)
            ->assertSee('project-detail__gallery-feature', false);

        // Two photos split the mosaic evenly: both tiles are 2 by 2, so
        // the block is full with no empty cells.
        $this->assertSame(2, substr_count($response->getContent(), 'sm:col-span-2 sm:row-span-2'));
    }

    public function test_small_galleries_fill_their_block(): void
    {
        $onePhoto = Project::factory()->published()->create(['slug' => 'one-photo-project']);
        $onlyPhoto = Media::factory()->public()->create(['title' => 'Only Photo']);
        $this->attachMedia($onePhoto, $onlyPhoto, Project::MEDIA_FIELD_GALLERY, 10);

        $html = $this->get('/projects/one-photo-project')->assertOk()->getContent();

        // One photo takes the whole row.
        $this->assertSame(1, substr_count($html, 'sm:col-span-4 sm:row-span-2'));
        $this->assertSame(0, substr_count($html, 'sm:col-span-2 sm:row-span-2'));

        $threePhotos = Project::factory()->published()->create(['slug' => 'three-photo-project']);
        $firstPhoto = Media::factory()->public()->create(['title' => 'Photo One']);
        $secondPhoto = Media::factory()->public()->create(['title' => 'Photo Two']);
        $thirdPhoto = Media::factory()->public()->create(['title' => 'Photo Three']);
        $this->attachMedia($threePhotos, $firstPhoto, Project::MEDIA_FIELD_GALLERY, 10);
        $this->attachMedia($threePhotos, $secondPhoto, Project::MEDIA_FIELD_GALLERY, 20);
        $this->attachMedia($threePhotos, $thirdPhoto, Project::MEDIA_FIELD_GALLERY, 30);

        $html = $this->get('/projects/three-photo-project')->assertOk()->getContent();

        // Three photos: the feature tile plus two stacked tiles.
        $this->assertSame(1, substr_count($html, 'sm:col-span-2 sm:row-span-2'));
        $this->assertSame(3, substr_count($html, 'sm:col-span-2'));
    }

    public function test_only_public_pdf_documents_are_linked(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'documented-project']);

        $publicBrochure = Media::factory()->public()->document()->create(['title' => 'Public Brochure']);
        $privateDocument = Media::factory()->document()->create(['title' => 'Private Document']);
        $publicImage = Media::factory()->public()->create(['title' => 'Not A Document']);

        $this->attachMedia($project, $publicBrochure, Project::MEDIA_FIELD_BROCHURES);
        $this->attachMedia($project, $privateDocument, Project::MEDIA_FIELD_DOCUMENTS);
        $this->attachMedia($project, $publicImage, Project::MEDIA_FIELD_DOCUMENTS);

        $this->get('/projects/documented-project')
            ->assertOk()
            ->assertSee('Download Brochure')
            ->assertSee(app(MediaUrlResolver::class)->url($publicBrochure), false)
            ->assertDontSee('Public Brochure')
            ->assertDontSee('Private Document')
            ->assertDontSee('Not A Document')
            ->assertDontSee('/media/'.$privateDocument->getKey().'/file', false);
    }

    public function test_private_cover_and_gallery_media_are_never_rendered(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'private-media-project']);

        $privateCover = Media::factory()->create(['title' => 'Secret Cover']);
        $privateGallery = Media::factory()->create(['title' => 'Secret Gallery']);

        $this->attachMedia($project, $privateCover, Project::MEDIA_FIELD_COVER);
        $this->attachMedia($project, $privateGallery, Project::MEDIA_FIELD_GALLERY);

        $this->get('/projects/private-media-project')
            ->assertOk()
            ->assertDontSee('Secret Cover')
            ->assertDontSee('Secret Gallery')
            ->assertDontSee('/media/'.$privateCover->getKey().'/file', false)
            ->assertDontSee('/media/'.$privateGallery->getKey().'/file', false);
    }

    public function test_the_detailed_description_is_sanitised(): void
    {
        Project::factory()->published()->create([
            'slug' => 'sanitised-project',
            'detailed_description' => '<p>Safe paragraph.</p><script>alert("xss")</script><img src="x" onerror="alert(1)">',
        ]);

        $this->get('/projects/sanitised-project')
            ->assertOk()
            ->assertSee('<p>Safe paragraph.</p>', false)
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('onerror', false);
    }

    public function test_related_projects_are_published_same_category_and_exclude_the_current_project(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);
        $otherCategory = ProjectCategory::factory()->create(['slug' => 'commercial']);

        Project::factory()->published()->create([
            'name' => 'Current Residence',
            'slug' => 'current-residence',
            'category_id' => $category->getKey(),
        ]);

        Project::factory()->published()->create([
            'name' => 'Sibling Residence',
            'slug' => 'sibling-residence',
            'category_id' => $category->getKey(),
        ]);

        Project::factory()->create([
            'name' => 'Draft Residence',
            'slug' => 'draft-residence',
            'category_id' => $category->getKey(),
        ]);

        $deleted = Project::factory()->published()->create([
            'name' => 'Deleted Residence',
            'slug' => 'deleted-residence',
            'category_id' => $category->getKey(),
        ]);
        $deleted->delete();

        Project::factory()->published()->create([
            'name' => 'Unrelated Offices',
            'slug' => 'unrelated-offices',
            'category_id' => $otherCategory->getKey(),
        ]);

        $html = $this->get('/projects/current-residence')->assertOk()->getContent();

        $this->assertStringContainsString('You may also like', $html);

        // The prev/next pager below the related section walks the whole
        // published list, so other-category and extra projects do appear
        // on the page — just never inside the related section itself.
        $related = Str::betweenFirst($html, 'related-projects-heading', 'project-detail__pager');

        $this->assertStringContainsString('Sibling Residence', $related);
        $this->assertStringNotContainsString('Draft Residence', $related);
        $this->assertStringNotContainsString('Deleted Residence', $related);
        $this->assertStringNotContainsString('Unrelated Offices', $related);
    }

    public function test_related_projects_are_limited_to_three(): void
    {
        $category = ProjectCategory::factory()->create();

        Project::factory()->published()->create(['slug' => 'primary-project', 'category_id' => $category->getKey()]);

        foreach (range(1, 4) as $index) {
            Project::factory()->published()->create([
                'name' => 'Related Project '.$index,
                'slug' => 'related-project-'.$index,
                'display_order' => $index,
                'category_id' => $category->getKey(),
            ]);
        }

        $html = $this->get('/projects/primary-project')->assertOk()->getContent();

        // Scoped to the related section: the pager below it lists the
        // fourth project as the next project in list order.
        $related = Str::betweenFirst($html, 'related-projects-heading', 'project-detail__pager');

        $this->assertStringContainsString('Related Project 1', $related);
        $this->assertStringContainsString('Related Project 3', $related);
        $this->assertStringNotContainsString('Related Project 4', $related);
    }

    public function test_beat_shows_only_with_a_captioned_admin_chosen_photo(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'beat-project']);

        $galleryFirst = Media::factory()->public()->create(['title' => 'Gallery First']);
        $gallerySecond = Media::factory()->public()->create(['title' => 'Gallery Second']);
        $beatMedia = Media::factory()->public()->create(['title' => 'Rooftop at dusk']);

        $this->attachMedia($project, $galleryFirst, Project::MEDIA_FIELD_GALLERY, 10);
        $this->attachMedia($project, $gallerySecond, Project::MEDIA_FIELD_GALLERY, 20);
        $this->attachMedia($project, $beatMedia, Project::MEDIA_FIELD_BEAT);

        // No caption yet: the beat stays hidden, and the second gallery
        // image is never promoted on its own.
        $html = $this->get('/projects/beat-project')->assertOk()->getContent();

        $this->assertStringNotContainsString('project-detail__beat', $html);

        $project->update(['beat_caption' => 'Rooftop garden at dusk']);

        $html = $this->get('/projects/beat-project')->assertOk()->getContent();

        $this->assertStringContainsString('project-detail__beat', $html);
        $this->assertStringContainsString('Rooftop garden at dusk', $html);
        $this->assertStringContainsString(app(MediaUrlResolver::class)->url($beatMedia, 'medium'), $html);
    }

    public function test_beat_hides_when_its_photo_is_private(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'private-beat-project',
            'beat_caption' => 'A private photo',
        ]);

        $privateBeat = Media::factory()->create(['title' => 'Secret Beat']);
        $this->attachMedia($project, $privateBeat, Project::MEDIA_FIELD_BEAT);

        $this->get('/projects/private-beat-project')
            ->assertOk()
            ->assertDontSee('project-detail__beat', false)
            ->assertDontSee('A private photo')
            ->assertDontSee('/media/'.$privateBeat->getKey().'/file', false);
    }

    public function test_specifications_is_a_cream_band_with_an_eyebrow_and_no_katha_duplicate(): void
    {
        Project::factory()->published()->create([
            'slug' => 'specs-band-project',
            'land_area_value' => 7200,
            'land_area_unit' => LandAreaUnit::Sqft, // 10 katha
            'total_units' => 42,
        ]);

        $html = $this->get('/projects/specs-band-project')->assertOk()->getContent();

        $specs = Str::betweenFirst($html, '<section id="specifications"', '</section>');

        $this->assertStringContainsString('project-detail__specs-band', $specs);
        $this->assertStringContainsString('>Specifications</p>', $specs);
        $this->assertStringContainsString('Built to last', $specs);
        // Land Size lives in At A Glance; its katha conversion must not
        // repeat in Project facts, so it appears nowhere on the page.
        $this->assertStringNotContainsString('Land Area in Katha', $html);
        $this->assertStringNotContainsString('Land Area in Katha', $specs);
    }

    public function test_amenities_is_a_tint_band_with_white_cards(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'amenity-band-project']);

        $amenity = Amenity::factory()->create([
            'name' => 'Swimming Pool',
            'description' => 'Outdoor pool on the roof.',
            'icon' => 'pool',
        ]);
        $project->amenities()->attach($amenity);

        $html = $this->get('/projects/amenity-band-project')->assertOk()->getContent();

        $amenities = Str::betweenFirst($html, '<section id="amenities"', '</section>');

        $this->assertStringContainsString('project-detail__amenities-band', $amenities);
        $this->assertStringContainsString('>Amenities</p>', $amenities);
        $this->assertStringContainsString('project-detail__amenity"', $amenities);
        $this->assertStringContainsString('Outdoor pool on the roof.', $amenities);
    }

    public function test_empty_availability_payment_and_late_sections_render_no_blank_wrapper(): void
    {
        Project::factory()->published()->create([
            'slug' => 'no-late-sections-project',
            'address' => null,
            'city' => null,
            'area' => null,
            'postal_code' => null,
        ]);

        $html = $this->get('/projects/no-late-sections-project')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="available"', $html);
        $this->assertStringNotContainsString('id="payment-plan"', $html);
        $this->assertStringNotContainsString('id="location"', $html);
        // Both section wrappers are the only users of this class pair
        // on the detail page: with nothing to show, neither may render
        // as an empty white band between two coloured bands.
        $this->assertStringNotContainsString('site-container pb-12 md:pb-16', $html);
    }

    public function test_pager_collapses_with_one_neighbour_and_links_all_projects(): void
    {
        Project::factory()->published()->create([
            'name' => 'First Tower', 'slug' => 'pager-first-tower', 'display_order' => 1,
        ]);
        Project::factory()->published()->create([
            'name' => 'Last Tower', 'slug' => 'pager-last-tower', 'display_order' => 2,
        ]);

        $html = $this->get('/projects/pager-first-tower')->assertOk()->getContent();

        $pager = Str::betweenFirst($html, 'project-detail__pager', '</nav>');

        $this->assertStringContainsString('project-detail__pager--single', $html);
        $this->assertStringContainsString('Next project', $pager);
        $this->assertStringNotContainsString('Previous project', $pager);
        $this->assertStringContainsString('All projects', $pager);
        $this->assertStringContainsString('href="'.url('/projects').'"', $pager);
    }

    public function test_project_pages_expose_canonical_open_graph_and_structured_data(): void
    {
        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'slug' => 'borak-mehnur',
            'short_description' => 'A residential landmark in Dhaka.',
            'seo_title' => 'Borak Mehnur Residences',
            'seo_description' => 'Explore Borak Mehnur, a residential development in Dhaka.',
            'address' => '12 Road 5',
            'city' => 'Dhaka',
            'area' => 'Dhanmondi',
        ]);

        $response = $this->get('/projects/borak-mehnur')->assertOk();

        $response
            ->assertSee('<title>Borak Mehnur Residences — BORAK</title>', false)
            ->assertSee('<meta name="description" content="Explore Borak Mehnur, a residential development in Dhaka.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/projects/borak-mehnur').'">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:url" content="'.url('/projects/borak-mehnur').'">', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"Residence"', false)
            ->assertSee('"addressLocality":"Dhaka"', false);
    }

    public function test_canonical_and_open_graph_use_the_cover_image(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'covered-project',
            'canonical_url' => 'https://example.com/canonical-project',
        ]);

        $cover = Media::factory()->public()->create(['alt_text' => 'Tower at dusk']);
        $this->attachMedia($project, $cover, Project::MEDIA_FIELD_COVER);

        $this->get('/projects/covered-project')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://example.com/canonical-project">', false)
            ->assertSee('<meta property="og:image" content="'.url('/storage/'.$cover->path).'">', false)
            ->assertSee('<meta property="og:image:alt" content="Tower at dusk">', false);
    }

    public function test_cover_renders_as_a_scroll_expand_stage_with_facts_below_it(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'slug' => 'expand-hero-project',
            'total_units' => 42,
            'address' => null,
            'area' => 'Gulshan',
            'city' => 'Dhaka',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Residential'])->id,
        ]);

        $cover = Media::factory()->public()->create(['title' => 'Tower at dusk']);
        $this->attachMedia($project, $cover, Project::MEDIA_FIELD_COVER);

        $html = $this->get('/projects/expand-hero-project')->assertOk()->getContent();

        $this->assertStringContainsString('data-hero-expand', $html);
        $this->assertStringContainsString('project-hero-expand__frame', $html);
        // The overlay name is plain text, not a second heading: it repeats
        // the H1's name once the cover is fully open.
        $this->assertStringContainsString('>Borak Mehnur</p>', $html);
        $this->assertStringContainsString(app(MediaUrlResolver::class)->url($cover, 'original'), $html);

        $expandAt = strpos($html, 'data-hero-expand');
        $factsAt = strpos($html, 'project-detail__hero-facts');
        $this->assertNotFalse($expandAt);
        $this->assertNotFalse($factsAt);
        // The facts strip sits below the expand stage, not inside the intro.
        $this->assertLessThan($factsAt, $expandAt);

        // The compact cover intro sits tight above the frame: the header
        // (H1, status, category, location) renders before the track.
        $this->assertStringContainsString('pt-24 pb-6 md:pt-28 md:pb-8', $html);
        $h1At = strpos($html, 'aria-label="Borak Mehnur"');
        $this->assertNotFalse($h1At);
        $this->assertLessThan($expandAt, $h1At);
        $this->assertStringContainsString('Gulshan, Dhaka', $html);

        // Wrapped location lines center too, so a long address reads
        // centered on mobile instead of hanging left.
        $this->assertStringContainsString('<span class="text-center">Gulshan, Dhaka</span>', $html);

        // The expanded caption carries the location kicker plus the
        // status/category chips alongside the name and Enquire.
        $captionAt = strpos($html, 'project-hero-expand__caption');
        $this->assertNotFalse($captionAt);
        $this->assertStringContainsString('<p class="text-xs font-semibold tracking-[0.18em] text-on-dark uppercase" aria-hidden="true">Gulshan, Dhaka</p>', $html);
        $this->assertNotFalse(strpos($html, 'Upcoming', $captionAt));
        $this->assertNotFalse(strpos($html, 'Residential', $captionAt));
        $this->assertStringContainsString('projects-era__btn--solid-light mt-6', $html);

        // The cover intro title block is centered over the frame, demo
        // style: H1, status row, location line and Enquire row all carry
        // the centering classes, while the outer intro wrapper does not
        // (the breadcrumb and back link stay left).
        $this->assertStringContainsString('pt-24 pb-6 md:pt-28 md:pb-8" data-reveal', $html);
        $this->assertStringContainsString('projects-era__hero-title mt-5 font-normal text-balance mx-auto max-w-3xl text-center', $html);
        $this->assertStringContainsString('mt-6 flex flex-wrap items-center gap-3 mx-auto max-w-3xl justify-center', $html);
        $this->assertStringContainsString('mt-5 flex max-w-xl items-start gap-2 text-lg leading-8 text-on-dark-muted mx-auto justify-center', $html);
        $this->assertStringContainsString('mt-8 flex flex-wrap items-center gap-3 mx-auto max-w-3xl justify-center', $html);

        // The old full-bleed parallax cover is gone from the hero.
        $hero = Str::betweenFirst($html, 'data-project-hero', '</section>');
        $this->assertStringNotContainsString('data-parallax', $hero);

        // The rest frame matches the approved demo exactly: 64vmin by
        // 46vmin on desktop, 80vw by 44vmin below 640px — the old
        // near-full-bleed 1100px frame is gone.
        $css = file_get_contents(resource_path('css/design-system/motion.css'));
        $this->assertStringContainsString('calc((100vw - 64vmin) / 2 * (1 - var(--p)))', $css);
        $this->assertStringContainsString('calc((100% - 46vmin - 6%) * (1 - var(--p)))', $css);
        $this->assertStringContainsString('calc(10vw * (1 - var(--p)))', $css);
        $this->assertStringContainsString('calc((100% - 44vmin - 6%) * (1 - var(--p)))', $css);
        $this->assertStringNotContainsString('min(1100px, 92vw)', $css);
    }

    public function test_location_line_does_not_repeat_area_and_city_already_in_the_address(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'slug' => 'expand-hero-dedupe',
            'address' => 'Borak Mehnur, Level 7, 51/B Kemal Ataturk Avenue, Banani, Dhaka-1213',
            'area' => 'Banani',
            'city' => 'Dhaka',
            'postal_code' => '1213',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Residential'])->id,
        ]);

        $cover = Media::factory()->public()->create(['title' => 'Tower at dusk']);
        $this->attachMedia($project, $cover, Project::MEDIA_FIELD_COVER);

        $html = $this->get('/projects/expand-hero-dedupe')->assertOk()->getContent();

        // The address already ends with the area, city and postcode, so
        // the area line is dropped instead of appended a second time.
        $this->assertStringContainsString('Borak Mehnur, Level 7, 51/B Kemal Ataturk Avenue, Banani, Dhaka-1213', $html);
        $this->assertStringNotContainsString('Dhaka-1213 · Banani, Dhaka, 1213', $html);
        $this->assertStringNotContainsString('Banani, Dhaka, 1213', $html);
        // The caption kicker is area + city only, so it still reads cleanly.
        $this->assertStringContainsString('<p class="text-xs font-semibold tracking-[0.18em] text-on-dark uppercase" aria-hidden="true">Banani, Dhaka</p>', $html);
    }

    public function test_without_a_cover_the_hero_is_a_plain_navy_slab_with_no_expand_stage(): void
    {
        Project::factory()->published()->create([
            'name' => 'Borak Mehnur',
            'slug' => 'no-cover-expand-project',
            'total_units' => 42,
        ]);

        $html = $this->get('/projects/no-cover-expand-project')->assertOk()->getContent();

        $this->assertStringContainsString('data-project-hero', $html);
        $this->assertStringContainsString('aria-label="Borak Mehnur"', $html);
        $this->assertStringNotContainsString('data-hero-expand', $html);
        $this->assertStringNotContainsString('project-hero-expand__frame', $html);
        // The facts still render, inside the slab.
        $this->assertStringContainsString('project-detail__hero-facts', $html);
        // The slab keeps its roomy intro padding; the compact cover
        // padding and the expand caption never render without a cover.
        $this->assertStringContainsString('pt-14 pb-10 md:pt-20 md:pb-12', $html);
        $this->assertStringNotContainsString('project-hero-expand__caption', $html);
        // The no-cover intro stays left-aligned: no centering classes on
        // the H1, the status row or the location line.
        $this->assertStringContainsString('projects-era__hero-title mt-5 font-normal text-balance" data-word-reveal', $html);
        $this->assertStringNotContainsString('text-balance mx-auto max-w-3xl text-center', $html);
        $this->assertStringNotContainsString('gap-3 mx-auto max-w-3xl justify-center', $html);
    }
}
