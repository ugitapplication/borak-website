<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Support\Media\MediaUrlResolver;
use App\Support\Roles;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PeopleTableRebuildTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_bulk_publish_and_unpublish_skip_rows_the_actor_cannot_publish_and_report_the_count(): void
    {
        $first = Person::factory()->draft()->create(['name' => 'Bulk First Person']);
        $second = Person::factory()->draft()->create(['name' => 'Bulk Second Person']);
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        // An Editor holds no PEOPLE_PUBLISH: every row is skipped and the
        // skipped count is reported instead of a silent no-op.
        $this->actingAs($editor);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('publish', [$first, $second]);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing published')
                ->body('2 record(s) skipped — they could not be published.'),
        );

        $this->assertSame(PublicationStatus::Draft, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Draft, $second->fresh()->publication_status);

        // A Content Manager holds PEOPLE_PUBLISH: both rows publish.
        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('publish', [$first, $second])
            ->assertNotified('Published 2 records');

        $this->assertSame(PublicationStatus::Published, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Published, $second->fresh()->publication_status);

        // The same gate applies in reverse: the Editor cannot unpublish.
        $this->actingAs($editor);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('unpublish', [$first, $second]);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing unpublished')
                ->body('2 record(s) skipped — they could not be unpublished.'),
        );

        $this->assertSame(PublicationStatus::Published, $first->fresh()->publication_status);

        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('unpublish', [$first, $second])
            ->assertNotified('Unpublished 2 records');

        $this->assertSame(PublicationStatus::Draft, $first->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Draft, $second->fresh()->publication_status);
    }

    public function test_bulk_publish_reports_a_partial_skip_when_a_row_is_not_publishable(): void
    {
        $draft = Person::factory()->draft()->create(['name' => 'Bulk Draft Person']);
        $published = Person::factory()->published()->create(['name' => 'Bulk Published Person']);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('publish', [$draft, $published]);

        Notification::assertNotified(
            Notification::make()
                ->success()
                ->title('Published 1 record')
                ->body('1 record(s) skipped — they could not be published.'),
        );

        $this->assertSame(PublicationStatus::Published, $draft->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Published, $published->fresh()->publication_status);
    }

    public function test_photo_column_shows_a_monogram_when_the_person_has_no_portrait(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        $withoutPhoto = Person::factory()->draft()->create(['name' => 'Salina Ali']);
        $withPhoto = Person::factory()->draft()->create([
            'name' => 'Mohd Noor Ali',
            'photo_media_id' => $image->getKey(),
        ]);

        $this->actingAs($manager);

        // Salina Ali has no portrait, so the column falls back to the
        // same initials the public person card renders ("SA"), drawn as
        // a brand-blue SVG data URI — the letters sit URL-encoded
        // between the encoded angle brackets of the <text> element.
        Livewire::test(ListPeople::class)
            ->assertSeeHtml('data:image/svg+xml')
            ->assertSeeHtml('%3ESA%3C')
            ->assertSeeHtml(app(MediaUrlResolver::class)->absoluteUrl($image, 'thumb'));

        $this->assertSame('SA', $withoutPhoto->initials());
        $this->assertNotNull($withPhoto->photoUrl('thumb', absolute: true));
    }

    public function test_bulk_assign_team_adds_the_team_as_primary_only_when_the_person_has_no_team(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $board = LeadershipGroup::board()->getKey();
        $executive = LeadershipGroup::where('slug', 'executive')->firstOrFail();
        $withoutTeam = Person::factory()->draft()->create(['name' => 'Teamless Person']);
        $inBoard = Person::factory()->draft()->create(['name' => 'Board Person']);
        $inBoard->groups()->attach($board, [
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]);

        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->callTableBulkAction('assign_team', [$withoutTeam, $inBoard], ['leadership_group_id' => $executive->getKey()])
            ->assertNotified('Team assigned');

        $withoutTeam->refresh();
        $inBoard->refresh();

        // No teams before: the new team becomes primary, order 0.
        $this->assertSame(1, $withoutTeam->groups()->count());
        $this->assertSame($executive->getKey(), $withoutTeam->primaryGroup()->getKey());
        $this->assertSame(0, (int) $withoutTeam->groups->first()->pivot->display_order);

        // Already in the Board: the new team is non-primary, appended
        // after the existing membership (order 0 -> 1).
        $this->assertSame(2, $inBoard->groups()->count());
        $this->assertSame($board, $inBoard->primaryGroup()->getKey());
        $executiveMembership = $inBoard->groups->firstWhere('id', $executive->getKey());
        $this->assertFalse((bool) $executiveMembership->pivot->is_primary);
        $this->assertSame(1, (int) $executiveMembership->pivot->display_order);

        // Assigning the same team again assigns nothing.
        Livewire::test(ListPeople::class)
            ->callTableBulkAction('assign_team', [$withoutTeam], ['leadership_group_id' => $executive->getKey()])
            ->assertNotified('No team assigned');

        $this->assertSame(1, $withoutTeam->fresh()->groups()->count());
    }

    public function test_has_photo_filter_lists_only_people_with_or_without_a_portrait(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        Person::factory()->draft()->create([
            'name' => 'Photo Filter With Portrait',
            'photo_media_id' => $image->getKey(),
        ]);
        Person::factory()->draft()->create(['name' => 'Photo Filter Without Portrait']);

        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->filterTable('has_photo', true)
            ->assertSee('Photo Filter With Portrait')
            ->assertDontSee('Photo Filter Without Portrait');

        Livewire::test(ListPeople::class)
            ->filterTable('has_photo', false)
            ->assertSee('Photo Filter Without Portrait')
            ->assertDontSee('Photo Filter With Portrait');
    }
}
