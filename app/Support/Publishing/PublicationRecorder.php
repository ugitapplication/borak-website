<?php

namespace App\Support\Publishing;

use App\Enums\PublicationEventType;
use App\Models\PublicationEvent;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Records publication lifecycle transitions in the existing audit style.
 *
 * The Filament pages, table actions and the scheduler all funnel through this
 * class so every schedule change and publication has exactly one event row.
 */
final class PublicationRecorder
{
    public function record(
        Model $eventable,
        PublicationEventType $event,
        ?User $actor = null,
        ?DateTimeInterface $scheduledFor = null,
        ?string $remarks = null,
    ): PublicationEvent {
        return PublicationEvent::query()->create([
            'eventable_type' => $eventable->getMorphClass(),
            'eventable_id' => $eventable->getKey(),
            'event' => $event->value,
            'scheduled_for' => $scheduledFor,
            'changed_by' => $actor?->getKey(),
            'remarks' => $remarks ?? $event->remarks(),
        ]);
    }

    /**
     * Derive and record the event for a status transition.
     *
     * Statuses are the shared string values of PageStatus and
     * PublicationStatus. Returns null when the transition is not auditable
     * (for example draft to draft, or an edit that keeps published content
     * published without moving its timestamp).
     */
    public function recordStatusChange(
        Model $eventable,
        ?string $beforeStatus,
        string $afterStatus,
        ?DateTimeInterface $beforePublicationDate,
        ?DateTimeInterface $afterPublicationDate,
        ?User $actor,
    ): ?PublicationEvent {
        $event = match (true) {
            $afterStatus === 'scheduled' && $beforeStatus === 'scheduled' => $this->publicationDateChanged(
                $beforePublicationDate,
                $afterPublicationDate,
            ) ? PublicationEventType::Rescheduled : null,
            $afterStatus === 'scheduled' => PublicationEventType::Scheduled,
            $afterStatus === 'changed' && $beforeStatus === 'published' => PublicationEventType::Changed,
            $afterStatus === 'published' && $beforeStatus === 'changed' => PublicationEventType::ChangesPublished,
            $afterStatus === 'published' && $beforeStatus !== 'published' => PublicationEventType::Published,
            $afterStatus === 'draft' && $beforeStatus === 'scheduled' => PublicationEventType::Cancelled,
            $afterStatus === 'draft' && in_array($beforeStatus, ['published', 'changed'], true) => PublicationEventType::Unpublished,
            default => null,
        };

        if ($event === null) {
            return null;
        }

        return $this->record(
            $eventable,
            $event,
            $actor,
            $afterStatus === 'scheduled' ? $afterPublicationDate : null,
        );
    }

    private function publicationDateChanged(
        ?DateTimeInterface $before,
        ?DateTimeInterface $after,
    ): bool {
        if ($before === null || $after === null) {
            return $before !== $after;
        }

        return $before->getTimestamp() !== $after->getTimestamp();
    }
}
