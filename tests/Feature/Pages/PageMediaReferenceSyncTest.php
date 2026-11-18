<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Page;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Pages\PageMediaReferenceExtractor;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase C: Page saves synchronize `data-media-id` references through the
 * existing MediaReferenceSynchronizer, atomically with the Page write.
 */
class PageMediaReferenceSyncTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function imageHtml(Media $media, string $alt = 'Image'): string
    {
        return '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id="'.$media->getKey().'" alt="'.$alt.'">';
    }

    /**
     * An image node with a deliberately bad media ID. The `src` is required
     * so the RichEditor state cast keeps the node long enough to reach the
     * reference extractor.
     */
    private function rawImageHtml(string $mediaId): string
    {
        return '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id="'.$mediaId.'" alt="Image">';
    }

    private function createPage(string $content, string $slug = 'media-page'): Page
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Media page',
                'slug' => $slug,
                'content' => $content,
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        return Page::query()->where('slug', $slug)->firstOrFail();
    }

    private function updatePage(Page $page, string $content): mixed
    {
        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['content' => $content])
            ->call('save');
    }

    public function test_creating_a_page_with_one_public_image_creates_a_content_reference(): void
    {
        $media = Media::factory()->public()->create();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $page = $this->createPage($this->imageHtml($media));

        $this->assertDatabaseHas('media_references', [
            'media_id' => $media->getKey(),
            'referenceable_type' => $page->getMorphClass(),
            'referenceable_id' => $page->getKey(),
            'reference_field' => 'content',
        ]);

        $this->assertSame(
            [$media->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page, 'content')->all(),
        );
    }

    public function test_repeated_references_to_the_same_image_are_deduplicated(): void
    {
        $media = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $page = $this->createPage($this->imageHtml($media).$this->imageHtml($media, 'Second copy'));

        $this->assertDatabaseCount('media_references', 1);
        $this->assertSame(
            [$media->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page, 'content')->all(),
        );
    }

    public function test_updating_a_page_adds_a_new_image_reference(): void
    {
        $media = Media::factory()->public()->create();
        $page = Page::factory()->create([
            'content' => '<p>Plain content</p>',
            'template' => 'default',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->updatePage($page, $this->imageHtml($media))->assertHasNoFormErrors();

        $this->assertDatabaseHas('media_references', [
            'media_id' => $media->getKey(),
            'referenceable_type' => $page->getMorphClass(),
            'referenceable_id' => $page->getKey(),
            'reference_field' => 'content',
        ]);
    }

    public function test_updating_a_page_removes_a_reference_when_the_image_is_removed(): void
    {
        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->updatePage($page, '<p>No image now</p>')->assertHasNoFormErrors();

        $this->assertDatabaseCount('media_references', 0);
        $this->assertStringContainsString('No image now', (string) $page->fresh()->content);
    }

    public function test_updating_a_page_replaces_the_old_reference_with_the_new_one(): void
    {
        $old = Media::factory()->public()->create();
        $new = Media::factory()->public()->create();
        $page = $this->pageWithReference($old);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->updatePage($page, $this->imageHtml($new))->assertHasNoFormErrors();

        $this->assertDatabaseCount('media_references', 1);
        $this->assertDatabaseMissing('media_references', ['media_id' => $old->getKey()]);
        $this->assertDatabaseHas('media_references', ['media_id' => $new->getKey()]);

        $this->assertSame(
            [$new->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page, 'content')->all(),
        );
    }

    public function test_repeated_saves_are_idempotent(): void
    {
        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $content = (string) $page->fresh()->content;

        $this->updatePage($page, $content)->assertHasNoFormErrors();
        $this->updatePage($page, $content)->assertHasNoFormErrors();

        $this->assertDatabaseCount('media_references', 1);
        $this->assertSame(
            [$media->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page, 'content')->all(),
        );
    }

    public function test_malformed_nonexistent_and_soft_deleted_ids_are_rejected(): void
    {
        $softDeleted = Media::factory()->public()->create();
        app(MediaStorageService::class)->delete($softDeleted);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $cases = [
            'non-numeric' => $this->rawImageHtml('abc'),
            'zero' => $this->rawImageHtml('0'),
            'negative' => $this->rawImageHtml('-1'),
            'decimal' => $this->rawImageHtml('1.5'),
            'leading zero' => $this->rawImageHtml('007'),
            'whitespace' => $this->rawImageHtml(' 1 '),
            'nonexistent' => $this->rawImageHtml('999999'),
            'soft deleted' => $this->rawImageHtml((string) $softDeleted->getKey()),
        ];

        foreach ($cases as $label => $html) {
            $component = Livewire::test(CreatePage::class)
                ->fillForm([
                    'title' => 'Media page',
                    'slug' => 'media-page',
                    'content' => $html,
                    'status' => PageStatus::Draft->value,
                    'template' => 'default',
                ])
                ->call('create');

            $this->assertTrue(
                $component->errors()->has('data.content'),
                "Case [{$label}] did not produce a content validation error.",
            );

            $this->assertSame(0, Page::count(), "Case [{$label}] created a page.");
            $this->assertSame(0, MediaReference::count(), "Case [{$label}] created a reference.");
        }
    }

    public function test_extractor_rejects_zero_and_empty_values_directly(): void
    {
        $extractor = app(PageMediaReferenceExtractor::class);

        foreach (['0', ''] as $value) {
            try {
                $extractor->extract($this->rawImageHtml($value));

                $this->fail("Media ID [{$value}] was accepted.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(
                    PageMediaReferenceExtractor::VALIDATION_KEY,
                    $exception->errors(),
                );
            }
        }
    }

    public function test_extractor_rejects_bare_data_media_id_attribute(): void
    {
        $extractor = app(PageMediaReferenceExtractor::class);

        // Bare attribute without '=' is malformed — should be rejected
        $html = '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id alt="Image">';

        try {
            $extractor->extract($html);

            $this->fail('Bare data-media-id attribute was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                PageMediaReferenceExtractor::VALIDATION_KEY,
                $exception->errors(),
            );
        }
    }

    public function test_extractor_rejects_equals_but_no_value(): void
    {
        $extractor = app(PageMediaReferenceExtractor::class);

        // Attribute with '=' but no value (data-media-id=) is malformed — should be rejected
        $html = '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id=" alt="Image">';

        try {
            $extractor->extract($html);

            $this->fail('data-media-id= (no value) attribute was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                PageMediaReferenceExtractor::VALIDATION_KEY,
                $exception->errors(),
            );
        }
    }

    public function test_an_empty_media_id_attribute_is_normalized_to_no_reference(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->createPage($this->rawImageHtml(''));

        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_non_html_content_type_preserves_the_stored_html_content_reference(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);

        // Simulate a content_type transition to a non-HTML type before the
        // normal save path runs (content_type is not exposed in the form).
        $page->forceFill(['content_type' => Page::CONTENT_TYPE_BLOCKS])->save();

        $this->updatePage($page, '<p>Blocks payload has no inline media ids</p>')
            ->assertHasNoFormErrors();

        // The rich text payload is preserved while the page is in blocks
        // mode, so the stored HTML's media reference must survive the
        // save — the media is still in use by the preserved payload.
        $this->assertDatabaseHas('media_references', [
            'media_id' => $media->getKey(),
            'referenceable_type' => $page->getMorphClass(),
            'referenceable_id' => $page->getKey(),
            'reference_field' => 'content',
        ]);
        $this->assertSame(Page::CONTENT_TYPE_BLOCKS, (string) $page->fresh()->content_type);
    }

    public function test_private_images_are_rejected(): void
    {
        $private = Media::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->createPageExpectingContentError($this->imageHtml($private));

        $this->assertDatabaseCount('pages', 0);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_documents_are_rejected(): void
    {
        $document = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->createPageExpectingContentError($this->imageHtml($document));

        $this->assertDatabaseCount('pages', 0);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_failed_synchronization_rolls_back_a_new_page(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->createPageExpectingContentError($this->rawImageHtml('999999'));

        $this->assertDatabaseMissing('pages', ['slug' => 'media-page']);
        $this->assertDatabaseCount('pages', 0);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_failed_synchronization_rolls_back_an_existing_page_update(): void
    {
        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);
        $originalContent = (string) $page->fresh()->content;

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->updatePage($page, $this->rawImageHtml('999999'))
            ->assertHasFormErrors(['content']);

        $this->assertSame($originalContent, (string) $page->fresh()->content);
        $this->assertSame(
            [$media->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page->fresh(), 'content')->all(),
        );
    }

    public function test_soft_deleting_a_page_retains_its_content_references(): void
    {
        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);

        $page->delete();

        $this->assertSoftDeleted('pages', ['id' => $page->getKey()]);
        $this->assertDatabaseHas('media_references', [
            'media_id' => $media->getKey(),
            'referenceable_type' => $page->getMorphClass(),
            'referenceable_id' => $page->getKey(),
            'reference_field' => 'content',
        ]);
    }

    public function test_restoring_a_page_retains_its_content_references(): void
    {
        $media = Media::factory()->public()->create();
        $page = $this->pageWithReference($media);

        $page->delete();
        $page->restore();

        $this->assertNotSoftDeleted('pages', ['id' => $page->getKey()]);
        $this->assertSame(
            [$media->getKey()],
            app(MediaReferenceSynchronizer::class)->mediaIdsFor($page->fresh(), 'content')->all(),
        );
    }

    public function test_pages_without_media_ids_save_normally_without_references(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $page = $this->createPage('<p>No media here</p>', 'plain-page');

        $this->assertSame('<p>No media here</p>', (string) $page->fresh()->content);
        $this->assertDatabaseCount('media_references', 0);

        $this->updatePage($page, '<p>Still no media</p>')->assertHasNoFormErrors();

        $this->assertStringContainsString('Still no media', (string) $page->fresh()->content);
        $this->assertDatabaseCount('media_references', 0);
    }

    private function pageWithReference(Media $media): Page
    {
        $page = Page::factory()->create([
            'content' => $this->imageHtml($media),
            'template' => 'default',
        ]);

        app(MediaReferenceSynchronizer::class)->sync($page, 'content', [$media->getKey()]);

        return $page;
    }

    private function createPageExpectingContentError(string $content): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Media page',
                'slug' => 'media-page',
                'content' => $content,
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['content']);
    }
}
