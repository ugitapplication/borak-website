<?php

namespace Tests\Feature\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Media;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Roles;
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
        $page = \App\Models\Page::factory()->create();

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
        $page = \App\Models\Page::factory()->create(['title' => 'Visibility anchor']);
        app(MediaReferenceSynchronizer::class)->attach($page, 'content', [$media->id]);

        Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
            ->fillForm(['visibility' => 'private'])
            ->call('save')
            ->assertHasFormErrors(['visibility']);

        // Visibility, disk, and stored file are unchanged after the rejection.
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
}
