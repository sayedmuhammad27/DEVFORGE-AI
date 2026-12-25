<?php

namespace App\Enums;

enum AuthorizationLevel: int
{
    case AUTONOMOUS = 1;
    case APPROVAL_REQUIRED = 2;
    case HUMAN_CONTROLLED = 3;

    public function label(): string
    {
        return match ($this) {
            self::AUTONOMOUS => 'Level 1: Autonomous',
            self::APPROVAL_REQUIRED => 'Level 2: Approval Required',
            self::HUMAN_CONTROLLED => 'Level 3: Human Controlled',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::AUTONOMOUS => 'Level 1',
            self::APPROVAL_REQUIRED => 'Level 2',
            self::HUMAN_CONTROLLED => 'Level 3',
        };
    }
}
