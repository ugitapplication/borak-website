<?php

namespace Database\Seeders;

use App\Http\Controllers\BuyersController;
use App\Models\Media;
use App\Support\Media\MediaStorageService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Throwable;

class BuyersPageSeeder extends Seeder
{
    /**
     * The bundled living-room photograph, as a Media Library record
     * titled "Buyers — Hero" — the title the BuyersController looks
     * up, so the admin can swap the hero photograph later by
     * uploading a new image under that title. Idempotent by title;
     * a failed store yields nothing and the page falls back to the
     * bundled file at public/images/buyers-hero.jpg.
     */
    public function run(): void
    {
        if (Media::query()->where('title', BuyersController::HERO_MEDIA_TITLE)->exists()) {
            return;
        }

        $source = public_path('images/buyers-hero.jpg');

        if (! is_file($source)) {
            return;
        }

        try {
            $path = tempnam(sys_get_temp_dir(), 'buyers-');

            if ($path === false) {
                return;
            }

            copy($source, $path);

            app(MediaStorageService::class)->store(
                new UploadedFile($path, 'buyers-hero.jpg', null, null, true),
                [
                    'title' => BuyersController::HERO_MEDIA_TITLE,
                    'alt_text' => 'A Borak living room',
                    'visibility' => Media::VISIBILITY_PUBLIC,
                ],
            );
        } catch (Throwable) {
            // The bundled file renders instead; the seed must never fail.
        }
    }
}
