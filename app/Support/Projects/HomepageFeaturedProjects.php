<?php

namespace App\Support\Projects;

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

/**
 * Featured projects for the legacy HTML homepage strip.
 *
 * The blocks-mode homepage does not use this query: featured project content
 * is authored explicitly with a Project Grid block. Keeping the lookup in one
 * place lets the public controller and the authenticated preview serve the
 * same payload.
 */
final class HomepageFeaturedProjects
{
    /**
     * @return Collection<int, Project>
     */
    public function __invoke(): Collection
    {
        return Project::query()
            ->published()
            ->featured()
            ->with(['category', 'coverReference.media'])
            ->ordered()
            ->limit(3)
            ->get();
    }
}
