<?php

namespace Tests\Feature\Investors;

use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocumentTypes\Pages\CreateInvestorDocumentType;
use App\Filament\Resources\InvestorDocumentTypes\Pages\EditInvestorDocumentType;
use App\Filament\Resources\InvestorDocumentTypes\Pages\ListInvestorDocumentTypes;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class InvestorDocumentTypeTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_create_a_document_type(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateInvestorDocumentType::class)
            ->fillForm([
                'name' => 'Sustainability report',
                'slug' => 'sustainability-report',
                'description' => 'Annual sustainability disclosures.',
                'scope' => InvestorDocumentType::SCOPE_INVESTORS,
                'hub' => InvestorDocumentType::HUB_DISCLOSURES,
                'sort_order' => 15,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $type = InvestorDocumentType::query()->where('slug', 'sustainability-report')->sole();

        $this->assertSame('Sustainability report', $type->name);
        $this->assertSame(InvestorDocumentType::SCOPE_INVESTORS, $type->scope);
        $this->assertSame(InvestorDocumentType::HUB_DISCLOSURES, $type->hub);
        $this->assertSame(15, $type->sort_order);
        $this->assertTrue($type->is_active);
    }

    public function test_deactivating_a_type_hides_it_from_the_document_form_select(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditInvestorDocumentType::class, ['record' => $type->getKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($type->fresh()->is_active);

        // The deactivated type is no longer a valid choice in the form.
        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Q1 2026 Financial Statements',
                'type_id' => $type->getKey(),
                'fiscal_year_start' => 2026,
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasFormErrors(['type_id']);

        $this->assertDatabaseMissing('investor_documents', ['title' => 'Q1 2026 Financial Statements']);
    }

    public function test_a_type_in_use_cannot_be_deleted(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->create([
            'type_id' => $type->getKey(),
            'title' => 'Q1 2026 Financial Statements',
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListInvestorDocumentTypes::class)
            ->callTableAction('delete', $type)
            ->assertNotified('This type is in use');

        $this->assertDatabaseHas('investor_document_types', ['slug' => $type->slug]);
    }

    public function test_renaming_a_type_updates_the_public_card_badge(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $type->getKey(),
            'title' => 'Q1 2026 Financial Statements',
            'fiscal_year_start' => 2026,
            'period_type' => 'q1',
            'published_at' => Carbon::parse('2026-05-15'),
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditInvestorDocumentType::class, ['record' => $type->getKey()])
            ->fillForm(['name' => 'Audited financial results'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Audited financial results')
            ->assertDontSee('Audited financial statements');
    }
}
