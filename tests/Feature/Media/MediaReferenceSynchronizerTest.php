<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\Page;
use App\Support\Media\MediaReferenceSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaReferenceSynchronizerTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_attach_and_media_ids_for_are_consistent(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $mediaA = Media::factory()->create();
        $mediaB = Media::factory()->create();
        $page = Page::factory()->create();

        $synchronizer->attach($page, 'content', [$mediaA->id, $mediaB->id]);

        $this->assertEqualsCanonicalizing(
            [$mediaA->id, $mediaB->id],
            $synchronizer->mediaIdsFor($page, 'content')->all(),
        );
    }

    public function test_attach_is_idempotent(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $media = Media::factory()->create();
        $page = Page::factory()->create();

        $synchronizer->attach($page, 'content', [$media->id]);
        $synchronizer->attach($page, 'content', [$media->id]);

        $this->assertDatabaseCount('media_references', 1);
    }

    public function test_sync_replaces_the_reference_set(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $mediaA = Media::factory()->create();
        $mediaB = Media::factory()->create();
        $mediaC = Media::factory()->create();
        $page = Page::factory()->create();

        $synchronizer->sync($page, 'content', [$mediaA->id, $mediaB->id]);
        $synchronizer->sync($page, 'content', [$mediaB->id, $mediaC->id]);

        $this->assertEqualsCanonicalizing(
            [$mediaB->id, $mediaC->id],
            $synchronizer->mediaIdsFor($page, 'content')->all(),
        );

        $this->assertTrue($synchronizer->hasReferences($mediaB->fresh()));
        $this->assertFalse($synchronizer->hasReferences($mediaA->fresh()));
    }

    public function test_sync_with_an_empty_list_removes_all_field_references(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $media = Media::factory()->create();
        $page = Page::factory()->create();

        $synchronizer->sync($page, 'content', [$media->id]);
        $synchronizer->sync($page, 'content', []);

        $this->assertCount(0, $synchronizer->mediaIdsFor($page, 'content'));
        $this->assertFalse($synchronizer->hasReferences($media->fresh()));
    }

    public function test_sync_only_touches_the_targeted_referenceable_and_field(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $media = Media::factory()->create();
        $pageA = Page::factory()->create();
        $pageB = Page::factory()->create();

        $synchronizer->sync($pageA, 'content', [$media->id]);
        $synchronizer->sync($pageB, 'sidebar', [$media->id]);

        $synchronizer->sync($pageA, 'content', []);

        $this->assertCount(0, $synchronizer->mediaIdsFor($pageA, 'content'));
        $this->assertCount(1, $synchronizer->mediaIdsFor($pageB, 'sidebar'));
        $this->assertTrue($synchronizer->hasReferences($media->fresh()));
    }

    public function test_detach_all_removes_every_reference_of_the_referenceable(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $media = Media::factory()->create();
        $page = Page::factory()->create();

        $synchronizer->attach($page, 'content', [$media->id]);
        $synchronizer->attach($page, 'hero', [$media->id]);

        $synchronizer->detachAll($page);

        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_invalid_ids_are_ignored_safely(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $page = Page::factory()->create();

        $synchronizer->sync($page, 'content', ['not-an-id', '-3', '0']);

        $this->assertCount(0, $synchronizer->mediaIdsFor($page));
    }

    public function test_reference_describes_the_dependent_content(): void
    {
        $synchronizer = app(MediaReferenceSynchronizer::class);
        $media = Media::factory()->create();
        $page = Page::factory()->create(['title' => 'Homepage hero']);

        $synchronizer->attach($page, 'content', [$media->id]);

        $description = $synchronizer->referencedBy($media->fresh())->implode('; ');

        $this->assertStringContainsString('Homepage hero', $description);
        $this->assertStringContainsString('content', $description);
    }
}
