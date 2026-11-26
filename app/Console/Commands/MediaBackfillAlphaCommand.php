<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\Media\ImageAlphaDetector;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('media:backfill-alpha')]
#[Description('Detect real transparency on image media stored before the has_alpha flag existed, and record it.')]
class MediaBackfillAlphaCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updated = 0;
        $checked = 0;

        Media::query()
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('has_alpha', false)
            ->chunkById(100, function ($media) use (&$updated, &$checked): void {
                foreach ($media as $record) {
                    $checked++;

                    $disk = Storage::disk($record->disk);

                    if (! $disk->exists($record->path)) {
                        continue;
                    }

                    $path = $disk->path($record->path);

                    if (! is_file($path)) {
                        // A non-local disk cannot be sampled; the record
                        // keeps the safe default (treated as a photo).
                        continue;
                    }

                    if (ImageAlphaDetector::detect($path, (string) $record->mime_type)) {
                        $record->forceFill(['has_alpha' => true])->save();
                        $updated++;
                    }
                }
            });

        $this->info("Checked {$checked} image records; {$updated} use transparency.");

        return self::SUCCESS;
    }
}
