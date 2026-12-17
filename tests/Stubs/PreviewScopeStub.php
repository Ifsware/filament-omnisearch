<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Tests\Stubs;

use Ifsware\Omnisearch\Contracts\OmnisearchScope;

final class PreviewScopeStub implements OmnisearchScope
{
    public function isActive(): bool
    {
        return true;
    }

    public function getItems(string $query, array $context): array
    {
        return [
            [
                'id' => 'preview.test',
                'type' => 'url',
                'group' => 'PreviewTest',
                'title' => 'Preview Item',
                'subtitle' => 'Has preview data',
                'icon' => 'heroicon-o-bolt',
                'keywords' => ['preview'],
                'url' => '/preview',
                'preview' => [
                    'title' => 'Preview Title',
                    'imageUrl' => '/storage/preview.jpg',
                    'imageAlt' => 'Preview image',
                    'fields' => [
                        ['label' => 'Email', 'value' => 'test@example.com'],
                    ],
                ],
            ],
        ];
    }
}
