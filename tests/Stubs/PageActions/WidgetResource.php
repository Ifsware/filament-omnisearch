<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs\PageActions;

use Filament\Resources\Resource;

final class WidgetResource extends Resource
{
    protected static ?string $model = Widget::class;

    public static function getPages(): array
    {
        return [
            'index' => ListWidgets::route('/'),
            'create' => CreateWidget::route('/create'),
        ];
    }
}
