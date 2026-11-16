<?php

namespace Tests\Feature\Projects;

use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_belongs_to_a_category_and_creator_and_updater(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);
        $creator = User::factory()->create();
        $updater = User::factory()->create();

        $project = Project::factory()->create([
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'updated_by' => $updater->id,
        ]);

        $this->assertSame($category->id, $project->category->id);
        $this->assertSame($creator->id, $project->creator->id);
        $this->assertSame($updater->id, $project->updater->id);
    }

    public function test_cover_reference_uses_the_media_reference_polymorphic_contract(): void
    {
        $project = Project::factory()->create();
        $media = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);

        MediaReference::create([
            'media_id' => $media->id,
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->id,
            'reference_field' => Project::MEDIA_FIELD_COVER,
            'sort_order' => 9,
        ]);

        $this->assertTrue($project->coverReference->exists());
        $this->assertSame($media->id, $project->coverReference->media_id);
        $this->assertSame(Media::class, $project->coverReference->media::class);
        $this->assertSame(Project::class, $project->coverReference->referenceable::class);
        $this->assertSame($project->id, $project->coverReference->referenceable->id);
    }

    public function test_gallery_references_are_ordered_by_sort_order(): void
    {
        $project = Project::factory()->create();
        $alpha = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);
        $beta = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);
        $gamma = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);

        MediaReference::create(['media_id' => $alpha->id, 'referenceable_type' => $project->getMorphClass(), 'referenceable_id' => $project->id, 'reference_field' => Project::MEDIA_FIELD_GALLERY, 'sort_order' => 20]);
        MediaReference::create(['media_id' => $beta->id, 'referenceable_type' => $project->getMorphClass(), 'referenceable_id' => $project->id, 'reference_field' => Project::MEDIA_FIELD_GALLERY, 'sort_order' => 10]);
        MediaReference::create(['media_id' => $gamma->id, 'referenceable_type' => $project->getMorphClass(), 'referenceable_id' => $project->id, 'reference_field' => Project::MEDIA_FIELD_GALLERY, 'sort_order' => 30]);

        $ordered = $project->galleryReferences()->get();

        $this->assertSame(
            [$beta->id, $alpha->id, $gamma->id],
            $ordered->map(fn (MediaReference $reference): int => $reference->media_id)->all(),
        );
    }

    public function test_gallery_references_with_the_same_sort_order_keep_a_stable_insertion_order(): void
    {
        $project = Project::factory()->create();
        $alpha = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);
        $beta = Media::factory()->create(['visibility' => Media::VISIBILITY_PUBLIC, 'category' => Media::CATEGORY_IMAGE]);

        MediaReference::create(['media_id' => $alpha->id, 'referenceable_type' => $project->getMorphClass(), 'referenceable_id' => $project->id, 'reference_field' => Project::MEDIA_FIELD_GALLERY, 'sort_order' => 1]);
        MediaReference::create(['media_id' => $beta->id, 'referenceable_type' => $project->getMorphClass(), 'referenceable_id' => $project->id, 'reference_field' => Project::MEDIA_FIELD_GALLERY, 'sort_order' => 1]);

        $ordered = $project->galleryReferences()->get();

        $this->assertSame(
            [$alpha->id, $beta->id],
            $ordered->map(fn (MediaReference $reference): int => $reference->media_id)->all(),
        );
    }

    public function test_published_scope_is_independent_of_category_activation_state(): void
    {
        $active = ProjectCategory::factory()->create(['slug' => 'residential', 'is_active' => true]);
        $inactive = ProjectCategory::factory()->create(['slug' => 'hospitality', 'is_active' => false]);

        Project::factory()->published()->create(['category_id' => $active->id]);
        Project::factory()->published()->create(['category_id' => $inactive->id]);

        $count = Project::query()->published()->count();

        // Deactivating a category hides it from controls and filters, but never
        // hides the projects already published under it.
        $this->assertSame(2, $count);
    }

    public function test_inactive_categories_are_excluded_from_active_scope(): void
    {
        ProjectCategory::factory()->create(['slug' => 'residential', 'is_active' => true]);
        ProjectCategory::factory()->create(['slug' => 'junk', 'is_active' => false]);

        $this->assertSame(
            ['residential'],
            ProjectCategory::query()->active()->pluck('slug')->all(),
        );
    }

    public function test_category_is_not_deletable_when_a_trashed_project_still_references_it(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        $project = Project::factory()->create(['category_id' => $category->id]);
        $project->delete();

        $this->assertFalse($category->isDeletable());
    }

    public function test_category_is_deletable_only_when_no_projects_reference_it(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        $this->assertTrue($category->isDeletable());

        Project::factory()->create(['category_id' => $category->id]);

        $this->assertFalse($category->isDeletable());
    }

    public function test_soft_deleted_projects_are_excluded_unless_explicitly_included(): void
    {
        $project = Project::factory()->create();

        $project->delete();

        $this->assertFalse(Project::query()->whereKey($project->id)->exists());
        $this->assertTrue(Project::query()->withTrashed()->whereKey($project->id)->exists());
    }

    public function test_publication_scope_reflects_status_and_timestamp(): void
    {
        $draft = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);
        $published = Project::factory()->published()->create();

        $this->assertTrue(Project::query()->draft()->whereKey($draft->id)->exists());
        $this->assertTrue(Project::query()->published()->whereKey($published->id)->exists());
        $this->assertFalse(Project::query()->published()->whereKey($draft->id)->exists());
    }
}
