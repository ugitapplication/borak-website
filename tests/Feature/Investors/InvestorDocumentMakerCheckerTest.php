<?php

namespace Tests\Feature\Investors;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class InvestorDocumentMakerCheckerTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_approver_can_approve_their_own_document(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        app(MakerCheckerGate::class)->approve($document, $author);

        $this->assertTrue($document->fresh()->isApproved());
        $this->assertSame($author->getKey(), $document->fresh()->approved_by);
    }

    public function test_super_admin_can_approve_their_own_document(): void
    {
        $author = $this->userWithRole(Roles::SUPER_ADMIN);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        app(MakerCheckerGate::class)->approve($document, $author);

        $this->assertTrue($document->fresh()->isApproved());
        $this->assertSame($author->getKey(), $document->fresh()->approved_by);
    }

    public function test_user_without_approve_permission_cannot_approve(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $document = InvestorDocument::factory()->create([
            'created_by' => $editor->getKey(),
        ]);

        $this->expectException(ReviewWorkflowException::class);

        app(MakerCheckerGate::class)->approve($document, $editor);
    }

    public function test_a_different_reviewer_can_approve_the_document(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        app(MakerCheckerGate::class)->approve($document, $reviewer);

        $this->assertTrue($document->fresh()->isApproved());
        $this->assertSame($reviewer->getKey(), $document->fresh()->approved_by);
    }

    public function test_publish_is_blocked_without_approval_and_allowed_for_an_approver(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $approver = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $editor->getKey(),
        ]);

        try {
            app(MakerCheckerGate::class)->assertPublishable($document, $editor);
            $this->fail('Publishing without approval should have been blocked.');
        } catch (ValidationException) {
            $this->assertFalse($document->fresh()->isApproved());
        }

        // An approver may publish directly: no separate approval step.
        app(MakerCheckerGate::class)->assertPublishable($document->fresh(), $approver);

        app(MakerCheckerGate::class)->approve($document, $approver);

        // No exception means the document may be published.
        app(MakerCheckerGate::class)->assertPublishable($document->fresh(), $approver);

        $this->assertTrue($document->fresh()->isApproved());
    }

    public function test_admin_can_create_a_draft_document_from_the_admin_panel(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $type = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Annual Report 2023-24',
                'type_id' => $type->getKey(),
                'fiscal_year_start' => 2024,
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Annual Report 2023-24')->firstOrFail();

        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertSame('2024–2025', $document->fiscalYearLabel());
        $this->assertSame('annual', $document->period_type);
        $this->assertTrue($document->isDraft());
        $this->assertSame($manager->getKey(), $document->created_by);
    }

    /**
     * Saving never publishes, so an approver creates the document as a
     * draft and then publishes it through the service: publishing by an
     * approver IS the approval, stamped on the record. The document
     * needs its PDF attached first — publishing without a public file
     * is blocked.
     */
    public function test_approver_can_create_a_document_already_published(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $type = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Annual Report 2023-24',
                'type_id' => $type->getKey(),
                'fiscal_year_start' => 2024,
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Annual Report 2023-24')->firstOrFail();
        $document->forceFill(['media_id' => $this->publicDocumentMedia()->getKey()])->save();

        app(PublicationService::class)->publish($document, $manager);

        $this->assertTrue($document->fresh()->isPublished());
        $this->assertTrue($document->fresh()->isApproved());
        $this->assertSame($manager->getKey(), $document->fresh()->approved_by);
    }

    /**
     * Saving never publishes, so an approver publishes their own
     * unapproved draft through the service: publishing by an approver
     * IS the approval, stamped on the record. The document needs its
     * PDF attached first — publishing without a public file is blocked.
     */
    public function test_approver_can_publish_their_own_unapproved_draft_from_the_edit_page(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
            'fiscal_year_start' => 2024,
            'media_id' => $this->publicDocumentMedia()->getKey(),
        ]);

        $this->actingAs($author);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->callAction('publish')
            ->assertHasNoErrors();

        $this->assertTrue($document->fresh()->isPublished());
        $this->assertTrue($document->fresh()->isApproved());
        $this->assertSame($author->getKey(), $document->fresh()->approved_by);
    }

    public function test_editing_an_approved_draft_clears_the_approval(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
            'fiscal_year_start' => 2024,
        ]);

        app(MakerCheckerGate::class)->approve($document, $reviewer);

        $this->assertTrue($document->fresh()->isApproved());

        $this->actingAs($author);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['title' => 'Annual Report 2023-24 (revised)'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($document->fresh()->isApproved());
    }

    public function test_navigation_badge_counts_documents_awaiting_approval(): void
    {
        $this->assertNull(InvestorDocumentResource::getNavigationBadge());

        $author = $this->userWithRole(Roles::CONTENT_MANAGER);

        InvestorDocument::factory()->create(['created_by' => $author->getKey()]);
        $approved = InvestorDocument::factory()->create(['created_by' => $author->getKey()]);
        app(MakerCheckerGate::class)->approve($approved, $author);

        $this->assertSame('1', InvestorDocumentResource::getNavigationBadge());
        $this->assertSame('1 document waiting for approval', InvestorDocumentResource::getNavigationBadgeTooltip());
    }

    private function publicDocumentMedia(): Media
    {
        return Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
    }
}
