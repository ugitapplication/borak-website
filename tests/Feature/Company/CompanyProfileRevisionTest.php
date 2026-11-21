<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Pages\ManageCompanyProfile;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\ContentSnapshotFactory;
use App\Support\Revisions\RevisionComparer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CompanyProfileRevisionTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    public function test_initial_creation_records_a_numbered_revision(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($actor);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Initial heading',
                'intro' => 'Initial introduction.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile = CompanyProfile::query()->sole();
        $revision = $profile->revisions()->sole();

        $this->assertSame(1, $revision->revision_number);
        $this->assertSame(ContentRevision::ORIGIN_CREATE, $revision->origin);
        $this->assertSame($actor->getKey(), $revision->author_id);
        $this->assertSame('company_profile', $revision->snapshot['kind']);
        $this->assertSame('Initial heading', $revision->snapshot['fields']['heading']);
        $this->assertSame('Initial introduction.', $revision->snapshot['fields']['intro']);
        $this->assertNotEmpty($revision->fingerprint);
    }

    public function test_meaningful_change_creates_a_revision_and_unchanged_save_does_not(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Original heading',
            'intro' => 'Original introduction.',
        ]);

        app(ContentRevisionRecorder::class)->record($profile, $actor, 'Baseline', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($actor);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Updated heading',
                'intro' => 'Updated introduction.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $revisions = $profile->fresh()->revisions()->orderBy('revision_number')->get();
        $this->assertCount(2, $revisions);
        $this->assertSame([1, 2], $revisions->pluck('revision_number')->all());
        $this->assertSame(ContentRevision::ORIGIN_SAVE, $revisions->last()->origin);
        $this->assertSame('Updated heading', $revisions->last()->snapshot['fields']['heading']);

        // Saving identical persisted content must not append a noisy revision.
        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Updated heading',
                'intro' => 'Updated introduction.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2, $profile->fresh()->revisions()->count());
    }

    public function test_snapshot_captures_structured_content_and_has_a_stable_fingerprint(): void
    {
        $media = Media::factory()->public()->create();

        $profile = CompanyProfile::factory()->draft()->create([
            'eyebrow' => 'Company profile',
            'heading' => 'Structured heading',
            'intro' => 'Structured introduction.',
            'about' => '<p>Structured about.</p>',
            'history_intro' => 'Structured history.',
            'milestones' => [
                ['year' => '2010', 'title' => 'Public company', 'description' => 'Listed.'],
                ['year' => '1991', 'title' => 'Incorporated', 'description' => null],
            ],
            'mission' => 'Structured mission.',
            'vision' => 'Structured vision.',
            'values' => [
                ['title' => 'Accountability', 'description' => 'Structured value.'],
            ],
            'founded_on' => '1991-08-18',
            'commercial_operations_year' => 1996,
            'public_company_since' => '2010-08-28',
            'head_office' => 'Head office',
            'registered_address' => 'Registered address',
            'meta_title' => 'Meta title',
            'meta_description' => 'Meta description',
            'canonical_url' => 'https://example.test/company',
            'og_image_media_id' => $media->getKey(),
        ]);

        $snapshot = ContentSnapshotFactory::forCompanyProfile($profile);

        $this->assertSame('company_profile', $snapshot['kind']);
        $this->assertSame('Structured heading', $snapshot['fields']['heading']);
        $this->assertSame('<p>Structured about.</p>', $snapshot['fields']['about']);
        $this->assertSame('1991-08-18', $snapshot['fields']['founded_on']);
        $this->assertSame('2010-08-28', $snapshot['fields']['public_company_since']);
        $this->assertSame([
            ['year' => '2010', 'title' => 'Public company', 'description' => 'Listed.'],
            ['year' => '1991', 'title' => 'Incorporated', 'description' => null],
        ], $snapshot['fields']['milestones']);
        $this->assertSame([
            ['title' => 'Accountability', 'description' => 'Structured value.'],
        ], $snapshot['fields']['values']);
        $this->assertSame('Meta title', $snapshot['seo']['meta_title']);
        $this->assertSame([(int) $media->getKey()], $snapshot['media']['og_image']);

        $fingerprint = ContentFingerprint::of($snapshot);

        // Publication lifecycle is intentionally outside the content hash.
        $profile->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ])->save();

        $this->assertSame(
            $fingerprint,
            ContentFingerprint::of(ContentSnapshotFactory::forCompanyProfile($profile->fresh())),
        );
    }

    public function test_revisions_are_immutable_and_comparison_reports_profile_changes(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Before',
            'intro' => 'Before introduction.',
            'milestones' => [['year' => '1991', 'title' => 'Incorporated', 'description' => null]],
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $first = $recorder->record($profile, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $profile->forceFill([
            'heading' => 'After',
            'meta_title' => 'New meta title',
            'milestones' => [['year' => '2010', 'title' => 'Public company', 'description' => null]],
        ])->save();

        $second = $recorder->record($profile, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        $diff = app(RevisionComparer::class)->compare($first, $second);
        $labels = collect($diff['fields'])->pluck('label')->all();

        $this->assertSame('company_profile', $diff['kind']);
        $this->assertContains('Heading', $labels);
        $this->assertContains('Milestones', $labels);
        $this->assertContains('Meta Title', $labels);

        // Appending later revisions never rewrites older immutable rows.
        $this->assertSame('Before', $first->fresh()->snapshot['fields']['heading']);
    }

    public function test_restore_reverts_content_and_appends_a_new_revision(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Original heading',
            'intro' => 'Original introduction.',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $first = $recorder->record($profile, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $profile->forceFill([
            'heading' => 'Changed heading',
            'intro' => 'Changed introduction.',
        ])->save();
        $recorder->record($profile, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        app(ContentRevisionRestorer::class)->restore($first, $actor);

        $profile->refresh();
        $this->assertSame('Original heading', $profile->heading);
        $this->assertSame('Original introduction.', $profile->intro);
        $this->assertSame(PublicationStatus::Draft, $profile->publication_status);

        $latest = $profile->revisions()->latest('revision_number')->firstOrFail();
        $this->assertSame(3, $latest->revision_number);
        $this->assertSame(ContentRevision::ORIGIN_RESTORE, $latest->origin);
        $this->assertSame($first->fingerprint, $latest->fingerprint);
    }
}
