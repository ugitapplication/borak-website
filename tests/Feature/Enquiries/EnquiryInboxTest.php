<?php

namespace Tests\Feature\Enquiries;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Enquiries\Pages\EditEnquiry;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Models\Enquiry;
use App\Models\SiteSetting;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class EnquiryInboxTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_list_enquiries_in_the_inbox(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        Enquiry::factory()->create(['name' => 'Ayesha Rahman', 'phone' => '+8801712345678']);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->assertOk()
            ->assertSee('Ayesha Rahman');
    }

    public function test_administrator_can_mark_an_enquiry_as_contacted(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $enquiry = Enquiry::factory()->create(['status' => EnquiryStatus::New]);

        $this->actingAs($admin);

        Livewire::test(EditEnquiry::class, ['record' => $enquiry->getKey()])
            ->fillForm(['status' => EnquiryStatus::Contacted->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $enquiry->refresh();

        $this->assertSame(EnquiryStatus::Contacted, $enquiry->status);
        $this->assertSame($admin->getKey(), $enquiry->handled_by);
        $this->assertNotNull($enquiry->handled_at);
    }

    public function test_guest_is_redirected_from_the_enquiry_inbox(): void
    {
        $this->get('/admin/enquiries')->assertRedirectContains('/admin/login');
    }

    public function test_viewer_role_has_no_access_to_enquiries(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/enquiries')->assertForbidden();
    }

    public function test_enquiries_list_warns_when_no_enquiry_email_is_configured(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->assertOk()
            ->assertSee('No enquiry email is configured');
    }

    public function test_enquiries_list_hides_the_warning_when_an_enquiry_email_is_configured(): void
    {
        SiteSetting::factory()->create(['enquiry_email' => 'enquiries@example.test']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->assertOk()
            ->assertDontSee('No enquiry email is configured');
    }

    public function test_enquiries_list_hides_the_warning_when_only_the_primary_email_is_configured(): void
    {
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->assertOk()
            ->assertDontSee('No enquiry email is configured');
    }

    public function test_navigation_badge_counts_new_enquiries(): void
    {
        $this->assertNull(EnquiryResource::getNavigationBadge());

        Enquiry::factory()->create(['status' => EnquiryStatus::New]);
        Enquiry::factory()->create(['status' => EnquiryStatus::New]);
        Enquiry::factory()->create(['status' => EnquiryStatus::Contacted]);

        $this->assertSame('2', EnquiryResource::getNavigationBadge());
        $this->assertSame('2 new enquiries', EnquiryResource::getNavigationBadgeTooltip());
        $this->assertSame('warning', EnquiryResource::getNavigationBadgeColor());
    }
}
