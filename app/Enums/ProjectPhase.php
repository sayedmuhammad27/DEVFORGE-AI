<?php

namespace App\Enums;

enum ProjectPhase: int
{
    case INTAKE = 1;
    case PLANNING = 2;
    case REQUIREMENTS = 3;
    case ARCHITECTURE = 4;
    case DESIGN = 5;
    case DEVELOPMENT = 6;
    case INTEGRATION = 7;
    case QA = 8;
    case SECURITY = 9;
    case CODE_REVIEW = 10;
    case STAGING = 11;
    case PRODUCTION = 12;
    case DELIVERY = 13;

    public function label(): string
    {
        return match ($this) {
            self::INTAKE => 'Project Intake',
            self::PLANNING => 'Project Planning',
            self::REQUIREMENTS => 'Requirements',
            self::ARCHITECTURE => 'System Architecture',
            self::DESIGN => 'UI/UX Design',
            self::DEVELOPMENT => 'Development',
            self::INTEGRATION => 'Integration',
            self::QA => 'Quality Assurance',
            self::SECURITY => 'Security Review',
            self::CODE_REVIEW => 'Code Review',
            self::STAGING => 'Staging',
            self::PRODUCTION => 'Production',
            self::DELIVERY => 'Delivery',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::INTAKE => 'intake',
            self::PLANNING => 'planning',
            self::REQUIREMENTS => 'requirements',
            self::ARCHITECTURE => 'architecture',
            self::DESIGN => 'design',
            self::DEVELOPMENT => 'development',
            self::INTEGRATION => 'integration',
            self::QA => 'qa',
            self::SECURITY => 'security',
            self::CODE_REVIEW => 'review',
            self::STAGING => 'staging',
            self::PRODUCTION => 'production',
            self::DELIVERY => 'delivered',
        };
    }
}
