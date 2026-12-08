<?php

namespace App\Enums;

enum ReviewDecision: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted for review',
            self::Approved => 'Approved',
            self::ChangesRequested => 'Changes requested',
            self::Withdrawn => 'Withdrawn from review',
        };
    }
}
