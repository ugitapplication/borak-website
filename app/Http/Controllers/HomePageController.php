<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class HomePageController extends Controller
{
    public function __invoke(): View
    {
        $featuredProjects = $this->featuredProjects();

        $page = Page::query()
            ->published()
            ->where('slug', config('pages.home_slug', 'home'))
            ->first();

        if (! $page instanceof Page) {
            return view('pages.home-fallback', [
                'featuredProjects' => $featuredProjects,
            ]);
        }

        return view('pages.show', [
            'page' => $page,
            'preview' => false,
            'featuredProjects' => $featuredProjects,
        ]);
    }

    /**
     * Featured projects use the existing `featured` and `ordered` scopes so
     * admins control selection and position without a new field.
     *
     * @return Collection<int, Project>
     */
    private function featuredProjects(): Collection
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
