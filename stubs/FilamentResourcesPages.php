<?php

// PHPStan stubs — override Filament type signatures for accurate analysis.

namespace Filament\Resources;

abstract class Resource {}

namespace Filament\Resources\Pages;

abstract class Page
{
    /** @return class-string<\Filament\Resources\Resource> */
    public static function getResource(): string {}
}
