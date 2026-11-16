<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\View\View;

class HomePageController extends Controller
{
    public function __invoke(): View
    {
        $page = Page::query()
            ->published()
            ->where('slug', config('pages.home_slug', 'home'))
            ->first();

        if (! $page instanceof Page) {
            return view('pages.home-fallback');
        }

        return view('pages.show', [
            'page' => $page,
            'preview' => false,
        ]);
    }
}
