<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PagePreviewController extends Controller
{
    public function __invoke(Page $page): View
    {
        Gate::authorize('view', $page);

        return view('pages.show', [
            'page' => $page,
            'preview' => true,
        ]);
    }
}
