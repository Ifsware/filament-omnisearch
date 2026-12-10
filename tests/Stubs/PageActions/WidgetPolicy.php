<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Illuminate\Contracts\Auth\Authenticatable;

final class WidgetPolicy
{
    public static bool $canViewAny = true;

    public static bool $canCreate = true;

    public function viewAny(?Authenticatable $user): bool
    {
        return self::$canViewAny;
    }

    public function create(?Authenticatable $user): bool
    {
        return self::$canCreate;
    }
}
