<?php

namespace App\Support\Search;

use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * Database search across published public content (Phase 4 scope).
 *
 * Searches published Pages (title, excerpt), published Projects (name,
 * short description, address, city, area) and published, public
 * InvestorDocuments (title, summary). Drafts, scheduled records and
 * gated documents are never returned. Full-text / Scout is a Phase 5
 * decision — this is plain LIKE search, which is enough at current
 * content volumes and needs no new infrastructure.
 */
final class SiteSearch
{
    public const MAX_QUERY_LENGTH = 100;

    public const MIN_QUERY_LENGTH = 2;

    public const PER_GROUP_LIMIT = 10;

    /**
     * @return array{pages: Collection<int, Page>, projects: Collection<int, Project>, documents: Collection<int, InvestorDocument>, total: int}
     */
    public function search(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < self::MIN_QUERY_LENGTH || mb_strlen($query) > self::MAX_QUERY_LENGTH) {
            return ['pages' => collect(), 'projects' => collect(), 'documents' => collect(), 'total' => 0];
        }

        $like = '%'.str_replace(['%', '_', '\\'], ['\\%', '\\_', '\\\\'], $query).'%';

        $pages = Page::query()
            ->published()
            ->where(function ($where) use ($like): void {
                $where->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like);
            })
            ->orderBy('title')
            ->limit(self::PER_GROUP_LIMIT)
            ->get(['id', 'title', 'slug', 'excerpt', 'updated_at']);

        $projects = Project::query()
            ->published()
            ->where(function ($where) use ($like): void {
                $where->where('name', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('area', 'like', $like);
            })
            ->ordered()
            ->limit(self::PER_GROUP_LIMIT)
            ->get(['id', 'name', 'slug', 'short_description', 'city', 'area', 'updated_at']);

        $documents = InvestorDocument::query()
            ->published()
            ->where('is_gated', false)
            ->where(function ($where) use ($like): void {
                $where->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            })
            ->ordered()
            ->limit(self::PER_GROUP_LIMIT)
            ->get(['id', 'title', 'summary', 'updated_at']);

        return [
            'pages' => $pages,
            'projects' => $projects,
            'documents' => $documents,
            'total' => $pages->count() + $projects->count() + $documents->count(),
        ];
    }
}
