<?php

namespace App\Enums;

/**
 * The steps an errand moves through, in order (F5).
 */
enum ErrandStatus: string
{
    case Posted = 'posted';
    case Accepted = 'accepted';
    case OnTheWay = 'on_the_way';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Posted',
            self::Accepted => 'Accepted',
            self::OnTheWay => 'On the Way',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
        };
    }

    /**
     * The Bootstrap colour classes for this status's badge.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Posted => 'text-bg-secondary',
            self::Accepted => 'text-bg-primary',
            self::OnTheWay => 'text-bg-info',
            self::InProgress => 'text-bg-warning',
            self::Completed => 'text-bg-success',
        };
    }
}
