<?php

namespace Tests\Feature\Investors;

use App\Enums\PublicationStatus;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Support\Roles;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class InvestorDocumentBulkActionsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_bulk_publish_and_unpublish_report_the_count_and_skip_rows_the_actor_cannot_publish(): void
    {
        $first = $this->draftWithFile('Bulk First Document');
        $second = $this->draftWithFile('Bulk Second Document');
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        // An Editor holds no INVESTOR_DOCUMENTS_PUBLISH: every row is
        // skipped and the skipped count is reported instead of a silent
        // no-op.
        $this->actingAs($editor);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('publish', [$first, $second]);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing published')
                ->body('2 record(s) skipped — they could not be published.'),
        );

        $this->assertSame(PublicationStatus::Draft, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Draft, $second->fresh()->publication_status);

        // A Content Manager holds the permission: both rows publish.
        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('publish', [$first, $second])
            ->assertNotified('Published 2 documents');

        $this->assertSame(PublicationStatus::Published, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Published, $second->fresh()->publication_status);

        // The same gate applies in reverse: the Editor cannot unpublish.
        $this->actingAs($editor);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('unpublish', [$first, $second]);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing unpublished')
                ->body('2 record(s) skipped — they could not be unpublished.'),
        );

        $this->assertSame(PublicationStatus::Published, $first->fresh()->publication_status);

        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('unpublish', [$first, $second])
            ->assertNotified('Unpublished 2 documents');

        $this->assertSame(PublicationStatus::Draft, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Draft, $second->fresh()->publication_status);
    }

    public function test_bulk_publish_skips_a_draft_without_a_file_and_reports_it(): void
    {
        $withFile = $this->draftWithFile('Bulk Document With File');
        $withoutFile = InvestorDocument::factory()->create(['title' => 'Bulk Document Without File']);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('publish', [$withFile, $withoutFile]);

        Notification::assertNotified(
            Notification::make()
                ->success()
                ->title('Published 1 document')
                ->body('1 record(s) skipped — they could not be published.'),
        );

        $this->assertSame(PublicationStatus::Published, $withFile->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Draft, $withoutFile->fresh()->publication_status);
    }

    public function test_bulk_delete_soft_deletes_the_selected_documents(): void
    {
        $first = InvestorDocument::factory()->create(['title' => 'Bulk Delete First']);
        $second = InvestorDocument::factory()->create(['title' => 'Bulk Delete Second']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListInvestorDocuments::class)
            ->callTableBulkAction('delete', [$first, $second]);

        $this->assertSoftDeleted('investor_documents', ['id' => $first->getKey()]);
        $this->assertSoftDeleted('investor_documents', ['id' => $second->getKey()]);
    }

    public function test_needs_attention_filter_shows_only_rows_missing_a_fiscal_year_or_a_file(): void
    {
        $clean = $this->draftWithFile('Attention Clean Document');

        $media = Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);

        $noFiscalYear = InvestorDocument::factory()->create([
            'title' => 'Attention No Fiscal Year',
            'fiscal_year_start' => null,
            'media_id' => $media->getKey(),
        ]);
        $noFile = InvestorDocument::factory()->create([
            'title' => 'Attention No File',
            'fiscal_year_start' => 2025,
            'media_id' => null,
        ]);

        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->filterTable('needs_attention', true)
            ->assertSee($noFiscalYear->title)
            ->assertSee($noFile->title)
            ->assertDontSee($clean->title);

        Livewire::test(ListInvestorDocuments::class)
            ->filterTable('needs_attention', false)
            ->assertSee($clean->title)
            ->assertDontSee($noFiscalYear->title)
            ->assertDontSee($noFile->title);
    }

    public function test_needs_attention_banner_shows_when_rows_need_attention_and_hides_when_none_do(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $this->draftWithFile('Attention Clean Document');

        Livewire::test(ListInvestorDocuments::class)
            ->assertDontSee('needs attention');

        InvestorDocument::factory()->create([
            'title' => 'Attention No File',
            'fiscal_year_start' => 2025,
            'media_id' => null,
        ]);

        Livewire::test(ListInvestorDocuments::class)
            ->assertSee('1 document needs attention')
            // The link must use the `filters` query key List pages bind
            // to (#[Url(as: 'filters')]): `tableFilters` is ignored.
            ->assertSee('filters%5Bneeds_attention%5D%5Bvalue%5D=1', false);
    }

    private function draftWithFile(string $title): InvestorDocument
    {
        $media = Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);

        return InvestorDocument::factory()->create([
            'title' => $title,
            'media_id' => $media->getKey(),
        ]);
    }
}
