<?php

namespace App\Enums;

enum LeaveRequestType: string
{
    case Sick = 'sick';
    case Permission = 'permission';

    /**
     * Get the human-readable label for the leave type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sick => 'Sick',
            self::Permission => 'Permission',
        };
    }

    /**
     * Get the badge color class suffix for UI rendering.
     */
    public function color(): string
    {
        return match ($this) {
            self::Sick => 'amber',
            self::Permission => 'sky',
        };
    }

    /**
     * Map this leave type to its corresponding AttendanceStatus.
     */
    public function toAttendanceStatus(): AttendanceStatus
    {
        return match ($this) {
            self::Sick => AttendanceStatus::Sick,
            self::Permission => AttendanceStatus::Permission,
        };
    }
}
