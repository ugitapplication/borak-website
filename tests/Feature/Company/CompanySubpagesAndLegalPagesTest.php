<?php

namespace Tests\Feature\Company;

use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CompanySubpagesAndLegalPagesTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_draft_company_subpage_returns_404(): void
    {
        Page::factory()->create([
            'slug' => 'message-chairperson',
            'title' => 'Message from the Chairperson',
        ]);

        $this->get('/company/message-chairperson')->assertNotFound();
    }

    public function test_published_company_subpage_returns_200_at_its_company_canonical_url(): void
    {
        Page::factory()->published()->create([
            'slug' => 'message-chairperson',
            'title' => 'Message from the Chairperson',
            'content' => '<p>A verified message from the Chairperson.</p>',
            'canonical_url' => url('/company/message-chairperson'),
        ]);

        $this->get('/company/message-chairperson')
            ->assertOk()
            ->assertSee('Message from the Chairperson')
            ->assertSee('A verified message from the Chairperson')
            ->assertSee('<link rel="canonical" href="'.url('/company/message-chairperson').'">', false);
    }

    public function test_published_business_units_page_returns_200(): void
    {
        Page::factory()->published()->create([
            'slug' => 'business-units',
            'title' => 'Business Units',
            'content' => '<p>Verified business unit information.</p>',
            'canonical_url' => url('/company/business-units'),
        ]);

        $this->get('/company/business-units')->assertOk();
    }

    public function test_draft_legal_page_returns_404_and_published_returns_200(): void
    {
        Page::factory()->create([
            'slug' => 'privacy',
            'title' => 'Privacy Policy',
        ]);

        $this->get('/privacy')->assertNotFound();

        Page::factory()->published()->create([
            'slug' => 'terms',
            'title' => 'Terms of Use',
            'content' => '<p>Verified terms of use.</p>',
        ]);

        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms of Use');
    }

    public function test_sustainability_page_is_served_by_the_catch_all_once_published(): void
    {
        Page::factory()->published()->create([
            'slug' => 'sustainability',
            'title' => 'Sustainability',
            'content' => '<p>Verified sustainability information.</p>',
        ]);

        $this->get('/sustainability')
            ->assertOk()
            ->assertSee('Sustainability');
    }

    public function test_draft_company_subpage_preview_is_noindex_for_authorized_editors(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $page = Page::factory()->create([
            'slug' => 'message-md',
            'title' => 'Message from the Managing Director',
        ]);

        $this->actingAs($editor);

        $this->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('noindex, nofollow', false);
    }
}
