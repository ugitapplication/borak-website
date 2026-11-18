<?php

namespace Tests\Feature\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageSchedulingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
        Carbon::setTestNow('2026-11-18 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_content_manager_can_schedule_a_page_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Scheduled Story',
                'slug' => 'scheduled-story',
                'excerpt' => 'Coming soon.',
                'content' => '<p>Future body copy.</p>',
                'template' => 'default',
                'status' => PageStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'scheduled-story')->firstOrFail();

        $this->assertSame(PageStatus::Scheduled, $page->status);
        $this->assertSame('2026-11-20 04:30:00', $page->published_at?->utc()->format('Y-m-d H:i:s'));

        $event = $page->publicationEvents()->firstOrFail();

        $this->assertSame(PublicationEventType::Scheduled, $event->event);
        $this->assertSame($manager->getKey(), $event->changed_by);
    }

    public function test_scheduled_page_can_be_rescheduled(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))->create();

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'status' => PageStatus::Scheduled->value,
                'scheduled_for' => '2026-11-21 09:15:00',
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Scheduled, $page->status);
        $this->assertSame('2026-11-21 03:15:00', $page->published_at?->utc()->format('Y-m-d H:i:s'));

        $event = $page->publicationEvents()->firstOrFail();

        $this->assertSame(PublicationEventType::Rescheduled, $event->event);
        $this->assertSame($manager->getKey(), $event->changed_by);
    }

    public function test_cancelling_a_schedule_returns_the_page_to_draft(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))->create();

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('cancel_schedule', $page)
            ->assertHasNoTableActionErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
        $this->assertSame(PublicationEventType::Cancelled, $page->publicationEvents()->firstOrFail()->event);
    }

    public function test_scheduled_page_can_be_published_immediately(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->scheduled(Carbon::parse('2026-11-25 04:30:00'))->create();

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('publish', $page)
            ->assertHasNoTableActionErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('2026-11-18 06:00:00', $page->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(PublicationEventType::Published, $page->publicationEvents()->firstOrFail()->event);
    }

    public function test_editors_cannot_schedule_or_cancel_pages(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $draft = Page::factory()->create();
        $scheduled = Page::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))->create();

        $this->assertFalse($editor->can('schedule', $draft));
        $this->assertFalse($editor->can('cancelSchedule', $scheduled));
        $this->assertFalse($editor->can('publish', $scheduled));
    }

    public function test_scheduling_requires_a_future_datetime(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Past Story',
                'slug' => 'past-story',
                'content' => '<p>Body copy.</p>',
                'template' => 'default',
                'status' => PageStatus::Scheduled->value,
                'scheduled_for' => '2026-11-17 10:30:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['scheduled_for']);

        $this->assertDatabaseMissing('pages', ['slug' => 'past-story']);
    }
}
