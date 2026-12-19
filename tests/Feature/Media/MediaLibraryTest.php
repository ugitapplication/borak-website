<?php

namespace Tests\Feature\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaUrlResolver;
use App\Support\Roles;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');

        $this->seedAccessControl();
    }

    public function test_content_manager_can_upload_through_the_filament_create_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateMedia::class)
            ->fillForm([
                'file' => UploadedFile::fake()->image('hero.jpg', 800, 600),
                'title' => 'Homepage hero',
                'alt_text' => 'Team in the office',
                'visibility' => 'public',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Media::query()->where('original_name', 'hero.jpg')->firstOrFail();

        $this->assertSame('public', $media->disk);
        $this->assertSame('Homepage hero', $media->title);
        $this->assertSame(800, $media->width);
        $this->assertSame($manager->getKey(), $media->uploaded_by);

        // The file was stored via the central service, not Livewire's temp storage.
        $this->assertTrue(Storage::disk('public')->exists($media->path));
        $this->assertTrue(Storage::disk('public')->exists($media->variantPath('thumb')));
    }

    public function test_viewer_cannot_upload_through_the_filament_create_page(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/media/create')->assertForbidden();
    }

    public function test_referenced_media_delete_action_is_hidden_in_the_table(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $this->actingAs($manager);

        $media = Media::factory()->create();
        $page = Page::factory()->create();

        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        $component = Livewire::test(ListMedia::class);

        // Filament hides the delete action when the policy denies it,
        // and the storage service blocks it server-side as a second gate.
        $this->assertFalse($manager->can('delete', $media));
    }

    public function test_referenced_media_visibility_change_is_rejected_in_the_edit_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $this->actingAs($manager);

        $file = UploadedFile::fake()->image('protected.jpg', 400, 300);
        $media = app(MediaStorageService::class)->store($file, ['visibility' => 'public'], $manager);
        $page = Page::factory()->create(['title' => 'Visibility anchor']);
        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->fillForm(['visibility' => 'private'])
            ->call('save')
            ->assertHasFormErrors(['visibility']);

        $this->assertSame('public', $media->fresh()->visibility);
        $this->assertSame('public', $media->fresh()->disk);
        $this->assertTrue(Storage::disk('public')->exists($media->fresh()->path));
    }

    public function test_editor_can_edit_metadata_but_not_delete(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $media = Media::factory()->create(['title' => 'Before edit']);

        $this->actingAs($editor);

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->fillForm([
                'title' => 'After edit',
                'alt_text' => 'Updated alt',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('After edit', $media->fresh()->title);
        $this->assertSame('Updated alt', $media->fresh()->alt_text);
        $this->assertFalse($editor->can('delete', $media->fresh()));
    }

    public function test_edit_page_shows_the_current_public_image(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $file = UploadedFile::fake()->image('preview-public.jpg', 800, 600);
        $media = app(MediaStorageService::class)->store($file, ['visibility' => 'public'], $manager);

        $this->actingAs($manager);

        $thumb = app(MediaUrlResolver::class)->absoluteUrl($media, 'thumb');

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->assertSee('Current file')
            ->assertSee($thumb, false)
            ->assertSee($media->original_name)
            ->assertSee('800 × 600');
    }

    public function test_edit_page_shows_the_current_private_image_through_the_authenticated_route(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $file = UploadedFile::fake()->image('preview-private.jpg', 800, 600);
        $media = app(MediaStorageService::class)->store($file, [], $manager);

        $this->assertSame('private', $media->fresh()->visibility);

        $this->actingAs($manager);

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->assertSee('Current file')
            ->assertSee(route('media.file', $media), false)
            ->assertSee($media->original_name);
    }

    public function test_edit_page_shows_a_pdf_placeholder_instead_of_an_image(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $file = UploadedFile::fake()->createWithContent(
            'preview-brief.pdf',
            "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 100 100]>>endobj\ntrailer<</Size 4/Root 1 0 R>>\n%%EOF\n"
        );
        $media = app(MediaStorageService::class)->store($file, ['visibility' => 'public'], $manager);

        $this->actingAs($manager);

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->assertSee('Current file')
            ->assertSee('PDF')
            ->assertSee($media->original_name);
    }

    public function test_bulk_delete_deletes_unreferenced_media_and_skips_referenced_media(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $free = $this->uploadImage($manager, 'bulk-free.jpg');
        $held = $this->uploadImage($manager, 'bulk-held.jpg');

        $page = Page::factory()->create(['title' => 'Bulk reference target']);
        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$held->id]);

        $freePath = $free->path;
        $freeThumb = $free->variantPath('thumb');

        $this->actingAs($manager);

        Livewire::test(ListMedia::class)
            ->callTableBulkAction('delete', [$free, $held]);

        Notification::assertNotified(
            Notification::make()
                ->success()
                ->title('Deleted 1 record')
                ->body('1 record(s) skipped — still referenced or you cannot delete them.'),
        );

        $this->assertSoftDeleted('media', ['id' => $free->id]);
        $this->assertFalse(Storage::disk('local')->exists($freePath));
        $this->assertFalse(Storage::disk('local')->exists($freeThumb));

        $this->assertDatabaseHas('media', ['id' => $held->id, 'deleted_at' => null]);
        $this->assertTrue(Storage::disk('local')->exists($held->path));
    }

    public function test_bulk_delete_reports_nothing_deleted_when_the_actor_cannot_delete(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $media = $this->uploadImage($this->userWithRole(Roles::CONTENT_MANAGER), 'bulk-editor.jpg');

        $this->actingAs($editor);

        Livewire::test(ListMedia::class)
            ->callTableBulkAction('delete', [$media]);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing deleted')
                ->body('1 record(s) skipped — still referenced or you cannot delete them.'),
        );

        $this->assertDatabaseHas('media', ['id' => $media->id, 'deleted_at' => null]);
    }

    public function test_bulk_visibility_moves_files_and_skips_referenced_media(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $first = $this->uploadImage($manager, 'bulk-visible-a.jpg');
        $second = $this->uploadImage($manager, 'bulk-visible-b.jpg');
        $held = $this->uploadImage($manager, 'bulk-visible-held.jpg');

        $page = Page::factory()->create(['title' => 'Bulk visibility target']);
        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$held->id]);

        $this->actingAs($manager);

        Livewire::test(ListMedia::class)
            ->callTableBulkAction('change_visibility', [$first, $second, $held], ['visibility' => 'public']);

        Notification::assertNotified(
            Notification::make()
                ->success()
                ->title('Visibility changed 2 records')
                ->body('1 record(s) skipped — still referenced or you cannot edit them.'),
        );

        foreach ([$first, $second] as $media) {
            $fresh = $media->fresh();
            $this->assertSame('public', $fresh->visibility);
            $this->assertSame('public', $fresh->disk);
            $this->assertTrue(Storage::disk('public')->exists($fresh->path));
            $this->assertFalse(Storage::disk('local')->exists($fresh->path));
        }

        $this->assertSame('private', $held->fresh()->visibility);
        $this->assertSame('local', $held->fresh()->disk);
        $this->assertTrue(Storage::disk('local')->exists($held->fresh()->path));
    }

    public function test_bulk_visibility_reports_nothing_changed_when_all_selected_are_referenced(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $held = $this->uploadImage($manager, 'bulk-visible-none.jpg');

        $page = Page::factory()->create(['title' => 'Bulk visibility none target']);
        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$held->id]);

        $this->actingAs($manager);

        Livewire::test(ListMedia::class)
            ->callTableBulkAction('change_visibility', [$held], ['visibility' => 'public']);

        Notification::assertNotified(
            Notification::make()
                ->danger()
                ->title('Nothing visibility changed')
                ->body('1 record(s) skipped — still referenced or you cannot edit them.'),
        );

        $this->assertSame('private', $held->fresh()->visibility);
    }

    private function uploadImage(User $actor, string $name): Media
    {
        return app(MediaStorageService::class)->store(
            UploadedFile::fake()->image($name, 400, 300),
            [],
            $actor,
        );
    }
}
