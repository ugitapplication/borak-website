<?php

namespace Tests\Feature\Investors;

use App\Enums\InvestorDocumentCategory;
use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Models\InvestorDocument;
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

    public function test_author_cannot_approve_their_own_document(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        $this->expectException(ReviewWorkflowException::class);

        app(MakerCheckerGate::class)->approve($document, $author);
    }

    public function test_super_admin_author_cannot_approve_their_own_document_either(): void
    {
        $author = $this->userWithRole(Roles::SUPER_ADMIN);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        $this->expectException(ReviewWorkflowException::class);

        app(MakerCheckerGate::class)->approve($document, $author);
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

    public function test_publish_is_blocked_without_approval_and_allowed_after_approval(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        try {
            app(MakerCheckerGate::class)->assertPublishable($document);
            $this->fail('Publishing without approval should have been blocked.');
        } catch (ValidationException) {
            $this->assertFalse($document->fresh()->isApproved());
        }

        app(MakerCheckerGate::class)->approve($document, $reviewer);

        // No exception means the document may be published.
        app(MakerCheckerGate::class)->assertPublishable($document->fresh());

        $this->assertTrue($document->fresh()->isApproved());
    }

    public function test_admin_can_create_a_draft_document_from_the_admin_panel(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Annual Report 2023-24',
                'category' => InvestorDocumentCategory::AnnualReport->value,
                'year' => 2024,
                'period_label' => 'FY 2023-24',
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Annual Report 2023-24')->firstOrFail();

        $this->assertSame(InvestorDocumentCategory::AnnualReport, $document->category);
        $this->assertTrue($document->isDraft());
        $this->assertSame($manager->getKey(), $document->created_by);
    }

    public function test_a_new_document_cannot_be_created_already_published(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Annual Report 2023-24',
                'category' => InvestorDocumentCategory::AnnualReport->value,
                'publication_status' => 'published',
            ])
            ->call('create')
            ->assertHasFormErrors(['publication_status']);

        $this->assertSame(0, InvestorDocument::query()->count());
    }

    public function test_publishing_from_the_edit_page_requires_approval_by_a_different_user(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
        ]);

        $this->actingAs($reviewer);

        // Blocked while unapproved.
        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['publication_status' => 'published'])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $this->assertTrue($document->fresh()->isDraft());

        // Approved by the reviewer, publishing succeeds.
        app(MakerCheckerGate::class)->approve($document->fresh(), $reviewer);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['publication_status' => 'published'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($document->fresh()->isPublished());
    }

    public function test_editing_an_approved_draft_clears_the_approval(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $document = InvestorDocument::factory()->create([
            'created_by' => $author->getKey(),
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
}
