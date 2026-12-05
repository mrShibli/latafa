<?php

namespace App\Support\Concerns;

trait HasSeoAttributes
{
    public function isIndexable(): bool
    {
        return (bool) ($this->robots_index ?? true);
    }

    public function robotsMeta(): string
    {
        $index = $this->isIndexable() ? 'index' : 'noindex';
        $follow = ($this->robots_follow ?? true) ? 'follow' : 'nofollow';

        return $index.','.$follow;
    }

    public function resolvedCanonical(string $fallback): string
    {
        $override = trim((string) ($this->canonical_url ?? ''));

        return $override !== '' ? $override : $fallback;
    }
}
