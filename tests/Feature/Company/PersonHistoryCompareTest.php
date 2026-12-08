<?php

namespace Tests\Feature\Company;

use App\Filament\Resources\People\Pages\PersonHistory;
use App\Models\ContentRevision;
use App\Models\Person;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PersonHistoryCompareTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_history_compare_renders_bio_and_message_as_readable_text(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create([
            'bio' => '<p>Borak has always aimed to redefine city living.</p>',
            'message' => '<p>Do good, and do well.</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($person, $manager, 'v1', ContentRevision::ORIGIN_CREATE);

        $person->update([
            'bio' => '<p>Borak has always aimed to redefine city living, with care.</p>',
            'message' => '<p>Do good, and do well, together.</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($person, $manager, 'v2', ContentRevision::ORIGIN_SAVE);

        $this->actingAs($manager);

        Livewire::test(PersonHistory::class, ['record' => $person->getRouteKey()])
            // Readable text in the compare's From/To cells. The exact div
            // markup pins these assertions to the compare view — the same
            // words also occur inside the JSON snapshot below it.
            ->assertSeeHtml('<div class="whitespace-pre-wrap text-xs">Borak has always aimed to redefine city living.</div>')
            ->assertSeeHtml('<div class="whitespace-pre-wrap text-xs">Borak has always aimed to redefine city living, with care.</div>')
            ->assertSeeHtml('<div class="whitespace-pre-wrap text-xs">Do good, and do well.</div>')
            ->assertSeeHtml('<div class="whitespace-pre-wrap text-xs">Do good, and do well, together.</div>')
            // The old rendering showed the stored HTML source via var_export
            // inside <pre>: '<p>…</p>', Blade-escaped so the leading single
            // quote is &#039;. The snapshot detail below still shows the raw
            // JSON, which uses double quotes, so the &#039; form pins the
            // assertion to the compare view.
            ->assertDontSeeHtml('&#039;&lt;p&gt;Borak has always aimed')
            ->assertDontSeeHtml('&#039;&lt;p&gt;Do good, and do well');
    }

    public function test_history_snapshot_detail_stays_json_and_is_labelled(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create([
            'bio' => '<p>Borak has always aimed to redefine city living.</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($person, $manager, 'v1', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($manager);

        Livewire::test(PersonHistory::class, ['record' => $person->getRouteKey()])
            ->assertSee('Snapshot data')
            ->assertSee('complete stored snapshot')
            ->assertSee('shown as JSON');
    }
}
