<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyLeadershipController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicProjectController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePageController::class)->name('home');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

/*
|--------------------------------------------------------------------------
| Public company
|--------------------------------------------------------------------------
|
| `/company` is a reserved slug served by a developer-controlled template
| from structured CompanyProfile fields. `/company/leadership` renders only
| currently published leadership records; drafts and deleted people are never
| reachable.
|
*/

Route::get('/company', CompanyController::class)->name('company.index');

Route::get('/company/leadership', CompanyLeadershipController::class)
    ->name('company.leadership');

/*
|--------------------------------------------------------------------------
| Public projects
|--------------------------------------------------------------------------
|
| Publication and soft-delete rules are enforced by the `published` scope
| and the models' soft deletes, so a draft or deleted project can never be
| reached through a guessed slug.
|
*/

Route::get('/projects', [PublicProjectController::class, 'index'])
    ->name('projects.index');

Route::get('/projects/{slug}', [PublicProjectController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('projects.show');

Route::get('/projects/{slug}/construction-progress', [PublicProjectController::class, 'constructionProgress'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('projects.construction-progress');

/*
|--------------------------------------------------------------------------
| Public contact
|--------------------------------------------------------------------------
|
| Exposes verified settings and office data. Enquiry submission is a later
| phase. `contact` is a reserved slug, so no CMS page can claim this path.
|
*/

Route::get('/contact', ContactController::class)->name('contact');

/*
|--------------------------------------------------------------------------
| Draft preview
|--------------------------------------------------------------------------
|
| Preview is protected by authentication and the Page policy. No public token
| is issued, so an anonymous visitor can never guess their way into a draft.
|
*/

Route::get('/admin/pages/{page}/preview', PagePreviewController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('admin.pages.preview');

/*
|--------------------------------------------------------------------------
| Private media files
|--------------------------------------------------------------------------
|
| Served exclusively through authentication and the media.view permission.
| The underlying storage path is never exposed to the client.
|
*/

Route::get('/media/{media}/file', [MediaFileController::class, 'show'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('media.file');

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
|
| Registered last so application and module routes always win. The slug
| pattern excludes reserved system paths a second time at the routing layer.
|
*/

$reservedSlugs = implode('|', array_map(
    static fn (string $slug): string => preg_quote($slug, '/'),
    array_unique([
        ...config('pages.reserved_slugs', []),
        (string) config('pages.home_slug', 'home'),
    ]),
));

Route::get('/{slug}', [PublicPageController::class, 'show'])
    ->where('slug', '(?!('.$reservedSlugs.')$)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
