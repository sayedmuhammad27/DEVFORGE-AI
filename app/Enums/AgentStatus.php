<?php

namespace App\Enums;

enum AgentStatus: string
{
    case IDLE = 'IDLE';
    case WORKING = 'WORKING';
    case THINKING = 'THINKING';
    case COMMUNICATING = 'COMMUNICATING';
    case REVIEWING = 'REVIEWING';
    case ERROR = 'ERROR';
    case OFFLINE = 'OFFLINE';

    public function label(): string
    {
        return match ($this) {
            self::IDLE => 'Idle',
            self::WORKING => 'Working',
            self::THINKING => 'Thinking',
            self::COMMUNICATING => 'Communicating',
            self::REVIEWING => 'Reviewing',
            self::ERROR => 'Error',
            self::OFFLINE => 'Offline',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::WORKING => 'working',
            self::THINKING, self::COMMUNICATING, self::REVIEWING => 'thinking',
            self::ERROR => 'error',
            self::IDLE, self::OFFLINE => 'idle',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::OFFLINE;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
