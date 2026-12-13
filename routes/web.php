<?php

use App\Http\Controllers\BuyersController;
use App\Http\Controllers\CareersController;
use App\Http\Controllers\CompanyLeadershipController;
use App\Http\Controllers\CompanySubpageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\JobApplicationCvController;
use App\Http\Controllers\LandownerController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\PopupNoticeController;
use App\Http\Controllers\ProjectPreviewController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicProjectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePageController::class)->name('home');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-projects.xml', [SitemapController::class, 'projects'])->name('sitemap.projects');
Route::get('/sitemap-documents.xml', [SitemapController::class, 'documents'])->name('sitemap.documents');
Route::get('/sitemap', [SitemapController::class, 'human'])->name('sitemap.human');

Route::get('/search', SearchController::class)->name('search.index');

/*
|--------------------------------------------------------------------------
| Public company
|--------------------------------------------------------------------------
|
| The company story lives on the About page — a CMS page at `/about-us`
| served by the page catch-all below. `/company` permanently redirects
| there; it is a reserved slug so no CMS page can claim the address.
| `/company/leadership` renders only currently published leadership
| records; drafts and deleted people are never reachable. Each
| published person also has a detail page at
| `/company/leadership/{slug}`. `/company/board-of-directors` is the
| canonical board address for filings and the annual report — it
| redirects to the board section of the same page, so there is never
| a second copy of the board list.
|
| The Chairperson's and Managing Director's messages used to live at
| `/company/message-chairperson` and `/company/message-md`; they are
| sections of the About page now, and RedirectSeeder points the old
| addresses at the matching About anchors.
|
*/

Route::redirect('/company', '/about-us', 301);

Route::get('/company/leadership', CompanyLeadershipController::class)
    ->name('company.leadership');

