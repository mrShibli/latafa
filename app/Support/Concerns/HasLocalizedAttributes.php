<?php

namespace App\Support\Concerns;

trait HasLocalizedAttributes
{
    public function t(string $attribute, ?string $default = null): string
    {
        $en = $this->getAttribute($attribute);
        $bn = $this->getAttribute($attribute.'_bn');

        $value = localized(
            is_string($en) || is_numeric($en) ? (string) $en : null,
            is_string($bn) || is_numeric($bn) ? (string) $bn : null
        );

        if ($value !== '') {
            return $value;
        }

        return $default ?? '';
    }
}
