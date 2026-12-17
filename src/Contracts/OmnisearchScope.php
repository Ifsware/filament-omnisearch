<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch\Contracts;

/**
 * @phpstan-type Preview array{
 *     title: string,
 *     fields?: array<int, array{label: string, value: string}>,
 *     imageUrl?: string,
 *     imageAlt?: string,
 * }
 */
interface OmnisearchScope
{
    /**
     * @param  array<string, mixed>  $context
     * @return array<int, array{
     *     id: string,
     *     type: 'url'|'modal'|'action'|'clipboard',
     *     group: string,
     *     title: string,
     *     subtitle: string,
     *     icon: string,
     *     keywords: array<int, string>,
     *     url?: string,
     *     modalId?: string,
     *     action?: callable,
     *     shortcut?: string,
     *     preview?: Preview|null,
     * }>
     */
    public function getItems(string $query, array $context): array;

    public function isActive(): bool;
}
