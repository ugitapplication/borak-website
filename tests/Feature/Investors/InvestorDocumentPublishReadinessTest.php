<?php

namespace Tests\Feature\Investors;

use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Support\Publishing\PublicationService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * A document is only worth publishing when a public PDF is attached:
 * without a file the public card has nothing to download, and a
 * private file would 403 the download route.
 */
class InvestorDocumentPublishReadinessTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_publish_without_a_file_is_blocked_with_a_plain_message(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $manager->getKey(),
        ]);

        $this->actingAs($manager);

        $this->assertContains(
            'Attach the PDF before publishing.',
            app(PublicationService::class)->readiness($document, $manager),
        );

        try {
            app(PublicationService::class)->publish($document, $manager);
            $this->fail('Publishing without a file should have been blocked.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'Attach the PDF',
                collect($exception->errors())->flatten()->first(),
            );
        }

        $this->assertTrue($document->fresh()->isDraft());
    }

    public function test_publish_with_a_public_file_succeeds(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $manager->getKey(),
            'media_id' => $this->publicDocumentMedia()->getKey(),
        ]);

        $this->actingAs($manager);

        $this->assertNotContains(
            'Attach the PDF before publishing.',
            app(PublicationService::class)->readiness($document, $manager),
        );

        app(PublicationService::class)->publish($document, $manager);

        $this->assertTrue($document->fresh()->isPublished());
    }

    public function test_publish_with_a_private_file_is_blocked(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $media = Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PRIVATE,
        ]);

        $document = InvestorDocument::factory()->create([
            'created_by' => $manager->getKey(),
            'media_id' => $media->getKey(),
        ]);

        $this->actingAs($manager);

        $this->assertContains(
            'Attach the PDF before publishing.',
            app(PublicationService::class)->readiness($document, $manager),
        );

        try {
            app(PublicationService::class)->publish($document, $manager);
            $this->fail('Publishing with a private file should have been blocked.');
        } catch (ValidationException) {
            $this->assertTrue($document->fresh()->isDraft());
        }
    }

    public function test_changed_record_with_the_file_removed_in_pending_edits_is_blocked(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $editor = $this->userWithRole(Roles::EDITOR);

        $document = InvestorDocument::factory()->published()->create([
            'created_by' => $manager->getKey(),
            'media_id' => $this->publicDocumentMedia()->getKey(),
        ]);

        // An editor without publish permission removes the file: the
        // edit is held as pending changes and the live site is untouched.
        $this->actingAs($editor);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['media_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $changed = $document->fresh();

        $this->assertTrue($changed->isChanged());
        $this->assertTrue($changed->isPublished());

        // Publishing the pending edits would put a file-less document
        // live, so readiness reads the pending media_id — not the old
        // live row — and blocks it.
        $this->actingAs($manager);

        $this->assertContains(
            'Attach the PDF before publishing.',
            app(PublicationService::class)->readiness($changed, $manager),
        );

        try {
            app(PublicationService::class)->publishChanges($changed, $manager);
            $this->fail('Publishing changes that remove the file should have been blocked.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'Attach the PDF',
                collect($exception->errors())->flatten()->first(),
            );
        }

        $this->assertTrue($document->fresh()->isChanged());
    }

    private function publicDocumentMedia(): Media
    {
        return Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
    }
}
