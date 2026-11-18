<?php

namespace Tests\Feature\Publishing;

use App\Enums\PageStatus;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\ScheduledPublisher;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimezoneBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-18 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_input_is_converted_from_the_publication_timezone_to_utc(): void
    {
        // 20 Nov 2026 10:30 in Asia/Dhaka (UTC+6) is 04:30 UTC.
        $utc = PublicationSchedule::toUtc('2026-11-20 10:30:00');

        $this->assertNotNull($utc);
        $this->assertSame('2026-11-20 04:30:00', $utc->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $utc->timezoneName);
    }

    public function test_stored_utc_is_rendered_back_in_the_publication_timezone(): void
    {
        $stored = CarbonImmutable::parse('2026-11-20 04:30:00', 'UTC');

        $this->assertSame('2026-11-20 10:30:00', PublicationSchedule::toLocalString($stored));
    }

    public function test_content_is_not_published_until_the_utc_boundary_passes(): void
    {
        $page = Page::factory()->scheduled(CarbonImmutable::parse('2026-11-18 06:01:00', 'UTC'))
            ->create(['slug' => 'boundary-page', 'content' => '<p>Body.</p>']);

        $publisher = new ScheduledPublisher(app(PublicationRecorder::class));

        // now() is 06:00:00 UTC; the page is due one minute later.
        $result = $publisher->run();

        $this->assertSame(0, $result['pages']['published']);
        $this->assertSame(PageStatus::Scheduled, $page->fresh()->status);
        $this->get('/boundary-page')->assertNotFound();

        // One minute later the scheduler must publish it.
        Carbon::setTestNow('2026-11-18 06:01:00');

        $result = $publisher->run();

        $this->assertSame(1, $result['pages']['published']);
        $this->assertSame(PageStatus::Published, $page->fresh()->status);
        $this->get('/boundary-page')->assertOk();
    }

    public function test_dhaka_evening_schedule_does_not_publish_a_day_early(): void
    {
        // 21 Nov 2026 00:30 Asia/Dhaka is 20 Nov 2026 18:30 UTC.
        $page = Page::factory()->scheduled(CarbonImmutable::parse('2026-11-20 18:30:00', 'UTC'))
            ->create(['slug' => 'dhaka-evening', 'content' => '<p>Body.</p>']);

        $publisher = new ScheduledPublisher(app(PublicationRecorder::class));

        Carbon::setTestNow('2026-11-20 18:29:00');

        $this->assertSame(0, $publisher->run()['pages']['published']);

        Carbon::setTestNow('2026-11-20 18:30:00');

        $this->assertSame(1, $publisher->run()['pages']['published']);
        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_scheduled_content_is_absent_from_sitemap_and_navigation(): void
    {
        $page = Page::factory()->scheduled(CarbonImmutable::parse('2026-11-20 04:30:00'))
            ->create(['slug' => 'hidden-scheduled-page', 'content' => '<p>Body.</p>']);

        NavigationItem::factory()->forPage($page)->create([
            'label' => 'Hidden Scheduled',
            'sort_order' => 10,
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('hidden-scheduled-page', false);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Hidden Scheduled');
    }

    public function test_due_project_is_published_by_the_scheduler(): void
    {
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->scheduled(CarbonImmutable::parse('2026-11-18 05:00:00'))
            ->for($category, 'category')
            ->create(['slug' => 'due-project']);

        $publisher = new ScheduledPublisher(app(PublicationRecorder::class));

        $this->assertSame(1, $publisher->run()['projects']['published']);
        $this->assertSame('published', $project->fresh()->publication_status->value);
        $this->get('/projects/due-project')->assertOk();
    }
}