Route::get('/company/leadership/{slug}', [CompanyLeadershipController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('company.leadership.show');

Route::redirect('/company/board-of-directors', '/company/leadership#board-of-directors', 301);

/*
|--------------------------------------------------------------------------
| Company sub-pages (Phase 1)
|--------------------------------------------------------------------------
|
| Business units and group pages are CMS pages whose public address is
| `/company/<slug>`. They are drafts until verified content is supplied;
| a draft is never reachable here.
|
*/

Route::get('/company/business-units', [CompanySubpageController::class, 'show'])
    ->defaults('slug', 'business-units')
    ->name('company.business-units');

Route::get('/company/group', [CompanySubpageController::class, 'show'])
    ->defaults('slug', 'group')
    ->name('company.group');

/*
|--------------------------------------------------------------------------
| Investors & Governance (Phase 1)
|--------------------------------------------------------------------------
|
| Documents list only published, approved records; drafts and gated files
| are never advertised. Downloads stream from storage after the published
| and gating checks in the controller.
|
*/

Route::get('/investors', [InvestorController::class, 'index'])->name('investors.index');
Route::get('/investors/financials', [InvestorController::class, 'financials'])->name('investors.financials');
Route::get('/investors/annual-reports', [InvestorController::class, 'annualReports'])->name('investors.annual-reports');
Route::get('/investors/agm', [InvestorController::class, 'agm'])->name('investors.agm');
Route::get('/investors/dividends', [InvestorController::class, 'dividends'])->name('investors.dividends');
Route::get('/investors/shareholding', [InvestorController::class, 'shareholding'])->name('investors.shareholding');
Route::get('/investors/ipo', [InvestorController::class, 'ipo'])->name('investors.ipo');
Route::get('/investors/disclosures', [InvestorController::class, 'disclosures'])->name('investors.disclosures');
Route::get('/investors/price-sensitive', [InvestorController::class, 'priceSensitive'])->name('investors.price-sensitive');
Route::get('/investors/contact', [InvestorController::class, 'contact'])->name('investors.contact');
Route::get('/investors/documents/{document}/download', [InvestorController::class, 'download'])->name('investors.documents.download');
Route::get('/investors/documents/{document}/preview', [InvestorController::class, 'preview'])->name('investors.documents.preview');
Route::get('/investors/documents/{document}/notice-download', [InvestorController::class, 'noticeDownload'])->name('investors.documents.notice-download');
Route::get('/investors/documents/{document}/notice-preview', [InvestorController::class, 'noticePreview'])->name('investors.documents.notice-preview');

/*
|--------------------------------------------------------------------------
| Popup notice PDF
|--------------------------------------------------------------------------
|
| The PDF a popup notice embeds: inline preview for the popup itself,
| plus a download for visitors whose browser cannot embed a PDF. The
| notice must be live right now and the file public — a draft notice's
| PDF is never reachable here.
|
*/

Route::get('/notices/{notice}/preview', [PopupNoticeController::class, 'preview'])->name('notices.preview');
Route::get('/notices/{notice}/download', [PopupNoticeController::class, 'download'])->name('notices.download');

/*
|--------------------------------------------------------------------------
| Admin preview/download of investor documents
|--------------------------------------------------------------------------
|
| The public routes above 404 unpublished documents — by design — so an
| editor checking their own draft needs a permission-checked route
| instead. The panel's own auth middleware sends guests to the admin
| login; the controller then enforces the `investor_documents.view`
| gate. The public gate is untouched.
|
*/

Route::middleware([
    EnsureUserIsActive::class,
    FilamentAuthenticate::class,
])->prefix('admin/investor-documents')->name('admin.investor-documents.')->group(function (): void {
    Route::get('/{document}/download', [InvestorController::class, 'adminDownload'])->name('download');
    Route::get('/{document}/preview', [InvestorController::class, 'adminPreview'])->name('preview');
});

/*
|--------------------------------------------------------------------------
| Admin preview/download of popup notice PDFs
|--------------------------------------------------------------------------
|
| The public routes above 404 unpublished notices — by design — so an
| editor checking their own draft needs a permission-checked route
| instead. The panel's own auth middleware sends guests to the admin
| login; the controller then enforces the `popup_notices.view` gate.
| The public gate is untouched.
|
*/

Route::middleware([
    EnsureUserIsActive::class,
    FilamentAuthenticate::class,
])->prefix('admin/popup-notices')->name('admin.popup-notices.')->group(function (): void {
    Route::get('/{notice}/download', [PopupNoticeController::class, 'adminDownload'])->name('download');
    Route::get('/{notice}/preview', [PopupNoticeController::class, 'adminPreview'])->name('preview');
});

Route::get('/governance', [GovernanceController::class, 'index'])->name('governance.index');
Route::get('/governance/committees', [GovernanceController::class, 'committees'])->name('governance.committees');
Route::get('/governance/committees/{slug}', [GovernanceController::class, 'committee'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('governance.committees.show');
Route::get('/governance/policies', [GovernanceController::class, 'policies'])->name('governance.policies');
Route::get('/governance/code-of-conduct', [GovernanceController::class, 'codeOfConduct'])->name('governance.code-of-conduct');
Route::get('/governance/compliance', [GovernanceController::class, 'compliance'])->name('governance.compliance');

/*
|--------------------------------------------------------------------------
| Legal pages (Phase 1)
|--------------------------------------------------------------------------
|
| CMS pages under reserved slugs, so they need explicit routes instead of
| the catch-all. Draft until verified legal text is supplied.
|
*/

Route::get('/privacy', [LegalPageController::class, 'show'])
    ->defaults('slug', 'privacy')
    ->name('legal.privacy');

Route::get('/terms', [LegalPageController::class, 'show'])
    ->defaults('slug', 'terms')
    ->name('legal.terms');

Route::get('/cookies', [LegalPageController::class, 'show'])
    ->defaults('slug', 'cookies')
    ->name('legal.cookies');

Route::get('/accessibility', [LegalPageController::class, 'show'])
    ->defaults('slug', 'accessibility')
    ->name('legal.accessibility');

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
| The contact page exposes verified settings and office data plus the
| enquiry form. Enquiry submissions are stored in the admin inbox first
| and emailed second, so a mail failure can never lose one. `contact` is
| a reserved slug, so no CMS page can claim this path.
|
*/

Route::get('/contact', ContactController::class)->name('contact');

/*
|--------------------------------------------------------------------------
| Landowners (Phase 5)
|--------------------------------------------------------------------------
|
| A fixed page for landowners considering a joint venture — layout and
| copy in code, enquiry inbox and contact channels dynamic. `landowners`
| is a reserved slug (config/pages.php), so no CMS page can claim it.
| Submissions use the shared enquiries endpoint with purpose
| "landowner"; the land details ride in the stored message.
*/

Route::get('/landowners', LandownerController::class)->name('landowners.index');

/*
|--------------------------------------------------------------------------
| Buyers (ERA roadmap)
|--------------------------------------------------------------------------
|
| A fixed page for buyers considering a Borak home or commercial
| space — layout and copy in code, enquiry inbox, contact channels,
| project list and hero photograph dynamic. `buyers` is a reserved
| slug (config/pages.php), so no CMS page can claim it. Visit
| submissions use the shared enquiries endpoint with purpose
| "site_visit"; the chosen day, time and party size ride in the
| stored message.
*/

Route::get('/buyers', BuyersController::class)->name('buyers.index');

/*
|--------------------------------------------------------------------------
| Careers (D3)
|--------------------------------------------------------------------------
|
| A fixed page built in code — layout and section order in Blade, roles
| and Principles / Benefits / FAQ copy dynamic from the admin. `careers`
| is a reserved slug (config/pages.php), so no CMS page can claim it.
| The general-application routes come before the {job:slug} route, or
| "general-application" would be read as a job slug.
*/

Route::get('/careers', [CareersController::class, 'index'])->name('careers.index');
Route::get('/careers/general-application', [CareersController::class, 'generalApplication'])->name('careers.general-application');
Route::post('/careers/general-application', [CareersController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('careers.apply-general');
Route::get('/careers/{job:slug}', [CareersController::class, 'show'])->name('careers.show');
Route::post('/careers/{job:slug}/apply', [CareersController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('careers.apply');

Route::post('/enquiries', [EnquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('enquiries.store');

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

Route::get('/admin/projects/{project}/preview', ProjectPreviewController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('admin.projects.preview');

/*
| Job application CV download — the CV lives on the private local disk,
| so there is no public URL for it. This route is the only way to reach
| it, and the controller gates it on the job_applications.view
| permission. The {application} segment never collides with the
| Filament resource routes, which are all one segment deep.
*/

Route::get('/admin/job-applications/{application}/cv', JobApplicationCvController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('admin.job-applications.cv');

/*
|--------------------------------------------------------------------------
| Signed draft preview (Phase 3)
|--------------------------------------------------------------------------
|
| A time-limited signed URL for the saved draft, issued by the visual
| editor (preview-link endpoint) for reviewers. The `signed` middleware
| rejects unsigned or tampered links with 403, and the route still
| requires an authenticated admin user — it is never a public URL.
|
*/

Route::get('/preview/{page}', PagePreviewController::class)
    ->middleware([
        'signed',
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('pages.preview.signed');

/*
|--------------------------------------------------------------------------
| Visual Editor
|--------------------------------------------------------------------------
|
| The standalone Visual Editor route is retired (Phase 3, one editor):
| it redirects to the single editor with its Preview tab open. The route
| name is kept so old bookmarks keep working. The document and manifest
| APIs below return JSON for the React canvas. Draft content is never
| exposed through public routes.
*/

use App\Http\Controllers\VisualEditor\DocumentController;
use App\Http\Controllers\VisualEditor\ManifestController;
use App\Models\Page;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;

Route::get('/admin/pages/{page}/visual-editor', function (Page $page) {
    abort_unless(Gate::allows(Permissions::PAGES_VIEW, $page), 403);

    return redirect()->route('filament.admin.resources.pages.edit', ['record' => $page, 'tab' => 'preview']);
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
use App\Http\Controllers\VisualEditor\MediaUploadController;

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

/*
|--------------------------------------------------------------------------
| Visual Editor revisions + signed preview link (Phase 3)
|--------------------------------------------------------------------------
|
| Revisions are listed for the editor's Revisions menu; restore is a
| separate permission-gated action (revisions.restore) that reuses the
| existing server-side restorer. The preview-link endpoint issues a
| 7-day signed URL for the saved draft.
|
*/

Route::get('/api/visual-editor/pages/{page}/revisions', [DocumentController::class, 'revisions'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.revisions');

Route::post('/api/visual-editor/pages/{page}/restore', [DocumentController::class, 'restore'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
        'throttle:20,1',
    ])
    ->name('api.visual-editor.restore');

Route::get('/api/visual-editor/pages/{page}/preview-link', [DocumentController::class, 'previewLink'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.preview-link');

use App\Http\Controllers\VisualEditor\EntityController;

Route::get('/api/visual-editor/entities', EntityController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.entities');

Route::get('/api/visual-editor/media', MediaController::class)
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.media');

Route::post('/api/visual-editor/media/upload', [MediaUploadController::class, 'upload'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.media.upload');

Route::post('/api/visual-editor/media/from-url', [MediaUploadController::class, 'fromUrl'])
    ->middleware([
        EnsureUserIsActive::class,
        FilamentAuthenticate::class,
    ])
    ->name('api.visual-editor.media.from-url');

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
