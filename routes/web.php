<?php

use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\PublicPageController;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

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
    config('pages.reserved_slugs', []),
));

Route::get('/{slug}', [PublicPageController::class, 'show'])
    ->where('slug', '(?!('.$reservedSlugs.')$)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('pages.show');
