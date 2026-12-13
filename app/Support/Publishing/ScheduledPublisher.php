<?php

namespace App\Support\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\CompanyProfile;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Reviews\ReviewIntegrity;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Publishes scheduled content whose publication time has arrived.
 *
 * Each record is re-read under a row lock inside its own transaction and its
 * status is checked again before the transition, so concurrent or repeated
 * runs can never publish a record twice or emit duplicate audit events.
 *
 * Records that entered the editorial review workflow are not published
 * unless their current content matches an explicitly approved revision;
 * otherwise they stay scheduled and the skip is logged for attention. The
 * company profile always requires that exact approval, even before its first
 * submission. Flag-type records (committees, investor documents,
 * governance pages) follow the same rule through their maker-checker
 * approval: a scheduled record publishes only when it is approved.
 */
final class ScheduledPublisher
{
    private const CHUNK_SIZE = 100;

    public function __construct(
        private readonly PublicationRecorder $recorder,
    ) {}

    /**
     * @return array{pages: array{published: int, failed: int, blocked: int}, projects: array{published: int, failed: int, blocked: int}, people: array{published: int, failed: int, blocked: int}, company_profiles: array{published: int, failed: int, blocked: int}, committees: array{published: int, failed: int, blocked: int}, investor_documents: array{published: int, failed: int, blocked: int}, governance_contents: array{published: int, failed: int, blocked: int}, popup_notices: array{published: int, failed: int, blocked: int}}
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
            'people' => $this->publishDue(
                Person::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
            ),
            'company_profiles' => $this->publishDue(
                CompanyProfile::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
            ),
            'committees' => $this->publishDue(
                Committee::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
                fn (Committee $record): bool => $record->isApproved(),
            ),
            'investor_documents' => $this->publishDue(
                InvestorDocument::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
                fn (InvestorDocument $record): bool => $record->isApproved(),
            ),
            'governance_contents' => $this->publishDue(
                GovernanceContent::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
                fn (GovernanceContent $record): bool => $record->isApproved(),
            ),
            'popup_notices' => $this->publishDue(
                PopupNotice::class,
                'publication_status',
                PublicationStatus::Scheduled,
                PublicationStatus::Published,
                $now,
                fn (PopupNotice $record): bool => $record->isApproved(),
            ),
        ];
    }

    /**
     * @param  class-string<Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice>  $modelClass
     * @param  null|callable(Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice): bool  $publicationAllowed  Approval check for the record. When null the review-workflow check applies (ReviewIntegrity); flag types pass their own check — a scheduled flag-type record publishes only when it is approved.
     * @return array{published: int, failed: int, blocked: int}
     */
    private function publishDue(
        string $modelClass,
        string $statusColumn,
        BackedEnum $scheduledStatus,
        BackedEnum $publishedStatus,
        DateTimeInterface $now,
        ?callable $publicationAllowed = null,
    ): array {
        $published = 0;
        $failed = 0;
        $blocked = 0;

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
                $publicationAllowed,
                &$published,
                &$failed,
                &$blocked,
            ): void {
                foreach ($records as $record) {
                    try {
                        $outcome = DB::transaction(function () use (
                            $record,
                            $modelClass,
                            $statusColumn,
                            $scheduledStatus,
                            $publishedStatus,
                            $now,
                            $publicationAllowed,
                        ): string {
                            /** @var Page|Project|Person|CompanyProfile|Committee|InvestorDocument|GovernanceContent|PopupNotice|null $fresh */
                            $fresh = $modelClass::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->first();

                            if (! $fresh instanceof $modelClass) {
                                return 'skipped';
                            }

                            if ($fresh->getAttribute($statusColumn) !== $scheduledStatus) {
                                return 'skipped';
                            }

                            $scheduledFor = $fresh->getAttribute('published_at');

                            if ($scheduledFor === null || $scheduledFor->gt($now)) {
                                return 'skipped';
                            }

                            // Review types use the review-workflow check; flag
                            // types pass their own approval check. Either
                            // way an unapproved scheduled record stays
                            // scheduled and the skip is logged for attention.
                            $allowed = $publicationAllowed === null
                                ? app(ReviewIntegrity::class)->publicationAllowed($fresh)
                                : $publicationAllowed($fresh);

                            if (! $allowed) {
                                $context = [
                                    'model' => $modelClass,
                                    'id' => $fresh->getKey(),
                                ];

                                if ($publicationAllowed === null) {
                                    $context['fingerprint'] = app(ReviewIntegrity::class)->fingerprintOf($fresh);
                                }

                                Log::warning(
                                    $publicationAllowed === null
                                        ? 'Scheduled publication blocked pending review approval.'
                                        : 'Scheduled publication blocked: not approved.',
                                    $context,
                                );

                                return 'blocked';
                            }

                            // Draft saves are lenient, so a scheduled blocks
                            // page may hold incomplete blocks — the scheduler
                            // must not publish those. Block and log, the
                            // same as a pending review approval.
                            if ($fresh instanceof Page && $fresh->content_type === Page::CONTENT_TYPE_BLOCKS) {
                                try {
                                    app(PageDocumentValidator::class)->assertBlocksPublishable(
                                        $fresh->blocks()->get()->map(static fn ($block): array => [
                                            'block_type' => (string) $block->block_type,
                                            'config' => is_array($block->config) ? $block->config : [],
                                            'is_enabled' => (bool) $block->is_enabled,
                                        ])->all(),
                                    );
                                } catch (ValidationException $exception) {
                                    Log::warning('Scheduled publication blocked: incomplete blocks.', [
                                        'model' => $modelClass,
                                        'id' => $fresh->getKey(),
                                        'errors' => $exception->errors(),
                                    ]);

                                    return 'blocked';
                                }
                            }

                            $fresh->setAttribute($statusColumn, $publishedStatus);
                            $fresh->save();

                            $this->recorder->record(
                                $fresh,
                                PublicationEventType::AutoPublished,
                                null,
                                $scheduledFor,
                            );

                            return 'published';
                        });

                        match ($outcome) {
                            'published' => $published++,
                            'blocked' => $blocked++,
                            default => null,
                        };
                    } catch (Throwable $exception) {
                        $failed++;

                        report($exception);
                    }
                }
            });

        return ['published' => $published, 'failed' => $failed, 'blocked' => $blocked];
    }
}
