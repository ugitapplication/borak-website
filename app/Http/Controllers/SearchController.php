<?php

namespace App\Http\Controllers;

use App\Support\Search\SiteSearch;
use App\Support\Seo\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Site search (Phase 4): DB LIKE search across published pages, projects
 * and public investor documents.
 *
 * The results page is `noindex, follow` — a search query is not content
 * and must never be indexed. A query shorter than 2 characters or longer
 * than 100 is shown as an empty search, not a validation redirect, so
 * the page itself always renders.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, SiteSearch $search, SeoService $seo): View
    {
        $query = trim((string) $request->query('q', ''));

        $results = $search->search($query);

        return view('search.index', [
            'query' => $query,
            'tooShort' => $query !== '' && mb_strlen($query) < SiteSearch::MIN_QUERY_LENGTH,
            'tooLong' => mb_strlen($query) > SiteSearch::MAX_QUERY_LENGTH,
            'pages' => $results['pages'],
            'projects' => $results['projects'],
            'documents' => $results['documents'],
            'total' => $results['total'],
            'seo' => $seo->forSearch($query)->toArray(),
        ]);
    }
}
