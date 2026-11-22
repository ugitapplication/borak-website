<?php

namespace App\Http\Controllers\VisualEditor;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Models\Project;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Entity search for the visual editor's EntityPicker field.
 *
 * Returns published projects and people only — drafts are never offered
 * as link targets, so an editor cannot link a page to unpublished content.
 * Search is by name (and area for projects, title for people).
 */
final class EntityController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Gate::allows(Permissions::PAGES_VIEW), 403);

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['project', 'person'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        if ($validated['type'] === 'project') {
            $rows = Project::query()
                ->where('publication_status', PublicationStatus::Published)
                ->when($query !== '', function ($builder) use ($query): void {
                    $builder->where(function ($nested) use ($query): void {
                        $nested->where('name', 'like', '%'.$query.'%')
                            ->orWhere('area', 'like', '%'.$query.'%')
                            ->orWhere('city', 'like', '%'.$query.'%');
                    });
                })
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'area', 'city']);

            $data = $rows->map(static fn (Project $project): array => [
                'id' => (int) $project->getKey(),
                'label' => (string) $project->name,
                'subtitle' => collect([$project->area, $project->city])
                    ->filter(fn ($value): bool => filled($value))
                    ->implode(', '),
            ])->all();

            return response()->json(['data' => $data]);
        }

        $rows = Person::query()
            ->where('publication_status', PublicationStatus::Published)
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($nested) use ($query): void {
                    $nested->where('name', 'like', '%'.$query.'%')
                        ->orWhere('position_title', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('display_order')
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'position_title']);

        $data = $rows->map(static fn (Person $person): array => [
            'id' => (int) $person->getKey(),
            'label' => (string) $person->name,
            'subtitle' => (string) ($person->position_title ?? ''),
        ])->all();

        return response()->json(['data' => $data]);
    }
}
