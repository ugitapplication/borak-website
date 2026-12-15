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
        // The About page lives at /about-us now. An earlier consolidation
        // redirected that address to /company; that record would shadow
        // the live page (redirects win over the CMS catch-all), so it is
        // removed wherever a previous run created it.
        Redirect::query()->where('source_path', '/about-us')->delete();

        $this->redirect('/company-profile', '/about-us', 'Legacy company profile address; the profile is a section of the About page.');

        // The Governance index pages are retired: the hub lists document
        // titles that link straight to each document's dedicated page.
        $this->redirect('/governance/code-of-conduct', '/governance', 'The Code of Conduct index page is retired; documents live on the Governance hub.');
        $this->redirect('/governance/compliance', '/governance', 'The Compliance index page is retired; documents live on the Governance hub.');
        $this->redirect('/governance/policies', '/governance', 'The Policies index page is retired; documents live on the Governance hub.');

        // The leaders' messages are sections of the About page now.
        $this->redirect('/company/message-chairperson', '/about-us#message-chairperson', 'The Chairperson’s message is a section of the About page.');
        $this->redirect('/company/message-md', '/about-us#message-md', 'The Managing Director’s message is a section of the About page.');

        // Phase 0 redirect map (docs/REDIRECT_MAP.md): old static-site URLs.
        // Drafts only — is_active is false until cutover (Phase 6), so the
        // live site keeps serving its own pages until then.
        $this->draftRedirect('/projects.html', '/projects', 'Old static projects page.');
        $this->draftRedirect('/about.html', '/about-us', 'Old static about page.');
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
