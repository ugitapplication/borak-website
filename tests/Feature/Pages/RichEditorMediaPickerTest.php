<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\RichEditor\MediaPicker\MediaPickerAction;
use App\Filament\RichEditor\MediaPicker\MediaPickerTable;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use App\Support\Roles;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase B: the Media Library picker inserts existing public images into the
 * RichEditor without ever trusting a client-supplied URL or record state.
 */
class RichEditorMediaPickerTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function page(): Page
    {
        return Page::factory()->create(['template' => 'default']);
    }

    private function picker(): TestAction
    {
        return TestAction::make('mediaPicker')->schemaComponent('content', 'form');
    }

    /**
     * A user who can edit pages but cannot browse the Media Library.
     */
    private function userWithoutMediaView(): User
    {
        Role::findByName(Roles::EDITOR)
            ->revokePermissionTo(Permissions::MEDIA_VIEW);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = $this->userWithRole(Roles::EDITOR);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return $user;
    }

    public function test_authorized_user_can_mount_the_picker(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->assertActionMounted($this->picker());
    }

    public function test_user_without_media_view_cannot_mount_the_picker(): void
    {
        $editor = $this->userWithoutMediaView();

        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->assertActionNotMounted($this->picker())
            ->assertNotDispatched('run-rich-editor-commands');
    }

    public function test_picker_is_hidden_from_users_without_media_view(): void
    {
        $plugin = MediaImagePlugin::make();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));
        $this->assertSame([['mediaPicker']], $plugin->getEnabledToolbarButtons());
        $this->assertSame([], $plugin->getDisabledToolbarButtons());

        $editor = $this->userWithoutMediaView();
        $this->actingAs($editor);

        $this->assertSame([], $plugin->getEnabledToolbarButtons());
    }

    public function test_picker_query_only_returns_public_images(): void
    {
        $publicImage = Media::factory()->public()->create();
        Media::factory()->create(); // private image
        Media::factory()->public()->document()->create();

        $ids = MediaPickerTable::query()->pluck('id')->all();

        $this->assertSame([$publicImage->getKey()], $ids);
    }

    public function test_soft_deleted_public_images_are_not_listed_or_selectable(): void
    {
        $media = Media::factory()->public()->create();
        app(MediaStorageService::class)->delete($media);

        $this->assertSame([], MediaPickerTable::query()->pluck('id')->all());
        $this->assertNull(MediaPickerAction::resolvePublicImage((string) $media->getKey()));

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->fillForm(['media_id' => (string) $media->getKey()])
            ->callMountedAction()
            ->assertNotDispatched('run-rich-editor-commands')
            ->assertNotified('That image is not available');
    }

    public function test_private_images_are_rejected_server_side(): void
    {
        $privateImage = Media::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->fillForm(['media_id' => (string) $privateImage->getKey()])
            ->callMountedAction()
            ->assertNotDispatched('run-rich-editor-commands')
            ->assertNotified('That image is not available');
    }

    public function test_documents_are_rejected_server_side(): void
    {
        $document = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->fillForm(['media_id' => (string) $document->getKey()])
            ->callMountedAction()
            ->assertNotDispatched('run-rich-editor-commands')
            ->assertNotified('That image is not available');
    }

    public function test_missing_and_invalid_media_ids_are_rejected(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        foreach (['999999', 'abc', '-1', '1.5'] as $invalidId) {
            $this->assertNull(
                MediaPickerAction::resolvePublicImage($invalidId),
                "Media ID [{$invalidId}] should not resolve.",
            );

            Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
                ->mountAction($this->picker())
                ->fillForm(['media_id' => $invalidId])
                ->callMountedAction()
                ->assertNotDispatched('run-rich-editor-commands')
                ->assertNotified('That image is not available');
        }
    }

    public function test_inserting_an_image_dispatches_the_expected_command(): void
    {
        $media = Media::factory()->public()->create([
            'alt_text' => 'Sunset over the bay',
            'title' => 'Sunset',
            'original_name' => 'sunset.jpg',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $expectedUrl = app(MediaUrlResolver::class)->url($media, 'medium');

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->fillForm([
                'media_id' => (string) $media->getKey(),
                'alt' => 'Edited alt text',
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertDispatched(
                'run-rich-editor-commands',
                function (string $event, array $params) use ($media, $expectedUrl): bool {
                    $command = $params['commands'][0] ?? [];
                    $attrs = $command['arguments'][0]['attrs'] ?? [];

                    return ($command['name'] ?? null) === 'insertContent'
                        && ($command['arguments'][0]['type'] ?? null) === 'image'
                        && ($attrs['src'] ?? null) === $expectedUrl
                        && ($attrs['alt'] ?? null) === 'Edited alt text'
                        && ($attrs['dataMediaId'] ?? null) === (string) $media->getKey();
                },
            );
    }

    public function test_inserting_an_image_dispatches_a_root_relative_url_for_the_application_disk(): void
    {
        Storage::fake('public', ['url' => config('app.url').'/storage']);

        $media = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker())
            ->fillForm(['media_id' => (string) $media->getKey()])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertDispatched(
                'run-rich-editor-commands',
                function (string $event, array $params) use ($media): bool {
                    $attrs = $params['commands'][0]['arguments'][0]['attrs'] ?? [];

                    return ($attrs['src'] ?? null) === '/storage/'.$media->variantPath('medium')
                        && ($attrs['dataMediaId'] ?? null) === (string) $media->getKey();
                },
            );
    }

    public function test_alt_text_is_prefilled_from_alt_then_title_then_file_name(): void
    {
        $withAlt = Media::factory()->public()->create([
            'alt_text' => 'Alt text wins',
            'title' => 'Title loses',
            'original_name' => 'file.jpg',
        ]);
        $withTitle = Media::factory()->public()->create([
            'alt_text' => null,
            'title' => 'Title fallback',
            'original_name' => 'file.jpg',
        ]);
        $fileNameOnly = Media::factory()->public()->create([
            'alt_text' => null,
            'title' => null,
            'original_name' => 'original-name.jpg',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $expected = [
            $withAlt->getKey() => 'Alt text wins',
            $withTitle->getKey() => 'Title fallback',
            $fileNameOnly->getKey() => 'original-name.jpg',
        ];

        foreach ($expected as $mediaId => $alt) {
            Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
                ->mountAction($this->picker())
                ->fillForm(['media_id' => (string) $mediaId])
                ->callMountedAction()
                ->assertDispatched(
                    'run-rich-editor-commands',
                    fn (string $event, array $params): bool => ($params['commands'][0]['arguments'][0]['attrs']['alt'] ?? null) === $alt,
                );
        }
    }

    public function test_editor_selection_is_preserved_through_the_action(): void
    {
        $media = Media::factory()->public()->create();
        $selection = ['type' => 'text', 'anchor' => 7, 'head' => 7];

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()])
            ->mountAction($this->picker()->arguments(['editorSelection' => $selection]))
            ->fillForm(['media_id' => (string) $media->getKey()])
            ->callMountedAction()
            ->assertDispatched(
                'run-rich-editor-commands',
                fn (string $event, array $params): bool => ($params['editorSelection'] ?? null) === $selection,
            );
    }

    public function test_dismissing_the_picker_inserts_nothing_and_leaves_the_toolbar_intact(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $test = Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()]);

        $test->mountAction($this->picker())
            ->unmountAction()
            ->assertNotDispatched('run-rich-editor-commands');

        $component = $test->instance()->getSchema('form')->getComponent('content');

        $buttons = $component->getToolbarButtons();

        $toolbar = [];
        array_walk_recursive($buttons, function ($value) use (&$toolbar): void {
            if (is_string($value)) {
                $toolbar[] = $value;
            }
        });

        $this->assertContains('mediaPicker', $toolbar);
        $this->assertNotContains('attachFiles', $toolbar);
        $this->assertFalse($component->hasFileAttachments());
    }
}
