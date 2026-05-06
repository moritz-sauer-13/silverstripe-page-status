<?php

namespace MoritzSauer\PageStatus\Service;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;

class StatusRegistry
{
    use Configurable;
    use Injectable;

    private static bool $enabled = true;

    private static string $default_status = 'structure';

    private static array $statuses = [];

    public function isEnabled(): bool
    {
        return (bool) ($this->config()->get('enabled') ?? true);
    }

    public function all(): array
    {
        return $this->config()->get('statuses') ?? [];
    }

    public function allSorted(): array
    {
        $statuses = $this->all();
        uksort($statuses, fn($a, $b) => $this->sortFor($a) <=> $this->sortFor($b));
        return $statuses;
    }

    public function defaultKey(): string
    {
        return $this->config()->get('default_status') ?? array_key_first($this->all()) ?? 'structure';
    }

    public function exists(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function labelFor(string $key): string
    {
        return _t('MoritzSauer\\PageStatus.STATUS_' . $key, ucfirst($key));
    }

    public function descriptionFor(string $key): string
    {
        return _t('MoritzSauer\\PageStatus.STATUS_' . $key . '_DESC', '');
    }

    public function colorFor(string $key): string
    {
        return $this->all()[$key]['color'] ?? '#6c757d';
    }

    public function textColorFor(string $key): string
    {
        return $this->all()[$key]['text_color'] ?? '#ffffff';
    }

    public function sortFor(string $key): int
    {
        return (int) ($this->all()[$key]['sort'] ?? 99);
    }
}
