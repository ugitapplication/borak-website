<?php

namespace Tests\Feature\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Models\Page;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\ScheduledPublisher;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulerRepeatedTest extends TestCase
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

    public function test_scheduler_is_idempotent_under_repeated_runs(): void
    {
        // Create a page that's already due for publication
        $page = Page::factory()->scheduled(CarbonImmutable::parse('2026-11-17 04:30:00'))
            ->create(['slug' => 'idempotency-page', 'content' => '<p>Body.</p>']);

        $publisher = new ScheduledPublisher(app(PublicationRecorder::class));

        // First run should publish it
        $result1 = $publisher->run();

        $this->assertSame(1, $result1['pages']['published']);
        $this->assertSame(0, $result1['pages']['failed']);

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);

        $firstEvent = $page->publicationEvents()->firstOrFail();
        $this->assertSame(PublicationEventType::AutoPublished, $firstEvent->event);
        $this->assertNull($firstEvent->changed_by);

        // Second run must not double-publish or emit duplicate events
        $result2 = $publisher->run();

        $this->assertSame(0, $result2['pages']['published']);
        $this->assertSame(0, $result2['pages']['failed']);

        $this->assertEquals(1, $page->publicationEvents()->count());
    }
}
