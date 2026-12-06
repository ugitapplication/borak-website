<?php

namespace Database\Seeders;

use App\Http\Controllers\LandownerController;
use App\Models\Media;
use App\Support\Media\MediaStorageService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Throwable;

class LandownersPageSeeder extends Seeder
{
    /**
     * The bundled land photograph, as a Media Library record titled
     * "Landowners — Hero" — the title the LandownerController looks
     * up, so the admin can swap the hero photograph later by
     * uploading a new image under that title. Idempotent by title;
     * a failed download yields nothing and the page falls back to
     * the bundled file at public/images/landowners-hero.jpg.
     */
    public function run(): void
    {
        if (Media::query()->where('title', LandownerController::HERO_MEDIA_TITLE)->exists()) {
            return;
        }

        try {
            $response = Http::timeout(30)->get('https://images.unsplash.com/photo-1500382017468-9049fed747ef?q=80&w=2400&auto=format&fit=crop');

            if (! $response->successful()) {
                return;
            }

            $path = tempnam(sys_get_temp_dir(), 'landowners-');

            if ($path === false) {
                return;
            }

            file_put_contents($path, $response->body());

            app(MediaStorageService::class)->store(
                new UploadedFile($path, 'landowners-hero.jpg', null, null, true),
                [
                    'title' => LandownerController::HERO_MEDIA_TITLE,
                    'alt_text' => 'Open land at sunset',
                    'visibility' => Media::VISIBILITY_PUBLIC,
                ],
            );
        } catch (Throwable) {
            // The bundled file renders instead; the seed must never fail.
        }
    }
}
