<?php

namespace App\Models\Concerns;

trait HasTranslatedName
{
    /**
     * Resolve the display name for the given (or current) application locale.
     * Falls back to English when the preferred translation is missing.
     */
    public function translatedName(?string $locale = null): string
    {
        /** @var list<string> $supported */
        $supported = (array) config('app.supported_locales', ['en', 'am', 'om']);
        $fallback = (string) config('app.fallback_locale', 'en');

        $locale ??= app()->getLocale();

        if (! in_array($locale, $supported, true)) {
            $locale = in_array($fallback, $supported, true) ? $fallback : 'en';
        }

        $preferred = $this->{"name_{$locale}"} ?? null;

        if (is_string($preferred) && $preferred !== '') {
            return $preferred;
        }

        return (string) ($this->name_en ?? '');
    }

    /**
     * Convenience accessor so Blade can use {{ $model->name }}.
     */
    public function getNameAttribute(): string
    {
        return $this->translatedName();
    }
}
