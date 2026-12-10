<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Regression tests for the save bug where Highlights, availability and
 * the other repeater / form-rebuild fields silently vanished when
 * editing a live (published) project: the project snapshot never
 * tracked them, so the pending snapshot could not see the edits, its
 * fingerprint matched the live one, and no pending revision was
 * recorded — the save reported success and the edits were gone.
 */
class ProjectPendingRepeaterSaveTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pending Tower',
            'slug' => 'pending-tower',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
    }

    public function test_create_saves_repeater_fields(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'architect' => 'Studio Test',
                'rajuk_approval_ref' => 'RAJUK-123',
                'highlights' => [
                    ['text' => 'Rooftop garden'],
                    ['text' => 'Near the lake'],
                ],
                'availability' => [
                    ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                    ['floor' => 'Level 6', 'unit' => 'Unit 6A', 'type' => '2 Bedroom', 'area' => '1,100 sq ft', 'status' => 'Sold', 'price' => ''],
                ],
                'payment_plan' => [
                    ['label' => 'On booking', 'percent' => '100', 'note' => 'Within 30 days'],
                ],
                'unit_types' => [
                    ['name' => 'Type A', 'bedrooms' => 3, 'bathrooms' => 2, 'size' => '1,450 sq ft'],
                ],
                'specifications' => [
                    ['group' => 'General', 'items' => [
                        ['label_choice' => 'Lift count', 'value' => '2'],
                    ]],
                ],
                'landmarks' => [
                    ['name' => 'Airport', 'distance' => '25 min drive'],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'pending-tower')->firstOrFail();

        $this->assertSame('Studio Test', $project->architect);
        $this->assertSame('RAJUK-123', $project->rajuk_approval_ref);
        $this->assertSame([['text' => 'Rooftop garden'], ['text' => 'Near the lake']], $project->highlights);
        $this->assertCount(2, $project->availability);
        $this->assertSame('Level 5', $project->availability[0]['floor']);
        $this->assertCount(1, $project->payment_plan);
        $this->assertSame('On booking', $project->payment_plan[0]['label']);
        $this->assertCount(1, $project->unit_types);
        $this->assertSame('Type A', $project->unit_types[0]['name']);
        $this->assertCount(1, $project->specifications);
        $this->assertCount(1, $project->landmarks);
    }

    public function test_edit_hydrates_and_saves_repeater_fields(): void
    {
        $project = Project::factory()->create([
            'slug' => 'pending-edit',
            'architect' => 'Studio Test',
            'highlights' => [['text' => 'Rooftop garden']],
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
            'payment_plan' => [['label' => 'On booking', 'percent' => '100', 'note' => null]],
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $test = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);

        $this->assertSame([['text' => 'Rooftop garden']], array_values($test->get('data.highlights')));
        $this->assertSame('Studio Test', $test->get('data.architect'));

        $test
            ->fillForm([
                'highlights' => [
                    ['text' => 'Rooftop garden updated'],
                    ['text' => 'New highlight'],
                ],
                'availability' => [
                    ['floor' => 'Level 7', 'unit' => 'Unit 7B', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        $this->assertSame('Rooftop garden updated', $fresh->highlights[0]['text']);
        $this->assertCount(2, $fresh->highlights);
        $this->assertSame('Level 7', $fresh->availability[0]['floor']);
        $this->assertCount(1, $fresh->availability);
    }

    public function test_editing_a_published_project_holds_repeater_edits_as_pending(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-live',
            'highlights' => [['text' => 'Old highlight']],
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
            'payment_plan' => [['label' => 'On booking', 'percent' => '100', 'note' => null]],
            'tagline' => 'Old tagline',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'highlights' => [
                    ['text' => 'New highlight'],
                ],
                'availability' => [
                    ['floor' => 'Level 9', 'unit' => 'Unit 9C', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                ],
                'payment_plan' => [
                    ['label' => 'On handover', 'percent' => '100', 'note' => null],
                ],
                'unit_types' => [
                    ['name' => 'Type B', 'bedrooms' => 2, 'bathrooms' => 2],
                ],
                'landmarks' => [
                    ['name' => 'Airport', 'distance' => '25 min drive'],
                ],
                'tagline' => 'New tagline',
                'is_for_sale' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // The live row keeps the old content until Publish changes.
        $this->assertTrue($fresh->isChanged());
        $this->assertSame('Old highlight', $fresh->highlights[0]['text']);
        $this->assertSame('Level 5', $fresh->availability[0]['floor']);
        $this->assertSame('Old tagline', $fresh->tagline);

        // The pending revision carries the new values.
        $pending = PendingChanges::pendingRevisionFor($fresh);
        $this->assertNotNull($pending);
        $this->assertSame([['text' => 'New highlight']], $pending->snapshot['fields']['highlights']);
        $this->assertSame('Level 9', $pending->snapshot['fields']['availability'][0]['floor']);
        $this->assertSame('On handover', $pending->snapshot['fields']['payment_plan'][0]['label']);
        $this->assertSame('Type B', $pending->snapshot['fields']['unit_types'][0]['name']);
        $this->assertSame('Airport', $pending->snapshot['fields']['landmarks'][0]['name']);
        $this->assertSame('New tagline', $pending->snapshot['fields']['tagline']);
        $this->assertTrue($pending->snapshot['fields']['is_for_sale']);

        // Reopening the edit form shows the pending edits, not the live values.
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertSame([['text' => 'New highlight']], array_values($reopen->get('data.highlights')));
        $this->assertSame('Level 9', array_values($reopen->get('data.availability'))[0]['floor']);
        $this->assertSame('New tagline', $reopen->get('data.tagline'));
    }

    public function test_publishing_pending_repeater_edits_applies_them_live(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-publish',
            'highlights' => [['text' => 'Old highlight']],
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
        ]);

        $actor = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($actor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'highlights' => [
                    ['text' => 'New highlight'],
                ],
                'availability' => [
                    ['floor' => 'Level 9', 'unit' => 'Unit 9C', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($project->fresh()->isChanged());

        app(PublicationService::class)->publishChanges($project->fresh(), $actor);

        $fresh = $project->fresh();

        $this->assertTrue($fresh->isPublished());
        $this->assertSame([['text' => 'New highlight']], $fresh->highlights);
        $this->assertSame('Level 9', $fresh->availability[0]['floor']);
    }

    public function test_editing_a_published_project_holds_maps_link_internal_note_and_review_toggle_as_pending(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-fields',
            'google_maps_url' => 'https://maps.google.com/?q=23.8103,90.4125',
            'internal_source_note' => 'Verify note one — field review.',
            'requires_review' => false,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'google_maps_url' => 'https://maps.google.com/?q=23.75,90.39',
                'internal_source_note' => 'Verify note two — live edit.',
                'requires_review' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // The live row keeps the old values until Publish changes.
        $this->assertTrue($fresh->isChanged());
        $this->assertSame('https://maps.google.com/?q=23.8103,90.4125', $fresh->google_maps_url);
        $this->assertSame('Verify note one — field review.', $fresh->internal_source_note);
        $this->assertFalse($fresh->requires_review);

        // The pending revision carries the new values.
        $pending = PendingChanges::pendingRevisionFor($fresh);
        $this->assertNotNull($pending);
        $this->assertSame('https://maps.google.com/?q=23.75,90.39', $pending->snapshot['fields']['google_maps_url']);
        $this->assertSame('Verify note two — live edit.', $pending->snapshot['fields']['internal_source_note']);
        $this->assertTrue($pending->snapshot['fields']['requires_review']);

        // Reopening the edit form shows the pending edits, not the live values.
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertSame('https://maps.google.com/?q=23.75,90.39', $reopen->get('data.google_maps_url'));
        $this->assertSame('Verify note two — live edit.', $reopen->get('data.internal_source_note'));
        $this->assertTrue($reopen->get('data.requires_review'));
    }

    public function test_publishing_pending_maps_link_internal_note_and_review_toggle_applies_them_live(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-fields-publish',
            'google_maps_url' => 'https://maps.google.com/?q=23.8103,90.4125',
            'internal_source_note' => 'Verify note one — field review.',
            'requires_review' => false,
        ]);

        $actor = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($actor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'google_maps_url' => 'https://maps.google.com/?q=23.75,90.39',
                'internal_source_note' => 'Verify note two — live edit.',
                'requires_review' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($project->fresh()->isChanged());

        app(PublicationService::class)->publishChanges($project->fresh(), $actor);

        $fresh = $project->fresh();

        $this->assertTrue($fresh->isPublished());
        $this->assertSame('https://maps.google.com/?q=23.75,90.39', $fresh->google_maps_url);
        $this->assertSame('Verify note two — live edit.', $fresh->internal_source_note);
        $this->assertTrue($fresh->requires_review);
    }

    public function test_switching_review_off_and_clearing_fields_needs_approval_before_publish(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-fields-off',
            'google_maps_url' => 'https://maps.google.com/?q=23.8103,90.4125',
            'internal_source_note' => 'Verify note one — field review.',
            'requires_review' => true,
        ]);

        $editor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $this->actingAs($editor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'google_maps_url' => null,
                'internal_source_note' => null,
                'requires_review' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // The live row keeps the old values until Publish changes.
        $this->assertTrue($fresh->isChanged());
        $this->assertSame('https://maps.google.com/?q=23.8103,90.4125', $fresh->google_maps_url);
        $this->assertSame('Verify note one — field review.', $fresh->internal_source_note);
        $this->assertTrue($fresh->requires_review);

        // The pending revision carries the cleared values.
        $pending = PendingChanges::pendingRevisionFor($fresh);
        $this->assertNotNull($pending);
        $this->assertNull($pending->snapshot['fields']['google_maps_url']);
        $this->assertNull($pending->snapshot['fields']['internal_source_note']);
        $this->assertFalse($pending->snapshot['fields']['requires_review']);

        // Reopening shows the cleared values, not the stale live ones.
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertNull($reopen->get('data.google_maps_url'));
        $this->assertNull($reopen->get('data.internal_source_note'));
        $this->assertFalse($reopen->get('data.requires_review'));

        // Switching review off cannot go live unapproved: the live gate
        // still applies until the change itself is published.
        $approver = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->assertNotSame([], app(PublicationService::class)->readiness($fresh, $approver));

        app(ReviewService::class)->submit($project->fresh(), $editor);
        app(ReviewService::class)->approve($project->fresh(), $approver, 'Switching review off approved');

        $this->assertSame([], app(PublicationService::class)->readiness($project->fresh(), $approver));

        app(PublicationService::class)->publishChanges($project->fresh(), $approver);

        $published = $project->fresh();

        $this->assertTrue($published->isPublished());
        $this->assertNull($published->google_maps_url);
        $this->assertNull($published->internal_source_note);
        $this->assertFalse($published->requires_review);
    }

    public function test_clearing_repeater_fields_on_a_published_project_sticks(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-clear',
            'highlights' => [['text' => 'Old highlight']],
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
        ]);

        $actor = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($actor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['highlights' => [], 'availability' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        $this->assertTrue($fresh->isChanged());

        // Reopening shows the cleared (empty) state, not the stale live values.
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertSame([], array_values($reopen->get('data.highlights')));
        $this->assertSame([], array_values($reopen->get('data.availability')));

        app(PublicationService::class)->publishChanges($fresh, $actor);

        $published = $project->fresh();

        $this->assertTrue($published->isPublished());
        $this->assertTrue(blank($published->highlights));
        $this->assertTrue(blank($published->availability));
    }

    public function test_switching_a_published_project_to_land_holds_the_type_as_pending(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-land',
            'type' => ProjectType::Apartment,
            'unit_types' => [
                ['name' => 'Type A', 'bedrooms' => 3, 'bathrooms' => 2, 'size' => null, 'plan_media_id' => null, 'note' => null],
            ],
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'type' => ProjectType::Land->value,
                'plot_no' => 'Plot 12',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // Live row keeps the apartment type until Publish changes.
        $this->assertTrue($fresh->isChanged());
        $this->assertSame(ProjectType::Apartment, $fresh->type);
        $this->assertSame('Type A', $fresh->unit_types[0]['name']);

        $pending = PendingChanges::pendingRevisionFor($fresh);
        $this->assertNotNull($pending);
        $this->assertSame(ProjectType::Land->value, $pending->snapshot['fields']['type']);
        $this->assertSame('Plot 12', $pending->snapshot['fields']['plot_no']);

        // Reopening shows Land, not the stale live Apartment type.
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertSame(ProjectType::Land->value, $reopen->get('data.type'));
    }

    public function test_editing_a_published_project_holds_the_space_size_range_as_pending(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'pending-space-size',
            'type' => ProjectType::Apartment,
        ]);

        $actor = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($actor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'space_size_min_value' => '3000',
                'space_size_max_value' => '3500',
                'space_size_unit' => 'sqft',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // Live row keeps the empty range until Publish changes.
        $this->assertTrue($fresh->isChanged());
        $this->assertNull($fresh->space_size_min_value);
        $this->assertNull($fresh->space_size_max_value);

        $pending = PendingChanges::pendingRevisionFor($fresh);
        $this->assertNotNull($pending);
        $this->assertSame('3000.00', $pending->snapshot['fields']['space_size_min_value']);
        $this->assertSame('3500.00', $pending->snapshot['fields']['space_size_max_value']);
        $this->assertSame('sqft', $pending->snapshot['fields']['space_size_unit']);

        // Reopening shows the pending range, not the empty live values.
        // (The form holds the raw submitted '3000'; the snapshot and the
        // stored column hold the decimal-cast '3000.00'.)
        $reopen = Livewire::test(EditProject::class, ['record' => $project->getRouteKey()]);
        $this->assertSame('3000', (string) $reopen->get('data.space_size_min_value'));
        $this->assertSame('3500', (string) $reopen->get('data.space_size_max_value'));

        app(PublicationService::class)->publishChanges($fresh, $actor);

        $published = $project->fresh();

        $this->assertTrue($published->isPublished());
        $this->assertSame('3000.00', (string) $published->space_size_min_value);
        $this->assertSame('3500.00', (string) $published->space_size_max_value);
        $this->assertSame('3,000 – 3,500 sq ft', $published->spaceSizeLabel());
    }
}
