<?php

namespace Database\Seeders;

use App\Enums\RedirectStatusCode;
use App\Models\Redirect;
use Illuminate\Database\Seeder;

/**
 * Initial public URL redirects.
 *
 * Kept as a seeder (not a migration) so the test database is not forced to
 * carry production routing decisions: tests that need a redirect create one
 * explicitly, and this seeder is what a deployment runs once.
 *
 * `/land-owners` is intentionally absent: its replacement (`/landowners`)
 * does not exist yet, so the live page must keep serving.
 */
class RedirectSeeder extends Seeder
{
    public function run(): void
    {
        $this->redirect('/about-us', '/company', 'Consolidated into the company profile.');
        $this->redirect('/company-profile', '/company', 'Legacy company profile address.');

        // Phase 0 redirect map (docs/REDIRECT_MAP.md): old static-site URLs.
        // Drafts only — is_active is false until cutover (Phase 6), so the
        // live site keeps serving its own pages until then.
        $this->draftRedirect('/projects.html', '/projects', 'Old static projects page.');
        $this->draftRedirect('/about.html', '/company', 'Old static about page.');
        $this->draftRedirect('/investors-information.html', '/investors', 'Old static investors page. The /investors hub itself is built in Phase 1.');
    }

    private function redirect(string $source, string $target, string $note): void
    {
        Redirect::query()->updateOrCreate(
            ['source_path' => $source],
            [
                'target_url' => $target,
                'status_code' => RedirectStatusCode::PermanentlyMoved,
                'is_active' => true,
                'note' => $note,
            ],
        );
    }

    private function draftRedirect(string $source, string $target, string $note): void
    {
        Redirect::query()->updateOrCreate(
            ['source_path' => $source],
            [
                'target_url' => $target,
                'status_code' => RedirectStatusCode::PermanentlyMoved,
                'is_active' => false,
                'note' => 'DRAFT — activate at cutover (Phase 6). '.$note,
            ],
        );
    }
}
