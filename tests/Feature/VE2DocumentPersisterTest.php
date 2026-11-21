<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Page;
use App\Support\Blocks\BlockRegistry;
use App\Support\Documents\PageDocumentPersister;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class VE2DocumentPersisterTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    private function actorId(): int
    {
        return $this->userWithRole(Roles::EDITOR)->getKey();
    }

    private function persister(): PageDocumentPersister
    {
        return new PageDocumentPersister(
            app(BlockRegistry::class),
            app(MediaReferenceSynchronizer::class),
        );
    }

    private function makePage(string $slug): Page
    {
        return Page::factory()->create(['content_type' => Page::CONTENT_TYPE_BLOCKS, 'slug' => $slug]);
    }

    private function row(string $uuid, ?string $parentUuid = null): array
    {
        return [
            'uuid' => $uuid,
            'parent_uuid' => $parentUuid,
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['heading' => 'Test', 'button_label' => 'Go', 'button_url' => '/contact'],
            'design' => null,
            'label' => null,
            'is_enabled' => true,
        ];
    }

    public function test_persist_creates_blocks_and_increments_content_version(): void
    {
        $page = $this->makePage('persist-test');
        $actorId = $this->actorId();

        $rows = [
            $this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
            $this->row('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02', 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $this->assertSame(2, $page->blocks()->count());
        $this->assertSame(2, $page->content_version);
        $this->assertSame('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', $page->blocks()->first()->uuid);
        $this->assertSame('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01', $page->blocks()->where('uuid', 'aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02')->first()->parent_uuid);
    }

    public function test_persist_updates_existing_blocks_by_uuid(): void
    {
        $page = $this->makePage('persist-update');
        $actorId = $this->actorId();

        $page->blocks()->create([
            'uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01',
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['heading' => 'Old', 'button_label' => 'Go', 'button_url' => '/contact'],
            'is_enabled' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        $rows = [
            array_merge($this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['config' => ['heading' => 'New', 'button_label' => 'Go', 'button_url' => '/contact']]),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $this->assertSame(1, $page->blocks()->count());
        $this->assertSame('New', $page->blocks()->first()->config['heading']);
    }

    public function test_persist_deletes_removed_blocks(): void
    {
        $page = $this->makePage('persist-delete');
        $actorId = $this->actorId();

        $page->blocks()->create([
            'uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01',
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['heading' => 'To be deleted', 'button_label' => 'Go', 'button_url' => '/contact'],
            'is_enabled' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
        $page->blocks()->create([
            'uuid' => 'aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02',
            'block_type' => 'cta',
            'sort_order' => 1,
            'config' => ['heading' => 'To keep', 'button_label' => 'Go', 'button_url' => '/contact'],
            'is_enabled' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        $rows = [
            $this->row('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $this->assertSame(1, $page->blocks()->count());
        // The upsert overwrites the retained block's config with the row's config.
        $this->assertSame('Test', $page->blocks()->first()->config['heading']);
        $this->assertDatabaseMissing('page_blocks', ['uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01']);
    }

    public function test_foreign_page_uuid_cannot_be_reassigned(): void
    {
        $actorId = $this->actorId();
        $pageA = $this->makePage('foreign-a');
        $pageB = $this->makePage('foreign-b');

        // Create a block on page A.
        $pageA->blocks()->create([
            'uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01',
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['heading' => 'On page A', 'button_label' => 'Go', 'button_url' => '/contact'],
            'is_enabled' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        // Attempt to persist that same uuid on page B.
        $rows = [
            array_merge($this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['config' => ['heading' => 'Hijacked', 'button_label' => 'Go', 'button_url' => '/contact']]),
        ];

        $this->expectException(\RuntimeException::class);

        $this->persister()->persist($pageB, $rows, $actorId);

        // The block must still belong to page A.
        $pageA->refresh();
        $this->assertSame('On page A', $pageA->blocks()->first()->config['heading']);
    }

    public function test_media_references_are_synced(): void
    {
        $actorId = $this->actorId();
        $image = Media::factory()->public()->create();
        $page = $this->makePage('media-test');

        $rows = [
            array_merge($this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), [
                'block_type' => 'hero',
                'config' => ['heading' => 'Hero', 'align' => 'left', 'background_media_id' => $image->id],
            ]),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $references = MediaReference::query()
            ->where('referenceable_type', $page->getMorphClass())
            ->where('referenceable_id', $page->getKey())
            ->where('reference_field', 'blocks')
            ->pluck('media_id')
            ->all();

        $this->assertContains($image->id, $references);
    }

    public function test_persist_with_null_design_is_accepted(): void
    {
        $page = $this->makePage('design-null');
        $actorId = $this->actorId();

        $rows = [
            array_merge($this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['design' => null]),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $this->assertNull($page->blocks()->first()->design);
    }

    public function test_persist_with_design_is_stored(): void
    {
        $page = $this->makePage('design-set');
        $actorId = $this->actorId();

        $design = ['color' => 'blue', 'spacing' => 'large', 'responsive' => ['mobile' => ['color' => 'red']]];

        $rows = [
            array_merge($this->row('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'), ['design' => $design]),
        ];

        $this->persister()->persist($page, $rows, $actorId);

        $page->refresh();

        $this->assertSame($design, $page->blocks()->first()->design);
    }
}
