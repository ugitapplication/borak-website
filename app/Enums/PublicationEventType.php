<?php

namespace App\Enums;

enum PublicationEventType: string
{
    case Scheduled = 'scheduled';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case AutoPublished = 'auto_published';
    case Changed = 'changed';
    case ChangesPublished = 'changes_published';
    case ChangesDiscarded = 'changes_discarded';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Rescheduled => 'Rescheduled',
            self::Cancelled => 'Schedule cancelled',
            self::Published => 'Published',
            self::Unpublished => 'Returned to draft',
            self::AutoPublished => 'Published automatically',
            self::Changed => 'Edits saved, not yet published',
            self::ChangesPublished => 'Pending edits published',
            self::ChangesDiscarded => 'Pending edits discarded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled, self::Rescheduled => 'warning',
            self::Cancelled, self::Unpublished => 'gray',
            self::Published, self::AutoPublished, self::ChangesPublished => 'success',
            self::Changed => 'info',
            self::ChangesDiscarded => 'gray',
        };
    }

    public function remarks(): string
    {
        return match ($this) {
            self::Scheduled => 'Publication scheduled.',
            self::Rescheduled => 'Scheduled publication time changed.',
            self::Cancelled => 'Scheduled publication cancelled; content returned to draft.',
            self::Published => 'Published immediately.',
            self::Unpublished => 'Content returned to draft.',
            self::AutoPublished => 'Published automatically by the publication scheduler.',
            self::Changed => 'Edits saved as pending changes; the previous version stays live.',
            self::ChangesPublished => 'Pending edits published.',
            self::ChangesDiscarded => 'Pending edits were changed back to match the live content; nothing is waiting to publish.',
        };
    }
}
