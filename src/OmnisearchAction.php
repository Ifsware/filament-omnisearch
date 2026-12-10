<?php

declare(strict_types=1);

namespace Ifsware\Omnisearch;

use Closure;
use Ifsware\Omnisearch\Concerns\TransConfig;

final class OmnisearchAction
{
    use TransConfig;

    protected string $title = '';

    protected ?string $titleTransKey = null;

    /** @var array<string, bool|float|int|string|null> */
    protected array $titleTransParams = [];

    protected string $subtitle = '';

    protected ?string $subtitleTransKey = null;

    /** @var array<string, bool|float|int|string|null> */
    protected array $subtitleTransParams = [];

    protected string $icon = 'heroicon-o-bolt';

    /** @var array<int, string> */
    protected array $keywords = [];

    protected ?string $shortcut = null;

    /** @var 'action'|'clipboard' */
    protected string $type = 'action';

    protected ?string $clipboardText = null;

    /** @var callable|null */
    protected mixed $handler = null;

    protected bool|Closure $visible = true;

    public function __construct(protected readonly string $id) {}

    public static function make(string $id): static
    {
        return new self($id);
    }

    public function title(string $title): static
    {
        $this->title = $title;
        $this->titleTransKey = null;

        return $this;
    }

    /** @param array<string, bool|float|int|string|null> $params */
    public function transTitle(string $key, array $params = []): static
    {
        $this->titleTransKey = $key;
        $this->titleTransParams = $params;

        return $this;
    }

    public function subtitle(string $subtitle): static
    {
        $this->subtitle = $subtitle;
        $this->subtitleTransKey = null;

        return $this;
    }

    /** @param array<string, bool|float|int|string|null> $params */
    public function transSubtitle(string $key, array $params = []): static
    {
        $this->subtitleTransKey = $key;
        $this->subtitleTransParams = $params;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param array<int, string> $keywords */
    public function keywords(array $keywords): static
    {
        $this->keywords = $keywords;

        return $this;
    }

    public function shortcut(string $shortcut): static
    {
        $this->shortcut = $shortcut;

        return $this;
    }

    public function action(callable $handler): static
    {
        $this->handler = $handler;

        return $this;
    }

    public function visible(bool|Closure $condition): static
    {
        $this->visible = $condition;

        return $this;
    }

    public function isVisible(): bool
    {
        return (bool) value($this->visible);
    }

    public function clipboard(string $text): static
    {
        $this->type = 'clipboard';
        $this->clipboardText = $text;

        return $this;
    }

    public function execute(): void
    {
        if ($this->handler !== null && $this->isVisible()) {
            call_user_func($this->handler);
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @return array{id: string, type: 'action'|'clipboard', group: string, title: string, subtitle: string, icon: string, keywords: array<int, string>, shortcut?: string, text?: string}
     */
    public function toArray(): array
    {
        $title = $this->titleTransKey !== null
            ? $this->trans($this->titleTransKey, $this->titleTransParams)
            : $this->title;

        $subtitle = $this->subtitleTransKey !== null
            ? $this->trans($this->subtitleTransKey, $this->subtitleTransParams)
            : (filled($this->subtitle) ? $this->subtitle : $this->trans('omnisearch::omnisearch.run_this_action'));

        $data = [
            'id' => $this->id,
            'type' => $this->type,
            'group' => $this->transConfig('omnisearch.groups.actions.label', 'omnisearch::omnisearch.actions'),
            'title' => $title,
            'subtitle' => $subtitle,
            'icon' => $this->icon,
            'keywords' => $this->keywords,
        ];

        if ($this->shortcut !== null) {
            $data['shortcut'] = $this->shortcut;
        }

        if ($this->type === 'clipboard' && $this->clipboardText !== null) {
            $data['text'] = $this->clipboardText;
        }

        return $data;
    }
}
