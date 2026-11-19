<?php

namespace Tests\Feature\Company;

use App\Enums\LeadershipType;
use App\Enums\PublicationStatus;
use App\Models\CompanyProfile;
use App\Models\Media;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLeadershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_leadership_page_groups_and_orders_only_public_people(): void
    {
        Person::factory()->published()->board()->create([
            'name' => 'Board Second',
            'display_order' => 20,
        ]);
        Person::factory()->published()->board()->create([
            'name' => 'Board First',
            'display_order' => 10,
        ]);
        Person::factory()->published()->executive()->create([
            'name' => 'Executive Person',
            'display_order' => 5,
        ]);
        Person::factory()->published()->create([
            'name' => 'Advisor Person',
            'leadership_type' => LeadershipType::Advisor,
            'display_order' => 1,
        ]);

        Person::factory()->draft()->create(['name' => 'Draft Person']);
        Person::factory()->create([
            'name' => 'Future Person',
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->addDay(),
        ]);
        Person::factory()->published()->create(['name' => 'Deleted Person'])->delete();

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSeeInOrder([
            'Board of Directors',
            'Board First',
            'Board Second',
            'Executive Management',
            'Executive Person',
            'Advisor',
            'Advisor Person',
        ]);

        $response->assertDontSee('Draft Person');
        $response->assertDontSee('Future Person');
        $response->assertDontSee('Deleted Person');

        $response->assertSee('<title>Leadership</title>', false);
        $response->assertSee('<link rel="canonical" href="'.url('/company/leadership').'">', false);
        $response->assertSee('CollectionPage', false);
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_leadership_page_shows_a_controlled_empty_state_without_published_records(): void
    {
        Person::factory()->draft()->create(['name' => 'Draft Leadership Person']);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSee('Leadership profiles are not published yet');
        $response->assertDontSee('Draft Leadership Person');
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_public_portrait_is_lazy_loaded_with_meaningful_alt_text(): void
    {
        $media = Media::factory()->public()->create([
            'alt_text' => 'Portrait of Ayesha Rahman',
            'width' => 800,
            'height' => 600,
        ]);

        Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'photo_media_id' => $media->getKey(),
        ]);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('alt="Portrait of Ayesha Rahman"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false)
            ->assertSee('width="800"', false)
            ->assertSee('height="600"', false);
    }

    public function test_private_portrait_falls_back_to_a_typographic_monogram(): void
    {
        $media = Media::factory()->create([
            'alt_text' => 'Private portrait',
            'visibility' => Media::VISIBILITY_PRIVATE,
        ]);

        Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'photo_media_id' => $media->getKey(),
        ]);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSee('<span class="person-card__monogram" aria-hidden="true">AR</span>', false);
        $response->assertDontSee('/media/'.$media->getKey().'/file', false);
        $response->assertDontSee('Private portrait');
        $response->assertDontSee('alt="Private portrait"', false);
    }

    public function test_company_page_previews_published_leadership_only(): void
    {
        CompanyProfile::factory()->published()->create();

        Person::factory()->published()->create([
            'name' => 'Published Preview Person',
            'display_order' => 1,
        ]);
        Person::factory()->draft()->create([
            'name' => 'Draft Preview Person',
            'display_order' => 2,
        ]);

        $response = $this->get('/company')->assertOk();

        $response->assertSee('Published Preview Person');
        $response->assertDontSee('Draft Preview Person');
        $response->assertSee(route('company.leadership'), false);
    }
}
