<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Concerns;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

trait ResolvesOmnisearchIcon
{
    protected function resolveIconName(mixed $icon, string $fallback): string
    {
        if ($icon instanceof Heroicon) {
            return 'heroicon-'.$icon->value;
        }

        if ($icon instanceof BackedEnum) {
            return (string) $icon->value;
        }

        if (is_string($icon) && filled($icon)) {
            return $icon;
        }

        return $fallback;
    }
}
