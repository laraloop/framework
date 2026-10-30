<?php

declare(strict_types=1);

namespace Laraloop\Localization;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Translation\Translator;
use InvalidArgumentException;

/** @internal Composes explicit UI groups without interpreting their ICU templates. */
final class UiCatalog
{
    public function __construct(private readonly Translator $translator, private readonly Repository $config) {}

    /** @return array{locale: string, messages: array<string, string>} */
    public function data(): array
    {
        $groups = $this->config->get('laraloop.ui_catalogs', []);
        if (! is_array($groups) || ! array_is_list($groups)) {
            throw new InvalidArgumentException('laraloop.ui_catalogs must be a list of translation groups.');
        }
        foreach ($groups as $group) {
            if (! is_string($group) || ! preg_match('/\A(?:[a-zA-Z0-9_-]+::)?[a-zA-Z0-9_-]+\z/', $group)) {
                throw new InvalidArgumentException('Each UI catalog must be a Laravel translation group, optionally namespaced.');
            }
        }
        $locale = $this->translator->getLocale();
        $locales = array_unique([$locale, $this->translator->getFallback(), 'en']);
        $messages = [];
        foreach (array_reverse($locales) as $language) {
            foreach (['laraloop::ui', ...$groups] as $group) {
                $parts = explode('::', $group, 2);
                $catalog = count($parts) === 2
                    ? $this->translator->getLoader()->load($language, $parts[1], $parts[0])
                    : $this->translator->getLoader()->load($language, $group);
                foreach ($catalog as $key => $value) {
                    if (! is_string($key) || $key === '' || ! is_string($value)) {
                        throw new InvalidArgumentException("UI catalog {$group} ({$language}) must be a flat string map.");
                    }
                    if (! str_starts_with($key, '@astryx.') || $language === $locale) {
                        $messages[$key] = $value;
                    }
                }
            }
        }

        return ['locale' => str_replace('_', '-', $locale), 'messages' => $messages];
    }
}
