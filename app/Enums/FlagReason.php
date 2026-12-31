<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FlagReason: string implements HasLabel
{
    case HATE_SPEECH = 'hate_speech';
    case THREAT = 'threat';
    case HARASSMENT = 'harassment';
    case PRIVATE_INFORMATION = 'private_information';
    case ILLEGAL = 'illegal';
    case OTHER = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::HATE_SPEECH => 'Hate speech',
            self::THREAT => 'Threats of violence',
            self::HARASSMENT => 'Harassment',
            self::PRIVATE_INFORMATION => 'Private information',
            self::ILLEGAL => 'Illegal activity',
            self::OTHER => 'Something else',
        };
    }
}
