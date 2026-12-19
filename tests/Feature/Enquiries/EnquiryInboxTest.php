<?php

namespace Tests\Feature\Enquiries;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Enquiries\Pages\EditEnquiry;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Mail\EnquiryReplyMail;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\SiteSetting;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

    public function test_administrator_can_change_status_from_the_list_without_opening_edit(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $enquiry = Enquiry::factory()->create(['status' => EnquiryStatus::New]);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->call('updateTableColumnState', 'status', (string) $enquiry->getKey(), EnquiryStatus::Contacted->value)
            ->assertOk();

        $enquiry->refresh();

        $this->assertSame(EnquiryStatus::Contacted, $enquiry->status);
        $this->assertSame($admin->getKey(), $enquiry->handled_by);
        $this->assertNotNull($enquiry->handled_at);
    }

    public function test_administrator_can_reply_from_the_view_page_and_the_reply_is_recorded(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $enquiry = Enquiry::factory()->create([
            'name' => 'Ayesha Rahman',
            'email' => 'ayesha@example.test',
            'status' => EnquiryStatus::New,
        ]);

        $this->actingAs($admin);

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->getKey()])
            ->callAction('reply', data: [
                'subject' => 'Re: New website enquiry',
                'message' => 'Thank you for your enquiry. We will call you tomorrow.',
            ])
            ->assertNotified('Reply sent')
            ->assertSee('Thank you for your enquiry. We will call you tomorrow.');

        Mail::assertSent(EnquiryReplyMail::class, 1);
        Mail::assertSent(EnquiryReplyMail::class, 'ayesha@example.test');

        $enquiry->refresh();

        $this->assertSame(EnquiryStatus::Contacted, $enquiry->status);
        $this->assertSame($admin->getKey(), $enquiry->handled_by);
        $this->assertNotNull($enquiry->handled_at);

        $this->assertDatabaseHas('enquiry_replies', [
            'enquiry_id' => $enquiry->getKey(),
            'user_id' => $admin->getKey(),
            'subject' => 'Re: New website enquiry',
        ]);

        $reply = EnquiryReply::query()->where('enquiry_id', $enquiry->getKey())->firstOrFail();

        $this->assertNotNull($reply->sent_at);
        $this->assertNull($reply->email_error);
    }

    public function test_reply_action_is_disabled_when_the_visitor_gave_no_email(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $enquiry = Enquiry::factory()->create(['email' => null, 'status' => EnquiryStatus::New]);

        $this->actingAs($admin);

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->getKey()])
            ->assertActionDisabled('reply');
    }

    public function test_view_page_shows_a_failed_reply_with_its_error(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $enquiry = Enquiry::factory()->create(['status' => EnquiryStatus::New]);

        EnquiryReply::factory()->failed()->create([
            'enquiry_id' => $enquiry->getKey(),
            'user_id' => $admin->getKey(),
            'body' => 'This reply never left the building.',
        ]);

        $this->actingAs($admin);

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->getKey()])
            ->assertOk()
            ->assertSee('This reply never left the building.')
            ->assertSee('Could not be sent')
            ->assertSee('Connection could not be established with host.');
    }

    public function test_administrator_can_change_status_for_several_enquiries_at_once(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $first = Enquiry::factory()->create(['status' => EnquiryStatus::New]);
        $second = Enquiry::factory()->create(['status' => EnquiryStatus::New]);

        $this->actingAs($admin);

        Livewire::test(ListEnquiries::class)
            ->callTableBulkAction('change_status', [$first, $second], data: ['status' => EnquiryStatus::Closed->value])
            ->assertNotified('Status updated');

        $this->assertSame(EnquiryStatus::Closed, $first->fresh()->status);
        $this->assertSame(EnquiryStatus::Closed, $second->fresh()->status);
        $this->assertSame($admin->getKey(), $first->fresh()->handled_by);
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
