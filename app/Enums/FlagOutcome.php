<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FlagOutcome: string implements HasColor, HasLabel
{
    case DISMISSED = 'dismissed';
    case HIDDEN = 'hidden';

    public function getLabel(): string
    {
        return match ($this) {
            self::DISMISSED => 'Dismissed',
            self::HIDDEN => 'Item hidden',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DISMISSED => 'gray',
            self::HIDDEN => 'warning',
        };
    }
}
