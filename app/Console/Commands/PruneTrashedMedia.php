<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaTrashPruner;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Permanently prunes media that has been in the trash past the retention
 * window and that nothing references any more.
 *
 * Dry run is the default. Permanent deletion requires --force and is never
 * scheduled here: destructive storage operations stay an explicit operator
 * decision. Every safety condition is re-checked inside the row lock by
 * MediaStorageService::purgeSoftDeleted() immediately before deletion.
 */
class PruneTrashedMedia extends Command
{
    protected $signature = 'media:prune-trashed
                            {--force : Permanently delete eligible records (default is a dry run)}
                            {--chunk=100 : Number of trashed records inspected per batch}';

    protected $description = 'Report, and optionally permanently delete, trashed media past retention that nothing references';

    public function handle(MediaTrashPruner $pruner): int
    {
        $force = (bool) $this->option('force');
        $chunkSize = max(1, (int) $this->option('chunk'));

        if (! $pruner->pruningEnabled()) {
            $this->error(
                'Permanent pruning is disabled: MEDIA_TRASH_RETENTION_DAYS is '
                .$pruner->retentionDays().'. Set a positive number of days to enable this command.',
            );

            return self::FAILURE;
        }

        $retentionDays = $pruner->retentionDays();
        $cutoff = $pruner->cutoff();
        $insideRetention = Media::onlyTrashed()->where('deleted_at', '>', $cutoff)->count();

        $this->info($force
            ? 'Media trash pruning — FORCE (eligible records and files will be permanently removed)'
            : 'Media trash pruning — dry run (nothing will be deleted)');
        $this->line('Retention: '.$retentionDays.' day(s)');
        $this->line('Cutoff: '.$cutoff->toDateTimeString().' '.config('app.timezone'));

        $stats = [
            'scanned' => 0,
            'eligible' => 0,
            'protected' => 0,
            'active_references' => 0,
            'trashed_references' => 0,
            'orphaned_references' => 0,
            'missing_originals' => 0,
            'incomplete_variants' => 0,
            'purged' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        Media::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->chunkById($chunkSize, function (Collection $media) use ($pruner, $cutoff, $force, &$stats): void {
                $summaries = $pruner->referenceSummaries($media);

                /** @var Media $item */
                foreach ($media as $item) {
                    $stats['scanned']++;

                    $summary = $summaries[(int) $item->getKey()] ?? null;
                    $storage = $pruner->storageSummary($item);

                    if ($storage['original_missing']) {
                        $stats['missing_originals']++;
                    }

                    if ($storage['variants_missing'] > 0) {
                        $stats['incomplete_variants']++;
                    }

                    if ($summary === null) {
                        // Defensive: the batch query returned no reference data.
                        $stats['protected']++;

                        continue;
                    }

                    if ($summary['references'] > 0) {
                        $stats['protected']++;
                        $stats['active_references'] += $summary['active'];
                        $stats['trashed_references'] += $summary['trashed'];
                        $stats['orphaned_references'] += $summary['orphaned'];

                        if ($this->output->isVerbose()) {
                            $this->line(
                                '  protected: media #'.$item->getKey().' — '
                                .implode('; ', $summary['descriptions']),
                            );
                        }

                        continue;
                    }

                    $stats['eligible']++;

                    if (! $force) {
                        continue;
                    }

                    try {
                        if ($pruner->prune($item, $cutoff)) {
                            $stats['purged']++;

                            if ($this->output->isVerbose()) {
                                $this->line('  purged: media #'.$item->getKey().' ('.$item->original_name.')');
                            }
                        } else {
                            $stats['skipped']++;
                        }
                    } catch (MediaInUseException $exception) {
                        // A reference appeared between the scan and the
                        // re-check: the record stays protected.
                        $stats['eligible']--;
                        $stats['protected']++;
                        $this->warn(
                            '  kept: media #'.$item->getKey().' was referenced during pruning — '
                            .implode('; ', $exception->toArray()),
                        );
                    } catch (Throwable $exception) {
                        $stats['failed']++;
                        $this->error(
                            '  failed: media #'.$item->getKey().' was kept — '.$exception->getMessage(),
                        );
                    }
                }
            });

        $this->newLine();

        if ($stats['scanned'] === 0) {
            $this->info('No trashed media is past the retention window.');
        }

        $this->line('Scanned: '.$stats['scanned'].' trashed record(s) deleted on or before the cutoff');
        $this->line('Still inside the retention window: '.$insideRetention.' record(s)');
        $this->line('Eligible for permanent deletion: '.$stats['eligible']);
        $this->line('Protected: '.$stats['protected']);
        $this->line('  references from active content: '.$stats['active_references']);
        $this->line('  references from soft-deleted content: '.$stats['trashed_references']);
        $this->line('  references from content that no longer exists: '.$stats['orphaned_references']);
        $this->line('Missing original files: '.$stats['missing_originals'].' record(s)');
        $this->line('Incomplete image variant sets: '.$stats['incomplete_variants'].' record(s)');

        if (! $force) {
            $this->newLine();
            $this->warn(
                $stats['eligible'] === 0
                    ? 'Dry run only: nothing is eligible. No records or files were deleted.'
                    : 'Dry run only: no records or files were deleted. Re-run with --force to permanently delete '
                        .$stats['eligible'].' record(s).',
            );

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line('Permanently deleted: '.$stats['purged'].' record(s)');
        $this->line('Skipped as no longer eligible: '.$stats['skipped']);
        $this->line('Storage or other failures (record kept): '.$stats['failed']);

        if ($stats['failed'] > 0) {
            $this->error(
                'Completed with '.$stats['failed'].' failure(s). Those records remain in the trash and can be retried.',
            );

            return self::FAILURE;
        }

        $this->info('Pruning complete.');

        return self::SUCCESS;
    }
}
