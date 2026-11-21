<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Pages\ManageCompanyProfile;
use App\Models\CompanyProfile;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CompanyProfileManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_content_manager_can_create_the_structured_profile_as_a_draft(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'eyebrow' => 'Company profile',
                'heading' => 'A verified company heading',
                'intro' => 'A verified introduction.',
                'about' => '<p>Verified corporate history.</p>',
                'history_intro' => 'Verified milestones.',
                'milestones' => [
                    ['year' => '1991', 'title' => 'Incorporated', 'description' => 'Incorporated on 18 August 1991.'],
                ],
                'values' => [
                    ['title' => 'Accountability', 'description' => 'A verified principle.'],
                ],
                'founded_on' => '1991-08-18',
                'commercial_operations_year' => 1996,
                'public_company_since' => '2010-08-28',
                'head_office' => 'Unique Trade Centre, The Westin Dhaka',
                'meta_title' => 'Company profile | BORAK',
                'meta_description' => 'A verified company description.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile = CompanyProfile::query()->sole();

        $this->assertSame('A verified company heading', $profile->heading);
        $this->assertSame(PublicationStatus::Draft, $profile->publication_status);
        $this->assertSame('1991-08-18', $profile->founded_on?->toDateString());
        $this->assertSame(1996, $profile->commercial_operations_year);
        $this->assertSame('2010-08-28', $profile->public_company_since?->toDateString());
        $this->assertCount(1, $profile->normalizedMilestones());
        $this->assertCount(1, $profile->normalizedValues());
        $this->assertSame($manager->getKey(), $profile->created_by);
        $this->assertSame($manager->getKey(), $profile->updated_by);
        $this->assertSame(0, $profile->publicationEvents()->count());

        $revision = $profile->revisions()->sole();
        $this->assertSame(1, $revision->revision_number);
        $this->assertSame('company_profile', $revision->snapshot['kind']);
        $this->assertSame('A verified company heading', $revision->snapshot['fields']['heading']);
    }

    public function test_content_manager_can_update_an_existing_draft_profile(): void
    {
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Original heading',
        ]);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Updated heading',
                'intro' => 'Updated verified introduction.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();

        $this->assertSame('Updated heading', $profile->heading);
        $this->assertSame(PublicationStatus::Draft, $profile->publication_status);
        $this->assertSame($manager->getKey(), $profile->updated_by);
        $this->assertDatabaseCount('company_profiles', 1);
    }

    public function test_editor_can_view_but_cannot_publish_the_company_profile(): void
    {
        $profile = CompanyProfile::factory()->draft()->create();
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor)
            ->get('/admin/company-profile')
            ->assertOk();

        $this->assertFalse(Gate::forUser($editor)->allows('update', $profile));
        $this->assertFalse(Gate::forUser($editor)->allows('publish', $profile));
    }

    public function test_the_company_profile_is_a_database_singleton(): void
    {
        CompanyProfile::factory()->create();

        $this->expectException(ValidationException::class);

        CompanyProfile::factory()->create();
    }
}
