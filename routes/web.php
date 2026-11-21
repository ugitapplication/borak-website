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
| Visual Editor
|--------------------------------------------------------------------------
|
| The React Visual Editor is served at an authenticated admin route. The
| document and manifest APIs return JSON for the React canvas. Draft content
| is never exposed through public routes.
*/

use App\Http\Controllers\VisualEditor\DocumentController;
use App\Http\Controllers\VisualEditor\ManifestController;
use App\Models\Page;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;

Route::get('/admin/pages/{page}/visual-editor', function (Page $page) {
    abort_unless(Gate::allows(Permissions::PAGES_VIEW, $page), 403);

    return view('visual-editor.editor', ['page' => $page]);
})->middleware([
    EnsureUserIsActive::class,
    FilamentAuthenticate::class,
])->name('admin.pages.visual-editor');

Route::get('/api/visual-editor/pages/{page}/document', DocumentController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.document');

Route::get('/api/visual-editor/manifest', ManifestController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.manifest');

/*
|--------------------------------------------------------------------------
| Visual Editor write operations (VE-5)
|
| Save, autosave, review workflow, publication and preview snapshot
| endpoints. All require Filament authentication and an active user.
*/

use App\Http\Controllers\VisualEditor\MediaController;

Route::post('/api/visual-editor/pages/{page}/save', [DocumentController::class, 'save'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:60,1',
    ])
    ->name('api.visual-editor.save');

Route::post('/api/visual-editor/pages/{page}/preview-snapshot', [DocumentController::class, 'previewSnapshot'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:30,1',
    ])
    ->name('api.visual-editor.preview-snapshot');

Route::post('/api/visual-editor/pages/{page}/submit', [DocumentController::class, 'submit'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:30,1',
    ])
    ->name('api.visual-editor.submit');

Route::post('/api/visual-editor/pages/{page}/approve', [DocumentController::class, 'approve'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:30,1',
    ])
    ->name('api.visual-editor.approve');

Route::post('/api/visual-editor/pages/{page}/request-changes', [DocumentController::class, 'requestChanges'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:30,1',
    ])
    ->name('api.visual-editor.request-changes');

Route::post('/api/visual-editor/pages/{page}/publish', [DocumentController::class, 'publish'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:20,1',
    ])
    ->name('api.visual-editor.publish');

Route::get('/api/visual-editor/pages/{page}/review-status', [DocumentController::class, 'reviewStatus'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.review-status');

Route::get('/api/visual-editor/media', MediaController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.media');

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
