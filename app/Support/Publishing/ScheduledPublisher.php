<?php

namespace App\Support\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Project;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Publishes scheduled content whose publication time has arrived.
 *
 * Each record is re-read under a row lock inside its own transaction and its
 * status is checked again before the transition, so concurrent or repeated
 * runs can never publish a record twice or emit duplicate audit events.
 */
final class ScheduledPublisher
{
    private const CHUNK_SIZE = 100;

    public function __construct(
        private readonly PublicationRecorder $recorder,
    ) {}

    /**
     * @return array{pages: array{published: int, failed: int}, projects: array{published: int, failed: int}}
     */
    public function run(?DateTimeInterface $now = null): array
    {
        $now ??= now();

        return [
            'pages' => $this->publishDue(
                Page::class,
                'status',
                PageStatus::Scheduled,
                PageStatus::Published,
                $now,
            ),
            'projects' => $this->publishDue(
                Project::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
            ),
        ];
    }

    /**
     * @param  class-string<Page|Project>  $modelClass
     * @return array{published: int, failed: int}
     */
    private function publishDue(
        string $modelClass,
        string $statusColumn,
        BackedEnum $scheduledStatus,
        BackedEnum $publishedStatus,
        DateTimeInterface $now,
    ): array {
        $published = 0;
        $failed = 0;

        $modelClass::query()
            ->where($statusColumn, $scheduledStatus->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(self::CHUNK_SIZE, function ($records) use (
                $modelClass,
                $statusColumn,
                $scheduledStatus,
                $publishedStatus,
                $now,
                &$published,
                &$failed,
            ): void {
                foreach ($records as $record) {
                    try {
                        $didPublish = DB::transaction(function () use (
                            $record,
                            $modelClass,
                            $statusColumn,
                            $scheduledStatus,
                            $publishedStatus,
                            $now,
                        ): bool {
                            /** @var Page|Project|null $fresh */
                            $fresh = $modelClass::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->first();

                            if (! $fresh instanceof $modelClass) {
                                return false;
                            }

                            if ($fresh->getAttribute($statusColumn) !== $scheduledStatus) {
                                return false;
                            }

                            $scheduledFor = $fresh->getAttribute('published_at');

                            if ($scheduledFor === null || $scheduledFor->gt($now)) {
                                return false;
                            }

                            $fresh->setAttribute($statusColumn, $publishedStatus);
                            $fresh->save();

                            $this->recorder->record(
                                $fresh,
                                PublicationEventType::AutoPublished,
                                null,
                                $scheduledFor,
                            );

                            return true;
                        });

                        if ($didPublish) {
                            $published++;
                        }
                    } catch (Throwable $exception) {
                        $failed++;

                        report($exception);
                    }
                }
            });

        return ['published' => $published, 'failed' => $failed];
    }
}
